<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetPlacement;
use App\Models\Customer;
use App\Models\CustomerSite;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlacementService
{
    public function __construct(private NumberingService $numbers) {}

    private function number(string $kind, string $date): string
    {
        $year = Carbon::parse($date)->format('Y');

        return $this->numbers->next("customer_{$kind}", $year, 'asset_placements',
            $kind.'_number', strtoupper($kind)."-CUST/{$year}/", digits: 4);
    }

    public function place(array $data): AssetPlacement
    {
        return DB::transaction(fn () => $this->open($data), 3);
    }

    private function resolveSite(array $data, int $companyId): ?CustomerSite
    {
        $mode = $data['destination'] ?? 'existing';
        if ($mode === 'existing') {
            return CustomerSite::whereHas('customer', fn ($q) => $q->where('company_id', $companyId))
                ->find($data['customer_site_id']);
        }

        if ($mode === 'customer') {
            $customer = Customer::firstOrCreate(['company_id' => $companyId, 'name' => $data['customer_name']]);
            if (! $customer->wasRecentlyCreated) {
                throw ValidationException::withMessages(['customer_name' => 'This customer already exists. Select a saved site or add a site to that customer.']);
            }
        } else {
            $customer = Customer::where('company_id', $companyId)->find($data['customer_id']);
            if (! $customer) {
                throw ValidationException::withMessages(['customer_id' => 'Select a customer from the asset company.']);
            }
        }

        $site = $customer->sites()->firstOrCreate(['name' => $data['site_name']], ['address' => $data['site_address']]);
        if (! $site->wasRecentlyCreated) {
            throw ValidationException::withMessages(['site_name' => 'This site already exists. Choose it from saved sites.']);
        }

        return $site;
    }

    private function open(array $data, ?AssetPlacement $previous = null): AssetPlacement
    {
        $asset = Asset::lockForUpdate()->findOrFail($data['asset_id']);
        if (! Asset::whereKey($asset)->placeable()->exists()
            || $asset->placements()->whereDate('returned_at', '>', $data['placed_at'])->exists()) {
            throw ValidationException::withMessages(['asset_id' => 'Select an available asset with no overlapping placement.']);
        }

        $company = $asset->department->company;
        $site = $this->resolveSite($data, $company->id);
        $pic = User::where('company_id', $company->id)->find($data['internal_pic_id']);
        if (! $site || ! $pic) {
            throw ValidationException::withMessages(['customer_site_id' => 'The site and internal contact must belong to the asset company.']);
        }

        return AssetPlacement::create([
            ...Arr::except($data, ['destination', 'customer_id', 'customer_name', 'site_name', 'site_address']),
            'customer_site_id' => $site->id,
            'active' => true,
            'company_id' => $company->id,
            'created_by' => auth()->id(),
            'replaces_id' => $previous?->id,
            'handover_number' => $this->number('handover', $data['placed_at']),
            // Keep the issued document stable after edits to master data or an extension.
            'handover_snapshot' => [
                'owner' => $company->name,
                'tag' => $asset->asset_tag,
                'serial' => $asset->serial_number,
                'model' => trim(($asset->product?->brand?->name ?? '').' '.($asset->product?->model ?: $asset->product?->name)),
                'brand' => $asset->product?->brand?->name,
                'type' => $asset->product?->model ?: $asset->product?->name,
                'device_name' => $asset->device_name,
                'specification' => $asset->specification,
                'accessories' => $asset->accessories,
                'customer' => $site->customer->name,
                'site' => $site->name,
                'address' => $site->address,
                'internal_pic' => $pic->name,
                'internal_position' => $pic->position?->name,
                'internal_department' => $pic->department?->name,
                'issued_by' => auth()->user()->name,
                'due' => $data['expected_return_date'] ?? null,
            ],
        ]);
    }

    public function extend(AssetPlacement $placement, string $date): void
    {
        DB::transaction(function () use ($placement, $date) {
            $current = $this->lockActive($placement);
            if ($current->expected_return_date?->gte(Carbon::parse($date))) {
                throw ValidationException::withMessages(['expected_return_date' => 'Choose a date later than the current return date.']);
            }
            $current->update(['expected_return_date' => $date]);
        });
    }

    private function lockActive(AssetPlacement $placement): AssetPlacement
    {
        $current = AssetPlacement::lockForUpdate()->findOrFail($placement->id);
        if (! $current->active) {
            throw ValidationException::withMessages(['placement' => 'This placement has already been returned.']);
        }

        return $current;
    }

    public function close(AssetPlacement $placement, array $data): AssetPlacement
    {
        return DB::transaction(function () use ($placement, $data) {
            Asset::lockForUpdate()->findOrFail($placement->asset_id);
            $current = $this->lockActive($placement);
            $swap = $data['replacement_asset_id'] ?? null;
            if ($swap && (int) $swap === $current->asset_id) {
                throw ValidationException::withMessages(['replacement_asset_id' => 'Select a different unit.']);
            }

            $current->update([
                'active' => null,
                'returned_at' => $data['returned_at'],
                'returned_by' => auth()->id(),
                'received_by' => auth()->user()->name,
                'return_number' => $this->number('return', $data['returned_at']),
                'return_condition' => $data['return_condition'],
            ]);

            if (! $swap) {
                return $current;
            }

            $due = $current->expected_return_date?->toDateString();
            if ($due && $due < $data['returned_at']) {
                throw ValidationException::withMessages(['expected_return_date' => 'Extend the overdue placement before swapping units.']);
            }

            return $this->open([
                ...$current->only(['customer_site_id', 'internal_pic_id', 'customer_pic', 'contact', 'purpose', 'instrument']),
                'asset_id' => $swap,
                'placed_at' => $data['returned_at'],
                'expected_return_date' => $due,
                'notes' => 'Replacement for '.$current->handover_number,
            ], $current);
        }, 3);
    }
}
