<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\StockCount;
use App\Models\StockCountItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StockCountController extends Controller
{
    private function perPage(Request $request): int
    {
        $size = $request->integer('per_page');

        return in_array($size, [10, 25, 50, 100, 250, 500], true) ? $size : 50;
    }

    public function index(Request $request)
    {
        $query = StockCount::query();
        if ($request->filled('search')) {
            $like = '%'.$request->string('search')->trim().'%';
            $query->where(fn ($q) => $q->where('name', 'like', $like)
                ->orWhereHas('location', fn ($location) => $location->where('name', 'like', $like))
                ->orWhereHas('createdBy', fn ($user) => $user->where('name', 'like', $like)));
        }

        $counts = (clone $query)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $today = (clone $query)->whereDate('created_at', today());
        $summary = ['total' => $counts->sum(), 'today' => $today->count()] + $counts->all();

        if ($request->tab === 'today') {
            $query = $today;
        } elseif (in_array($request->tab, array_keys(StockCount::STATUSES), true)) {
            $query->where('status', $request->tab);
        }

        $sort = in_array($request->sort_by, ['name', 'start_date', 'status'], true) ? $request->sort_by : 'created_at';
        $stockCounts = $query->with(['location', 'createdBy'])->withCount(StockCount::progressCounts())
            ->orderBy($sort, $request->sort_dir === 'asc' ? 'asc' : 'desc')->orderByDesc('id')
            ->paginate($this->perPage($request))->withQueryString();

        return view('pages.stock-counts.index', compact('stockCounts', 'summary'));
    }

    public function create()
    {
        return view('pages.stock-counts.create', [
            'stockCount' => new StockCount,
            'locations' => Location::orderBy('name')->get(),
        ]);
    }

    private function details(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'location_id' => 'nullable|integer|exists:locations,id',
            'start_date' => 'required|date',
            'notes' => 'nullable|string',
        ]);
    }

    public function store(Request $request)
    {
        $stockCount = StockCount::create($this->details($request) + ['created_by_user_id' => auth()->id()]);

        return redirect()->route('stock-counts.show', $stockCount)->with('success', 'Audit created. Add assets to start verification.');
    }

    public function show(Request $request, StockCount $stockCount)
    {
        $stockCount->load(['location', 'createdBy'])->loadCount(StockCount::progressCounts());
        $query = $stockCount->items();
        if ($request->filled('search')) {
            $query->whereHas('asset', fn ($asset) => $asset->filter($request->only('search')));
        }

        $counts = (clone $query)->selectRaw('found_status, count(*) as total')->groupBy('found_status')->pluck('total', 'found_status');
        $results = StockCountItem::RESULTS;
        if ($request->result === 'pending') {
            $query->whereNull('found_status');
        } elseif (in_array($request->result, array_keys($results), true)) {
            $query->where('found_status', $request->result);
        }

        $items = $query->with(['asset.product', 'asset.location', 'verifiedBy'])->orderBy('id')
            ->paginate($this->perPage($request))->withQueryString();
        if ($items->currentPage() > $items->lastPage()) {
            return redirect($items->url($items->lastPage()))->with(session()->only(['success', 'error']));
        }

        return view('pages.stock-counts.show', compact('stockCount', 'items', 'counts', 'results'));
    }

    public function edit(StockCount $stockCount)
    {
        if ($stockCount->isComplete()) {
            return redirect()->route('stock-counts.show', $stockCount)->with('error', 'Completed audits cannot be edited.');
        }

        $stockCount->loadCount('items');
        $locations = Location::orderBy('name')->get();

        return view('pages.stock-counts.edit', compact('stockCount', 'locations'));
    }

    // Serialize changes to the same audit so completion cannot race with asset selection.
    private function lockOpen(StockCount $stockCount): StockCount
    {
        $audit = StockCount::lockForUpdate()->findOrFail($stockCount->id);
        if ($audit->isComplete()) {
            throw ValidationException::withMessages(['audit' => 'This audit has already been completed.']);
        }

        return $audit;
    }

    public function update(Request $request, StockCount $stockCount)
    {
        $details = $this->details($request);
        DB::transaction(function () use ($stockCount, $details) {
            $audit = $this->lockOpen($stockCount);
            $audit->fill($details);
            if ($audit->isDirty('location_id') && $audit->items()->exists()) {
                throw ValidationException::withMessages(['location_id' => 'The location is fixed once assets have been added.']);
            }
            $audit->save();
        });

        return redirect()->route('stock-counts.show', $stockCount)->with('success', 'Audit updated.');
    }

    public function destroy(StockCount $stockCount)
    {
        $stockCount->delete();

        return redirect()->route('stock-counts.index')->with('success', 'Audit deleted.');
    }

    public function addAssets(Request $request, StockCount $stockCount)
    {
        if ($stockCount->isComplete()) {
            return redirect()->route('stock-counts.show', $stockCount)->with('error', 'Completed audits cannot be edited.');
        }

        $assets = $stockCount->eligibleAssets()->filter($request->only('search'))
            ->with(['product', 'location', 'currentCheckout', 'status', 'assignedToUser'])->orderBy('asset_tag')->orderBy('id')
            ->paginate($this->perPage($request))->withQueryString();

        return view('pages.stock-counts.add-assets', compact('stockCount', 'assets'));
    }

    public function processAddAssets(Request $request, StockCount $stockCount)
    {
        $ids = $request->validate([
            'asset_ids' => 'required|array',
            'asset_ids.*' => 'required|integer|distinct',
        ])['asset_ids'];

        DB::transaction(function () use ($stockCount, $ids) {
            $audit = $this->lockOpen($stockCount);
            $assets = $audit->eligibleAssets()->whereKey($ids)->with(['currentCheckout', 'status'])->lockForUpdate()->get();
            if ($assets->count() !== count($ids)) {
                throw ValidationException::withMessages(['asset_ids' => 'Selection changed. Choose assets at this location that are not already in the audit.']);
            }

            $now = now();
            StockCountItem::insert($assets->map(fn ($asset) => [
                'stock_count_id' => $audit->id,
                'asset_id' => $asset->id,
                'expected_status' => StockCountItem::expectedStatus($asset),
                'created_at' => $now,
                'updated_at' => $now,
            ])->all());
            $audit->update(['status' => 'in_progress']);
        });

        return redirect()->route('stock-counts.show', $stockCount)->with('success', count($ids).' '.str('asset')->plural(count($ids)).' added to the audit.');
    }

    public function verifyItem(Request $request, StockCount $stockCount, StockCountItem $item)
    {
        abort_unless($item->stockCount()->is($stockCount), 404);
        $details = $request->validate([
            'found_status' => ['required', Rule::in(array_keys(StockCountItem::RESULTS))],
            'notes' => 'nullable|string|max:1000',
        ]);

        $completed = DB::transaction(function () use ($stockCount, $item, $details) {
            $audit = $this->lockOpen($stockCount);
            $row = $audit->items()->findOrFail($item->id);
            abort_unless($row->asset()->exists(), 404);
            $row->update($details + [
                'verified_by_user_id' => auth()->id(),
                'verified_at' => now(),
            ]);

            if ($audit->items()->whereNull('found_status')->exists()) {
                $audit->update(['status' => 'in_progress']);

                return false;
            }

            $audit->update(['status' => 'completed', 'end_date' => today()]);

            return true;
        });

        return back()->with('success', $completed ? 'All assets verified. Audit completed.' : 'Verification saved.');
    }

    public function markComplete(StockCount $stockCount)
    {
        DB::transaction(function () use ($stockCount) {
            $audit = $this->lockOpen($stockCount);
            if (! $audit->items()->exists() || $audit->items()->whereNull('found_status')->exists()) {
                throw ValidationException::withMessages(['audit' => 'Add assets and verify every item before completing the audit.']);
            }

            $audit->update(['status' => 'completed', 'end_date' => today()]);
        });

        return back()->with('success', 'Audit completed.');
    }

    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer|distinct|exists:stock_counts,id',
        ]);

        StockCount::whereIn('id', $request->ids)->delete();

        return redirect()->route('stock-counts.index')->with('success', 'Selected audits deleted.');
    }
}
