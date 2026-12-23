<?php

namespace App\Exports;

use App\Services\AssetTransactionHistory;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class AssetTransactionsExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    use Exportable;

    private AssetTransactionHistory $history;

    public function __construct(array $filters = [])
    {
        $this->history = new AssetTransactionHistory($filters);
    }

    public function query()
    {
        return $this->history->query();
    }

    public function prepareRows($rows)
    {
        return $this->history->rows(collect($rows));
    }

    public function headings(): array
    {
        return [
            'Asset Tag',
            'Asset Name / Model',
            'Brand',
            'Serial Number',
            'Recipient',
            'Department',
            'Location',
            'Checked Out By',
            'Checked Out At',
            'Checkout Notes',
            'Status',
            'Checked In By',
            'Checked In At',
            'Condition Report',
            'Check-in Notes',
            'Transaction Type',
            'Expected Return',
            'Requester',
            'Handover Number',
            'Return Number',
            'Replaces Asset',
            'Replaced By Asset',
        ];
    }

    public function map($transaction): array
    {
        $placement = $transaction->placement;
        $checkout = $transaction->checkout;

        return [
            $transaction->tag,
            $transaction->asset?->device_name ?: $transaction->model,
            $placement ? ($placement->handover_snapshot['brand'] ?? '-') : $transaction->asset?->product?->brand?->name,
            $transaction->serial,
            $transaction->recipient,
            $transaction->department,
            $transaction->location,
            $transaction->issuedBy,
            $transaction->out?->format($placement ? 'Y-m-d' : 'Y-m-d H:i:s'),
            $transaction->notes,
            $transaction->status(),
            $transaction->receivedBy,
            $transaction->in?->format($placement ? 'Y-m-d' : 'Y-m-d H:i:s'),
            $placement?->return_condition ?? $checkout?->condition_report,
            $checkout?->checkin_notes,
            $transaction->kind,
            $transaction->due?->toDateString(),
            $placement?->handover_snapshot['internal_pic'] ?? null,
            $placement?->handover_number ?? $checkout?->handover_number,
            $placement?->return_number ?? $checkout?->return_number,
            $placement?->previousPlacement?->handover_snapshot['tag'] ?? null,
            $placement?->replacement?->handover_snapshot['tag'] ?? null,
        ];
    }
}
