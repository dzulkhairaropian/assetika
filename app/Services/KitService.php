<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\Kit;
use App\Models\License;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KitService
{
    public function __construct(
        private AssetService $assets,
        private LicenseService $licenses,
        private ComponentService $components,
        private ConsumableService $consumables,
    ) {}

    public function saveKit(Kit $kit, array $attributes, array $groups, bool $replace): void
    {
        DB::transaction(function () use ($kit, $attributes, $groups, $replace) {
            if ($kit->exists) {
                $kit = Kit::lockForUpdate()->findOrFail($kit->id);
            }

            $kit->fill($attributes)->save();
            foreach (Kit::GROUPS as $group => $label) {
                if (! $replace && ! isset($groups[$group])) {
                    continue;
                }

                $relation = $kit->$group();
                $items = collect($groups[$group] ?? [])->mapWithKeys(fn ($row) => [
                    (int) $row['id'] => ['qty' => (int) ($row['qty'] ?? 1)],
                ]);

                if ($relation->getRelated()->newQuery()->whereKey($items->keys())->count() !== $items->count()) {
                    throw ValidationException::withMessages([$group => "Review the selected $label. An item is unavailable."]);
                }

                // Keep items outside the editor's company scope intact.
                $visible = $relation->get()->modelKeys();
                $relation->detach(array_diff($visible, $items->keys()->all()));
                $relation->syncWithoutDetaching($items->all());
            }
        });
    }

    public function itemLabel(Asset|Component|License|Consumable $item): string
    {
        $tag = match (true) {
            $item instanceof Asset => $item->asset_tag,
            $item instanceof License => $item->license_tag,
            $item instanceof Component => $item->component_tag,
            default => '#'.$item->id,
        };
        $name = $item instanceof Consumable ? $item->product?->name : $item->name;

        return $tag ? "$tag · $name" : (string) $name;
    }

    public function review(Kit $kit, bool $lock = false): array
    {
        $lines = collect();
        $issues = [];
        foreach (Kit::GROUPS as $group => $label) {
            $relation = $kit->$group();
            if ($lock) {
                $relation->lockForUpdate();
            }
            match ($group) {
                'assets' => $relation->with(['product', 'status', 'currentCheckout']),
                'components' => $relation->with('status'),
                'licenses' => $relation->withCount('activeSeats'),
                'consumables' => $relation->with('product'),
            };
            $items = $relation->get();
            $kit->setRelation($group, $items);
            if ($items->count() !== $relation->newPivotQuery()->count()) {
                $issues[] = "$label include an archived or inaccessible item. Contact an administrator.";
            }

            foreach ($items as $item) {
                $qty = (int) $item->pivot->qty;
                $issue = $this->issue($item, $qty);
                $name = $this->itemLabel($item);
                $lines->push(compact('group', 'label', 'item', 'qty', 'name', 'issue'));
            }
        }

        if ($lines->isEmpty()) {
            $issues[] = 'Add items to this kit before checkout.';
        }
        if ($kit->components->isNotEmpty() && $kit->assets->isEmpty()) {
            $issues[] = 'Include a host asset for the components in this kit.';
        }
        $ready = ! $issues && ! $lines->contains(fn ($line) => $line['issue'] !== null);

        $contents = $lines->map(fn ($line) => $line['group'].'/'.$line['item']->id.'/'.$line['qty'])->sort()->values();
        $revision = hash('sha256', $contents->toJson());

        return compact('kit', 'lines', 'issues', 'ready', 'revision');
    }

    private function issue(Asset|Component|License|Consumable $item, int $qty): ?string
    {
        if ($qty < 1 || ($qty !== 1 && ($item instanceof Asset || $item instanceof Component))) {
            return 'Review quantity';
        }

        if ($item instanceof Asset) {
            return $this->assets->checkoutBlockReason($item) ?? ($item->assigned_to_user_id ? 'Already assigned' : null);
        }
        if ($item instanceof Component) {
            return $item->canInstall() ? null : ($item->qty < 1 ? 'Out of stock' : $item->inventoryStatus());
        }
        if ($item instanceof License && $item->expiration_date?->lt(today())) {
            return 'Expired';
        }

        $available = $item instanceof License ? max(0, $item->seats - $item->active_seats_count) : $item->quantity;

        return $available >= $qty ? null : "Only $available available";
    }

    public function checkout(Kit $kit, User $user, array $hosts, ?string $revision): void
    {
        DB::transaction(function () use ($kit, $user, $hosts, $revision) {
            $kit = Kit::lockForUpdate()->findOrFail($kit->id);
            $review = $this->review($kit, true);
            if ($revision !== null && $revision !== $review['revision']) {
                throw ValidationException::withMessages(['kit' => 'The kit contents changed. Review the updated items before confirming.']);
            }
            if (! $review['ready']) {
                throw ValidationException::withMessages(['kit' => 'Checkout stopped. Review the kit contents and availability.']);
            }

            foreach ($kit->components as $part) {
                if (! $kit->assets->find($hosts[$part->id] ?? null)) {
                    throw ValidationException::withMessages(["hosts.$part->id" => "Select a host from this kit for {$part->component_tag}."]);
                }
            }

            $notes = "Checked out via kit: {$kit->name}";
            foreach ($kit->assets as $asset) {
                $this->assets->processCheckout($asset, $user, ['notes' => $notes]);
            }
            foreach ($kit->licenses as $license) {
                for ($seat = 0; $seat < $license->pivot->qty; $seat++) {
                    $this->licenses->checkoutSeat($license, ['assigned_to_id' => $user->id, 'notes' => $notes]);
                }
            }
            foreach ($kit->components as $part) {
                $this->components->checkout($part, $kit->assets->find($hosts[$part->id]), notes: $notes);
            }
            foreach ($kit->consumables as $supply) {
                $this->consumables->processCheckout($supply, $user, $supply->pivot->qty, ['notes' => $notes]);
            }
        });
    }
}
