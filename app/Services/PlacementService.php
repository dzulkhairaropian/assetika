<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetPlacement;
use App\Models\Customer;
use App\Models\CustomerSite;
use App\Models\PlacementDocument;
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

    private function parties(int $companyId, string $kind, array $data, array $existing = []): array
    {
        $fields = PlacementDocument::FIELDS[$kind];
        if ($kind === 'sales') {
            unset($fields['receiver']);
        }
        $ids = Arr::only($data, array_values($fields));
        $people = User::where('company_id', $companyId)
            ->with(['department', 'position'])->whereKey(array_filter(array_values($ids)))->get()->keyBy('id');
        $parties = [];
        foreach ($fields as $role => $field) {
            $id = $ids[$field] ?? null;
            $isWitness = isset(PlacementDocument::WITNESS_SIDES[$role]);
            if ($isWitness && ! $id) {
                continue;
            }
            if (in_array((int) $id, array_column($parties, 'id'), true)) {
                throw ValidationException::withMessages([$field => 'Each signer on the same document must be a different person.']);
            }

            $person = $people->get($id);
            if ($person && isset($existing[$role]) && $existing[$role]['id'] === (int) $id) {
                $parties[$role] = $existing[$role];
                $parties[$role]['position'] ??= $person->position?->name;

                continue;
            }
            $allowsInactive = PlacementDocument::allowsInactiveEmployee($kind, $role);
            if (! $person || (! $allowsInactive && ! $person->is_active)) {
                throw ValidationException::withMessages([$field => $allowsInactive
                    ? 'Choose an employee from the asset company.'
                    : 'Choose an active employee of the asset company.']);
            }

            $parties[$role] = [
                'id' => $person->id,
                'name' => $person->name,
                'position' => $person->position?->name,
                'department' => $person->department?->name,
            ];
        }

        if ($kind === 'sales') {
            $parties['receiver'] = ['name' => $data['sales_customer_pic']];
        }

        return $parties;
    }

    private function prepareHandovers(int $companyId, array $data, ?AssetPlacement $placement = null): array
    {
        $existing = $placement?->handovers->keyBy('kind') ?? collect();
        $kinds = $data['handovers'] ?? [];
        // Compare under the placement lock so a stale selection cannot drop a newly issued document.
        if ((! $kinds && (! $placement?->hasOriginalHandover() || $existing->isNotEmpty()))
            || (isset($data['issued_handovers']) && $data['issued_handovers'] !== $existing->pluck('id')->sort()->implode(','))) {
            throw ValidationException::withMessages(['handovers' => 'The documents changed. Reload this placement before editing.']);
        }

        $documents = [];
        foreach (array_keys(PlacementDocument::HANDOVERS) as $kind) {
            $document = $existing->get($kind);
            $selected = in_array($kind, $kinds, true);
            if ($document?->signed_path) {
                if (! $selected || Arr::hasAny($data, array_values(PlacementDocument::FIELDS[$kind]))) {
                    throw ValidationException::withMessages(['handovers' => 'A signed handover cannot be removed or changed. Reload this placement.']);
                }
                $documents[$kind] = $document->parties;
            } elseif ($selected) {
                $documents[$kind] = $this->parties($companyId, $kind, $data, $document?->parties ?? []);
            }
        }

        // The placement still needs an internal contact for custody and tickets without a requester PDF.
        $pic = $documents['requester']['receiver'] ?? null;
        if (! $pic) {
            $person = User::where('company_id', $companyId)->where('is_active', true)->find($data['internal_pic_id']);
            if (! $person) {
                throw ValidationException::withMessages(['internal_pic_id' => 'Choose an active employee of the asset company.']);
            }
            $pic = ['id' => $person->id, 'name' => $person->name, 'position' => $person->position?->name, 'department' => $person->department?->name];
        }

        return [$documents, $pic];
    }

    private function syncHandovers(AssetPlacement $placement, array $documents): void
    {
        $existing = $placement->handovers->keyBy('kind');
        foreach ($existing as $kind => $document) {
            if ($document->signed_path) {
                continue;
            }
            if (isset($documents[$kind])) {
                $document->update(['parties' => $documents[$kind]]);
            } else {
                $document->delete();
            }
        }

        foreach (array_diff_key($documents, $existing->all()) as $kind => $parties) {
            $placement->documents()->create([
                'kind' => $kind,
                'number' => $placement->handover_number.'-'.PlacementDocument::HANDOVERS[$kind],
                'parties' => $parties,
                'created_by' => auth()->id(),
            ]);
        }
        $placement->unsetRelation('handovers');
    }

    public function addHandovers(AssetPlacement $placement, array $data): void
    {
        DB::transaction(function () use ($placement, $data) {
            $current = $this->lockActive($placement);
            if ($current->handovers()->exists()) {
                throw ValidationException::withMessages(['placement' => 'These handovers have already been issued.']);
            }
            [$documents, $pic] = $this->prepareHandovers($current->company_id, $data);
            $this->syncHandovers($current, $documents);
            $record = $this->preserveHandovers($current);
            $record['internal_pic'] = $pic['name'];
            $current->update(['internal_pic_id' => $pic['id'], 'handover_snapshot' => $record]);
            AssetTicketService::recordPlacement($current, correct: true);
        });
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
        if (! $site) {
            throw ValidationException::withMessages(['customer_site_id' => 'The site must belong to the asset company.']);
        }

        [$documents, $pic] = $this->prepareHandovers($company->id, $data);
        $placement = AssetPlacement::create([
            ...Arr::only($data, ['asset_id', 'internal_pic_id', 'customer_pic', 'contact', 'purpose', 'instrument',
                'placed_at', 'expected_return_date', 'notes']),
            'customer_site_id' => $site->id,
            'active' => true,
            'company_id' => $company->id,
            'created_by' => auth()->id(),
            'replaces_id' => $previous?->id,
            'handover_number' => $this->number('handover', $data['placed_at']),
            // Keep the issued document stable after edits to master data or an extension.
            'handover_snapshot' => [
                'split_handovers' => true,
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
                'internal_pic' => $pic['name'],
                'issued_by' => auth()->user()->name,
                'due' => $data['expected_return_date'] ?? null,
            ],
        ]);
        $this->syncHandovers($placement, $documents);
        AssetTicketService::recordPlacement($placement);

        return $placement;
    }

    public function update(AssetPlacement $placement, array $data): void
    {
        DB::transaction(function () use ($placement, $data) {
            $asset = Asset::lockForUpdate()->findOrFail($placement->asset_id);
            $current = $this->lockActive($placement);
            $current->load('handovers');

            if ($asset->placements()->whereDate('returned_at', '>', $data['placed_at'])->exists()
                || ($current->replaces_id && $current->previousPlacement?->returned_at?->gt($data['placed_at']))) {
                throw ValidationException::withMessages(['placed_at' => 'The placement cannot start before the previous return.']);
            }

            $site = $this->resolveSite($data, $current->company_id);
            if (! $site) {
                throw ValidationException::withMessages(['customer_site_id' => 'The site must belong to the asset company.']);
            }

            $record = $this->preserveHandovers($current);
            if ($site->id !== $current->customer_site_id) {
                $record['customer'] = $site->customer->name;
                $record['site'] = $site->name;
                $record['address'] = $site->address;
            }
            $due = $data['expected_return_date'] ?? null;
            if ($due !== $current->expected_return_date?->toDateString()) {
                $record['due'] = $due;
            }

            [$documents, $pic] = $this->prepareHandovers($current->company_id, $data, $current);
            $this->syncHandovers($current, $documents);
            if ($current->internal_pic_id !== $pic['id']) {
                $record['internal_pic'] = $pic['name'];
                $record['internal_position'] = $pic['position'];
                $record['internal_department'] = $pic['department'];
            }
            $current->update([
                ...Arr::only($data, ['customer_pic', 'contact', 'purpose', 'placed_at']),
                'customer_site_id' => $site->id,
                'internal_pic_id' => $pic['id'],
                'instrument' => $data['purpose'] === 'instrument' ? $data['instrument'] : null,
                'expected_return_date' => $due,
                'notes' => $data['notes'] ?? null,
                'handover_snapshot' => $record,
            ]);
            if ($current->wasChanged(['internal_pic_id', 'customer_site_id'])) {
                AssetTicketService::recordPlacement($current, correct: true);
            }
        }, 3);
    }

    private function preserveHandovers(AssetPlacement $placement): array
    {
        $record = $placement->handover_snapshot;
        $frozen = $placement->handovers->whereNotNull('signed_path')->pluck('kind');
        if ($placement->hasOriginalHandover() && ($placement->signed_path || $placement->handovers->isNotEmpty())) {
            $frozen->push('handover');
        }
        foreach ($frozen as $kind) {
            $record['archived_details'][$kind] ??= [
                ...$placement->only(['customer_pic', 'contact', 'purpose', 'instrument', 'notes']),
                'placed_at' => $placement->placed_at->toDateString(),
                'handover_snapshot' => Arr::except($record, ['archived_details']),
            ];
        }

        return $record;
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

            $parties = $this->parties($current->company_id, 'return', $data);
            $current->update([
                'active' => null,
                'returned_at' => $data['returned_at'],
                'returned_by' => auth()->id(),
                'received_by' => $parties['receiver']['name'],
                'return_number' => $this->number('return', $data['returned_at']),
                'return_condition' => $data['return_condition'],
            ]);

            $current->documents()->create([
                'kind' => 'return',
                'number' => $current->return_number,
                'parties' => $parties,
                'created_by' => auth()->id(),
            ]);

            if (! $swap) {
                AssetTicketService::recordPlacement($current, true);

                return $current;
            }

            $due = $current->expected_return_date?->toDateString();
            if ($due && $due < $data['returned_at']) {
                throw ValidationException::withMessages(['expected_return_date' => 'Extend the overdue placement before swapping units.']);
            }

            return $this->open([
                ...$current->only(['customer_site_id', 'customer_pic', 'contact', 'purpose', 'instrument']),
                ...$data['replacement'],
                'asset_id' => $swap,
                'placed_at' => $data['returned_at'],
                'expected_return_date' => $due,
                'notes' => 'Replacement for '.$current->handover_number,
            ], $current);
        }, 3);
    }
}
