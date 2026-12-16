<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Component;
use App\Models\CustodyEvent;
use App\Models\MasterCategory;
use App\Models\Product;
use App\Models\Status;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ComponentService
{
    public function createBatch(array $validated): int
    {
        $product = Product::with(['brand', 'category'])->findOrFail($validated['product_id']);
        $validated['name'] = $product->name;
        $validated['category_id'] = $product->category_id;
        $validated['manufacturer'] = $product->brand?->name;
        if (empty($validated['model_number'])) {
            $validated['model_number'] = $product->product_type ?? $product->name;
        }

        $componentMasterCat = MasterCategory::where('name', 'IT Component')->first();
        if (empty($validated['status_id'])) {
            $defaultStatus = Status::where('master_category_id', $componentMasterCat?->id)->where('name', 'Ready')->first()
                ?? Status::where('master_category_id', $componentMasterCat?->id)->whereIn('name', Component::STATUS_GROUPS['ready'])->first();
            $validated['status_id'] = $defaultStatus?->id;
        }

        $statusModel = Status::find($validated['status_id']);
        $validated['status'] = $statusModel?->name ?? 'Ready';

        $totalQty = (int) $validated['qty'];
        $singleCost = isset($validated['purchase_cost']) ? $validated['purchase_cost'] / $totalQty : null;

        DB::transaction(function () use ($validated, $totalQty, $singleCost) {
            for ($i = 0; $i < $totalQty; $i++) {
                $unitData = $validated;
                $unitData['qty'] = 1;
                $unitData['purchase_cost'] = $singleCost;
                if ($i > 0) {
                    unset($unitData['component_tag']);
                    if (! empty($unitData['serial'])) {
                        $unitData['serial'] = $unitData['serial'].'-'.($i + 1);
                    }
                }
                Component::create($unitData);
            }
        });

        return $totalQty;
    }

    public function updateComponent(Component $component, array $validated): Component
    {
        if (! empty($validated['status_id'])) {
            $statusModel = Status::find($validated['status_id']);
            $validated['status'] = $statusModel?->name ?? 'Ready';
        }

        $product = Product::with(['brand', 'category'])->findOrFail($validated['product_id']);
        $validated['name'] = $product->name;
        $validated['category_id'] = $product->category_id;
        $validated['manufacturer'] = $product->brand?->name;
        if (empty($validated['model_number'])) {
            $validated['model_number'] = $product->product_type ?? $product->name;
        }

        $component->update($validated);

        return $component;
    }

    public function checkout(Component $component, Asset $asset, ?string $releaseDate = null, ?string $notes = null): Component
    {
        return DB::transaction(function () use ($component, $asset, $releaseDate, $notes) {
            $component = Component::with('status')->lockForUpdate()->findOrFail($component->id);
            if (! $component->canInstall()) {
                throw ValidationException::withMessages(['asset_id' => 'Only ready components with stock can be installed.']);
            }

            $checkoutDate = $releaseDate ? Carbon::parse($releaseDate) : now();

            $componentMasterCat = MasterCategory::where('name', 'IT Component')->first();
            $installedStatus = Status::where('master_category_id', $componentMasterCat?->id)->where('name', 'Installed')->first();

            $component->update([
                'assigned_asset_id' => $asset->id,
                'status_id' => $installedStatus?->id,
                'status' => 'Installed',
                'release_date' => $checkoutDate,
            ]);

            CustodyEvent::create([
                'asset_id' => $asset->id,
                'component_id' => $component->id,
                'actor_user_id' => auth()->id(),
                'custodian_user_id' => $asset->assigned_to_user_id,
                'event_type' => 'component_installed',
                'notes' => $notes,
                'occurred_at' => $checkoutDate,
            ]);

            AssetTicketService::createCheckoutTicket($asset, $asset->assignedToUser, "Installed component {$component->component_tag} ({$component->name}). Notes: {$notes}");

            return $component;
        });
    }

    public function checkin(Component $component, ?string $notes = null): Component
    {
        return DB::transaction(function () use ($component, $notes) {
            $current = Component::lockForUpdate()->findOrFail($component->id);
            if (! $current->assigned_asset_id || $current->assigned_asset_id !== $component->assigned_asset_id) {
                throw ValidationException::withMessages(['asset_id' => 'The host assignment changed. Review the current host first.']);
            }
            $component = $current;
            $asset = $component->assignedAsset;
            if (! $asset) {
                throw ValidationException::withMessages(['asset_id' => 'The assigned host is unavailable.']);
            }

            $componentMasterCat = MasterCategory::where('name', 'IT Component')->first();
            $readyStatus = Status::where('master_category_id', $componentMasterCat?->id)->where('name', 'Ready')->first();

            $component->update([
                'assigned_asset_id' => null,
                'status_id' => $readyStatus?->id,
                'status' => 'Ready',
            ]);

            CustodyEvent::create([
                'asset_id' => $asset->id,
                'component_id' => $component->id,
                'actor_user_id' => auth()->id(),
                'custodian_user_id' => $asset->assigned_to_user_id,
                'event_type' => 'component_removed',
                'notes' => $notes,
                'occurred_at' => now(),
            ]);

            AssetTicketService::createCheckinTicket($asset, $asset->assignedToUser, "Detached component {$component->component_tag} ({$component->name}). Notes: {$notes}");

            return $component;
        });
    }
}
