<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Category;
use App\Models\Component;
use App\Models\Location;
use App\Models\MasterCategory;
use App\Models\Product;
use App\Models\Status;
use App\Models\Ticket;
use App\Models\Vendor;
use App\Services\ComponentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ComponentController extends Controller
{
    protected ComponentService $componentService;

    public function __construct(ComponentService $componentService)
    {
        $this->componentService = $componentService;
    }

    public function index(Request $request)
    {
        $query = Component::query()->with(['category', 'location', 'assignedAsset.assignedToUser', 'assignedAsset.product', 'status']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%$search%")
                    ->orWhere('component_tag', 'like', "%$search%")
                    ->orWhere('serial', 'like', "%$search%")
                    ->orWhere('model_number', 'like', "%$search%")
                    ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%$search%"))
                    ->orWhereHas('category', fn ($c) => $c->where('name', 'like', "%$search%"))
                    ->orWhereHas('assignedAsset', fn ($a) => $a->where('asset_tag', 'like', "%$search%")->orWhere('device_name', 'like', "%$search%"));
            });
        }

        foreach (['product_id', 'category_id', 'status_id', 'location_id'] as $field) {
            if ($request->filled($field)) {
                $value = $request->input($field);
                $query->whereIn($field, array_filter(is_array($value) ? $value : explode(',', $value)));
            }
        }

        if ($request->filled('created_from')) {
            $query->whereDate('components.created_at', '>=', $request->created_from);
        }

        if ($request->filled('created_to')) {
            $query->whereDate('components.created_at', '<=', $request->created_to);
        }

        $summary = ['total' => (clone $query)->count()];
        foreach (['today', ...array_keys(Component::STATUS_GROUPS)] as $tab) {
            $summary[$tab] = (clone $query)->inventoryTab($tab)->count();
        }
        $query->inventoryTab($request->input('tab'));

        $perPage = in_array((int) $request->input('per_page'), [10, 25, 50, 100, 250, 500]) ? (int) $request->input('per_page') : 50;
        $sortBy = $request->input('sort_by');
        $sortDir = strtolower($request->input('sort_dir')) === 'asc' ? 'asc' : 'desc';

        if ($sortBy === 'component_tag' || $sortBy === 'tag') {
            $query->orderBy('component_tag', $sortDir);
        } elseif ($sortBy === 'name') {
            $query->orderBy('name', $sortDir);
        } elseif ($sortBy === 'category') {
            $query->orderBy(Category::select('name')->whereColumn('categories.id', 'components.category_id'), $sortDir);
        } elseif ($sortBy === 'status') {
            $query->orderBy(Status::select('name')->whereColumn('statuses.id', 'components.status_id'), $sortDir);
        } elseif ($sortBy === 'quantity' || $sortBy === 'qty') {
            $query->orderBy('qty', $sortDir);
        } elseif ($sortBy === 'purchase_cost' || $sortBy === 'cost') {
            $query->orderBy('purchase_cost', $sortDir);
        } elseif ($sortBy === 'created_at') {
            $query->orderBy('created_at', $sortDir);
        } else {
            $query->latest();
        }

        $components = $query->orderBy('components.id', $sortBy === 'created_at' ? $sortDir : 'desc')->paginate($perPage)->withQueryString();

        $componentMasterCat = MasterCategory::where('name', 'IT Component')->first();

        $products = Product::where('master_category_id', $componentMasterCat?->id)
            ->orderBy('name')
            ->get();
        $categories = Category::where('master_category_id', $componentMasterCat?->id)
            ->orderBy('name')
            ->get();
        $statuses = Status::where('master_category_id', $componentMasterCat?->id)
            ->orderBy('name')
            ->get();
        $locations = Location::orderBy('name')->get();

        return view('pages.components.index', compact('components', 'products', 'categories', 'statuses', 'locations', 'summary'));
    }

    private function formOptions(): array
    {
        $componentMasterCat = MasterCategory::where('name', 'IT Component')->first();

        $products = Product::where('master_category_id', $componentMasterCat?->id)
            ->with(['brand', 'category'])
            ->orderBy('name')
            ->get();

        $productOpts = $products->map(fn ($p) => [
            'id' => $p->id,
            'text' => $p->name.($p->brand ? ' ('.$p->brand->name.')' : '').($p->category ? ' - '.$p->category->name : ''),
        ])->values()->all();

        $statuses = Status::where('master_category_id', $componentMasterCat?->id)
            ->whereNotIn('name', Component::STATUS_GROUPS['installed'])->orderBy('name')->get();
        $statusOpts = $statuses->map(fn ($s) => ['id' => $s->id, 'text' => $s->name])->values()->all();
        $readyStatus = $statuses->firstWhere('name', 'Ready') ?? $statuses->first(fn ($s) => in_array($s->name, Component::STATUS_GROUPS['ready'], true));

        $locations = Location::orderBy('name')->get();
        $locationOpts = $locations->map(fn ($l) => ['id' => $l->id, 'text' => $l->name])->values()->all();

        $vendors = Vendor::orderBy('name')->get();
        $vendorOpts = $vendors->map(fn ($v) => ['id' => $v->id, 'text' => $v->name])->values()->all();

        return compact('productOpts', 'statusOpts', 'readyStatus', 'locationOpts', 'vendorOpts');
    }

    public function create()
    {
        return view('pages.components.create', $this->formOptions());
    }

    private function validatedComponent(Request $request, ?Component $component = null): array
    {
        $masterId = MasterCategory::where('name', 'IT Component')->value('id');

        return $request->validate([
            'component_tag' => ['nullable', 'string', 'max:255', Rule::unique('components')->ignore($component?->id)],
            'product_id' => ['required', Rule::exists('products', 'id')->where('master_category_id', $masterId)],
            'status_id' => [
                Rule::excludeIf((bool) $component?->assigned_asset_id),
                'nullable', Rule::exists('statuses', 'id')->where('master_category_id', $masterId)->whereNotIn('name', Component::STATUS_GROUPS['installed']),
            ],
            'model_number' => 'nullable|string|max:255',
            'serial' => 'nullable|string|max:255',
            'qty' => $component ? 'required|integer|min:0' : 'required|integer|min:1',
            'min_qty' => 'nullable|integer|min:0',
            'purchase_cost' => 'nullable|numeric|min:0',
            'purchase_date' => 'nullable|date',
            'release_date' => 'nullable|date',
            'warranty_months' => 'nullable|integer|min:0',
            'vendor_id' => 'nullable|exists:vendors,id',
            'location_id' => 'nullable|exists:locations,id',
            'notes' => 'nullable|string',
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validatedComponent($request);
        $totalQty = $this->componentService->createBatch($validated);

        if ($request->has('create_another')) {
            return redirect()->route('components.create')->with('success', "{$totalQty} component unit(s) created successfully. Add another batch.");
        }

        return redirect()->route('components.index')->with('success', "{$totalQty} component unit(s) created successfully.");
    }

    public function show(Component $component)
    {
        $component->load(['status', 'product.brand', 'category', 'location', 'vendor', 'assignedAsset.assignedToUser',
            'assignedAsset.product', 'assignedAsset.department', 'custodyEvents.asset', 'custodyEvents.actor', 'custodyEvents.custodian']);
        $assetOpts = $component->canInstall()
            ? Asset::with(['product', 'assignedToUser'])->orderBy('asset_tag')->get()->map(fn ($asset) => [
                'id' => $asset->id,
                'text' => implode(' · ', array_filter([$asset->asset_tag, $asset->device_name, $asset->product?->name, $asset->assignedToUser?->name])),
            ])->all()
            : [];

        $tickets = Ticket::with('status')
            ->where(function ($q) use ($component) {
                $q->where('problem_description', 'like', '%'.($component->component_tag ?: $component->name).'%');
                if ($component->assignedAsset) {
                    $q->orWhere('asset_id', $component->assigned_asset_id);
                }
            })
            ->latest()
            ->take(15)
            ->get();

        return view('pages.components.show', compact('component', 'assetOpts', 'tickets'));
    }

    public function edit(Component $component)
    {
        return view('pages.components.edit', ['component' => $component] + $this->formOptions());
    }

    public function update(Request $request, Component $component)
    {
        $validated = $this->validatedComponent($request, $component);
        $this->componentService->updateComponent($component, $validated);

        return redirect()->route('components.index')->with('success', 'Component updated successfully.');
    }

    public function destroy(Component $component)
    {
        $deleted = DB::transaction(function () use ($component) {
            $current = Component::lockForUpdate()->findOrFail($component->id);

            return ! $current->assigned_asset_id && $current->delete();
        });
        if (! $deleted) {
            return back()->with('error', 'Detach this component before deleting it.');
        }

        return redirect()->route('components.index')->with('success', 'Component deleted successfully.');
    }

    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:components,id',
        ]);

        $deleted = DB::transaction(function () use ($request) {
            $selection = Component::whereKey($request->ids);
            $items = (clone $selection)->orderBy('id')->lockForUpdate()->get(['id', 'assigned_asset_id']);
            if ($items->contains(fn ($item) => $item->assigned_asset_id !== null)) {
                return false;
            }

            $selection->delete();

            return true;
        });
        if (! $deleted) {
            return back()->with('error', 'Detach installed components before deleting them.');
        }

        return redirect()->route('components.index')->with('success', 'Selected components deleted successfully.');
    }

    public function checkout(Request $request, Component $component)
    {
        $request->validate([
            'asset_id' => 'required|exists:assets,id',
            'release_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        $asset = Asset::with(['assignedToUser', 'product.category'])->findOrFail($request->asset_id);
        $this->componentService->checkout($component, $asset, $request->release_date, $request->notes);

        $assetName = $asset->product?->name ?? $asset->device_name ?? $asset->asset_tag;

        return back()->with('success', "Component {$component->component_tag} ({$component->name}) checked out & installed to {$assetName} ({$asset->asset_tag}). Maintenance ticket generated.");
    }

    public function checkin(Request $request, Component $component)
    {
        if (! $component->assigned_asset_id) {
            return back()->with('error', 'Component unit is not currently installed on any asset.');
        }

        $request->validate([
            'host_id' => ['sometimes', 'integer', Rule::in([$component->assigned_asset_id])],
            'notes' => 'nullable|string',
        ], [
            'host_id.in' => 'The host assignment changed. Review the current host first.',
        ]);

        $asset = $component->assignedAsset;
        $this->componentService->checkin($component, $request->notes);

        $assetName = $asset?->product?->name ?? $asset?->device_name ?? $asset?->asset_tag ?? 'Asset';

        return back()->with('success', "Component {$component->component_tag} ({$component->name}) checked in & removed from {$assetName}. Maintenance ticket generated.");
    }
}
