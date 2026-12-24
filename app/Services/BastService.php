<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetCheckout;
use App\Models\User;
use App\Support\HandoverLanguage;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Response;

class BastService
{
    private static function sanitizeFilePart(string $value, string $fallback = 'User'): string
    {
        $clean = trim((string) preg_replace('/[^A-Za-z0-9\-]+/', '-', $value), '-');

        return $clean !== '' ? $clean : $fallback;
    }

    public static function bastUrlSlug(Asset $asset, AssetCheckout $checkout, ?string $seqStr = null): string
    {
        $isReturn = $checkout->checked_in_at !== null;
        $date = Carbon::parse($isReturn ? $checkout->checked_in_at : ($checkout->checked_out_at ?? $checkout->created_at ?? now()));
        $companyCode = self::sanitizeFilePart((string) ($asset->department?->company?->code ?? 'DB'), 'DB');
        $type = $isReturn ? 'RT' : 'HD';
        $userName = $checkout->checkedOutToUser?->name ?? $asset->assignedToUser?->name ?? $asset->user_name ?? 'User';
        $safeUser = self::sanitizeFilePart($userName, 'User');
        $seqSegment = $seqStr ?? self::numberSequence($isReturn ? $checkout->return_number : $checkout->handover_number);

        return sprintf('%s-%s-%s-%s-%s-%s.pdf', $companyCode, $type, $date->format('m'), $date->format('Y'), $seqSegment, $safeUser);
    }

    public static function loanFormUrlSlug(Asset $asset, AssetCheckout $checkout): string
    {
        $date = Carbon::parse($checkout->checked_out_at ?? $checkout->created_at ?? now());
        $userName = $checkout->checkedOutToUser?->name ?? $asset->assignedToUser?->name ?? $asset->user_name ?? 'User';
        $safeUser = self::sanitizeFilePart($userName, 'User');

        return sprintf('Equipment-Loan-Form-%s-%s.pdf', $safeUser, $date->format('Ymd'));
    }

    public static function generateBastPdf(Asset $asset, AssetCheckout $checkout, HandoverLanguage $language = HandoverLanguage::English): Response
    {
        $asset->load(['product.brand', 'product.category', 'department.company', 'location', 'operatingSystem', 'assignedToUser.position']);
        $checkout->load(['checkedOutByUser.position', 'checkedOutByUser.department', 'checkedOutToUser.position', 'checkedOutToUser.department', 'checkedInByUser.position', 'checkedInByUser.department', 'supervisor.position', 'department', 'location']);

        $isReturn = $checkout->checked_in_at !== null;
        $employee = $checkout->checkedOutToUser ?? $asset->assignedToUser ?? new User(['name' => $language->text('user')]);
        $operator = ($isReturn ? $checkout->checkedInByUser : $checkout->checkedOutByUser)
            ?? auth()->user() ?? new User(['name' => $language->text('it_admin')]);
        $employeePosition = $employee->position?->name ?? $language->text('staff');
        $operatorPosition = $operator->position?->name ?? $language->text($isReturn ? 'it_staff' : 'it_support');

        $pdf = Pdf::loadView('pdf.bast', [
            'asset' => $asset,
            'checkout' => $checkout,
            'language' => $language,
            'isReturn' => $isReturn,
            'giver' => $isReturn ? $employee : $operator,
            'giver_position' => $isReturn ? $employeePosition : $operatorPosition,
            'receiver' => $isReturn ? $operator : $employee,
            'receiver_position' => $isReturn ? $operatorPosition : $employeePosition,
            'supervisor_name' => $checkout->supervisor?->name,
            'supervisor_position' => $checkout->supervisor?->position?->name,
        ])->setPaper('a4', 'portrait');

        return $pdf->download($language->filename(self::bastUrlSlug($asset, $checkout)));
    }

    private static function numberSequence(?string $number): string
    {
        if (preg_match('/^No\.(\d+)/', (string) $number, $matches)
            || preg_match('/\/(\d+)$/', (string) $number, $matches)) {
            return str_pad($matches[1], 3, '0', STR_PAD_LEFT);
        }

        return '000';
    }

    public static function generateLoanFormPdf(?AssetCheckout $checkout = null, array $options = []): Response
    {
        $items = [];
        $borrowerName = trim((string) ($options['borrower_name'] ?? ''));
        $borrowerContact = trim((string) ($options['borrower_contact'] ?? ''));
        $department = trim((string) ($options['department'] ?? ''));
        $location = trim((string) ($options['location'] ?? ''));
        $loanDate = trim((string) ($options['loan_date'] ?? ''));
        $returnDate = trim((string) ($options['return_date'] ?? ''));
        $purpose = trim((string) ($options['purpose'] ?? ''));
        $issuedBy = trim((string) ($options['issued_by'] ?? (auth()->user()?->name ?? '')));
        $supervisorName = '';
        $supervisorPosition = '';
        $returnedAt = '';
        $returnedBy = '';
        $returnNotes = '';

        if ($checkout) {
            $checkout->loadMissing([
                'asset.product.brand',
                'asset.product.category',
                'checkedOutToUser.department',
                'checkedOutByUser',
                'checkedInByUser',
                'supervisor.position',
                'department',
                'location',
            ]);

            $asset = $checkout->asset;
            $toUser = $checkout->checkedOutToUser;

            $borrowerName = $toUser?->name ?? '';
            $borrowerContact = $toUser?->email ?? '';
            $department = $checkout->department?->name ?? $toUser?->department?->name ?? '';
            $location = $checkout->location?->name ?? '';
            $loanDate = $checkout->checked_out_at?->format('d M Y') ?? '';
            $returnDate = $checkout->expected_return_date?->format('d M Y') ?? '';
            $purpose = $checkout->checkout_notes ?? '';
            $issuedBy = $checkout->checkedOutByUser?->name ?? $issuedBy;
            $supervisorName = $checkout->supervisor?->name ?? '';
            $supervisorPosition = $checkout->supervisor?->position?->name ?? '';
            $returnedAt = $checkout->checked_in_at?->format('d M Y') ?? '';
            $returnedBy = $checkout->checkedInByUser?->name ?? '';
            $returnNotes = trim(($checkout->condition_report ? $checkout->condition_report.' ' : '').($checkout->checkin_notes ?? ''));

            if ($asset) {
                $items[] = [
                    'asset_tag' => $asset->asset_tag,
                    'serial_number' => $asset->serial_number,
                    'description' => trim(($asset->product?->brand?->name ?? '').' '.($asset->product?->model ?? $asset->product?->name ?? $asset->device_name ?? 'IT Asset')),
                    'qty' => 1,
                    'accessories' => $asset->accessories ?: '-',
                    'condition' => 'Good',
                ];
            }

            $docDate = $checkout->checked_out_at ?? now();
            $docNumber = sprintf('LOAN-IT/%s/%04d', $docDate->format('Y/m'), $checkout->id);
            $safeName = preg_replace('/[^A-Za-z0-9\-]/', '-', $borrowerName ?: 'User');
            $fileName = 'Equipment-Loan-Form-'.$safeName.'-'.$docDate->format('Ymd').'.pdf';
        } else {
            $assetIds = array_values(array_filter(array_map('intval', (array) ($options['asset_ids'] ?? []))));
            if (! empty($assetIds)) {
                $selectedAssets = Asset::with(['product.brand', 'product.category', 'status'])
                    ->whereIn('id', $assetIds)
                    ->get();

                foreach ($selectedAssets as $asset) {
                    $items[] = [
                        'asset_tag' => $asset->asset_tag,
                        'serial_number' => $asset->serial_number,
                        'description' => trim(($asset->product?->brand?->name ?? '').' '.($asset->product?->model ?? $asset->product?->name ?? $asset->device_name ?? 'IT Asset')),
                        'qty' => 1,
                        'accessories' => $asset->accessories ?: '-',
                        'condition' => $asset->status?->name ?? 'Good',
                    ];
                }
            }

            $formattedLoanDate = $loanDate ? Carbon::parse($loanDate)->format('d M Y') : '';
            $formattedReturnDate = $returnDate ? Carbon::parse($returnDate)->format('d M Y') : '';
            $loanDate = $formattedLoanDate;
            $returnDate = $formattedReturnDate;

            $docNumber = sprintf('LOAN-IT/%s/_____', now()->format('Y/m'));
            $fileName = 'Equipment-Loan-Form-'.now()->format('Y-m-d').'.pdf';
        }

        $pdf = Pdf::loadView('pdf.loan_form', [
            'document_number' => $docNumber,
            'borrower_name' => $borrowerName,
            'borrower_contact' => $borrowerContact,
            'department' => $department,
            'location' => $location,
            'loan_date' => $loanDate,
            'return_date' => $returnDate,
            'purpose' => $purpose,
            'issued_by' => $issuedBy,
            'supervisor_name' => $supervisorName,
            'supervisor_position' => $supervisorPosition,
            'it_manager_name' => 'Afrizal Rajab',
            'returned_at' => $returnedAt,
            'returned_by' => $returnedBy,
            'return_notes' => $returnNotes,
            'items' => $items,
        ])->setPaper('a4', 'portrait');

        return $pdf->download($fileName);
    }
}
