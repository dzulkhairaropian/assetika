<?php

namespace App\Services;

use App\Models\AssetCheckout;
use App\Models\AssetPlacement;
use App\Models\User;
use App\Support\AssetTransactionRow;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class AssetTransactionHistory
{
    public function __construct(private readonly array $filters = []) {}

    // Keep the two lifecycles independent. Only their keys and dates need to be
    // combined before applying the shared filters, sorting and pagination.
    private function base(): Builder
    {
        $checkouts = AssetCheckout::query()
            ->whereHas('asset', fn ($asset) => $asset->withTrashed())
            ->selectRaw("'checkout' as source, id, checked_out_at as out_at, checked_in_at as in_at, expected_return_date, created_at");
        $placements = AssetPlacement::query()
            ->selectRaw("'placement' as source, id, placed_at as out_at, returned_at as in_at, expected_return_date, created_at");

        $departments = array_filter((array) ($this->filters['department_id'] ?? []), 'is_numeric');
        if ($departments) {
            $checkouts->whereIn('department_id', $departments);
            $placements->whereHas('asset', fn ($asset) => $asset->whereIn('department_id', $departments));
        }

        $search = $this->filters['search'] ?? '';
        if (is_string($search) && trim($search) !== '') {
            $like = '%'.trim($search).'%';
            $assetMatches = fn ($asset) => $asset->withTrashed()->where(fn ($q) => $q
                ->where('asset_tag', 'like', $like)->orWhere('serial_number', 'like', $like)
                ->orWhere('device_name', 'like', $like)
                ->orWhereHas('product', fn ($product) => $product->where('name', 'like', $like)));
            $personMatches = fn ($user) => $user->where('name', 'like', $like)->orWhere('email', 'like', $like);
            $checkouts->where(fn ($q) => $q->whereHas('asset', $assetMatches)
                ->orWhereHas('checkedOutToUser', $personMatches)
                ->orWhere('handover_number', 'like', $like)->orWhere('return_number', 'like', $like));
            $placements->where(fn ($q) => $q->whereHas('asset', $assetMatches)
                ->orWhereHas('internalPic', $personMatches)
                ->orWhere('customer_pic', 'like', $like)
                ->orWhere('handover_snapshot->tag', 'like', $like)
                ->orWhere('handover_snapshot->customer', 'like', $like)
                ->orWhere('handover_snapshot->site', 'like', $like)
                ->orWhere('handover_snapshot->internal_pic', 'like', $like)
                ->orWhere('handover_number', 'like', $like)->orWhere('return_number', 'like', $like)
                ->orWhereHas('documents', fn ($doc) => $doc->where('number', 'like', $like)
                    ->orWhere('parties->receiver->name', 'like', $like)->orWhere('parties->sender->name', 'like', $like)));
        }

        $query = DB::query()->fromSub($checkouts->toBase()->unionAll($placements->toBase()), 'movements');
        $start = $this->filters['start_date'] ?? $this->filters['from_date'] ?? null;
        $end = $this->filters['end_date'] ?? $this->filters['to_date'] ?? null;
        if ($start || $end) {
            $columns = match ($this->filters['date_type'] ?? null) {
                'out_date' => ['out_at'],
                'in_date' => ['in_at'],
                default => ['out_at', 'in_at'],
            };
            $query->where(function ($dates) use ($columns, $start, $end) {
                foreach ($columns as $column) {
                    $dates->orWhere(fn ($range) => $range
                        ->when($start, fn ($q) => $q->whereDate($column, '>=', $start))
                        ->when($end, fn ($q) => $q->whereDate($column, '<=', $end)));
                }
            });
        }

        return match ($this->filters['type'] ?? null) {
            'active' => $query->whereNull('in_at'),
            'returned' => $query->whereNotNull('in_at'),
            default => $query,
        };
    }

    public function summary(): array
    {
        $today = today()->toDateString();
        $counts = $this->base()->selectRaw(
            "COUNT(*) as total, COUNT(in_at) as returned,
             COUNT(CASE WHEN source = 'placement' THEN 1 END) as customer,
             COUNT(CASE WHEN in_at IS NULL AND expected_return_date < ? THEN 1 END) as overdue,
             COUNT(CASE WHEN DATE(out_at) = ? OR DATE(in_at) = ? THEN 1 END) as today",
            [$today, $today, $today]
        )->first();

        return (array) $counts + ['active' => $counts->total - $counts->returned];
    }

    public function query(): Builder
    {
        $query = $this->base();
        $today = today()->toDateString();
        match ($this->filters['tab'] ?? null) {
            'customer' => $query->where('source', 'placement'),
            'active' => $query->whereNull('in_at'),
            'returned' => $query->whereNotNull('in_at'),
            'overdue' => $query->whereNull('in_at')->where('expected_return_date', '<', $today),
            'today' => $query->where(fn ($q) => $q->whereDate('out_at', $today)->orWhereDate('in_at', $today)),
            default => null,
        };

        return $query->orderByRaw('COALESCE(in_at, out_at) DESC')
            ->orderByDesc('created_at')->orderByDesc('id')->orderBy('source');
    }

    /** Load only this page or Excel chunk, keeping overlapping source IDs separate. */
    public function rows(Collection $keys, ?User $viewer = null): Collection
    {
        $checkouts = AssetCheckout::with([
            'asset.product.brand', 'department', 'location', 'checkedOutToUser.department',
            'checkedOutByUser', 'checkedInByUser',
        ])->whereKey($keys->where('source', 'checkout')->pluck('id')->all())->get()->keyBy('id');
        $placements = AssetPlacement::with([
            'asset.department', 'handovers', 'previousPlacement:id,handover_snapshot',
            'replacement:id,replaces_id,handover_snapshot',
        ])->whereKey($keys->where('source', 'placement')->pluck('id')->all())->get()->keyBy('id');

        if ($viewer) {
            $placements->load(['tickets' => fn ($tickets) => $tickets->visibleTo($viewer)->orderBy('id')]);
        }

        return $keys->map(function ($key) use ($checkouts, $placements) {
            $record = ($key->source === 'placement' ? $placements : $checkouts)->get($key->id);

            return $record ? new AssetTransactionRow($record) : null;
        })->filter()->values();
    }
}
