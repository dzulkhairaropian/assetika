<?php

namespace App\Http\Controllers;

use App\Exports\AssetsExport;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Company;
use App\Models\Department;
use App\Models\Depreciation;
use App\Models\Location;
use App\Models\OperatingSystem;
use App\Models\Product;
use App\Models\Status;
use App\Models\User;
use App\Models\Vendor;
use App\Services\AssetService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AssetController extends Controller
{
    protected AssetService $assetService;

    public function __construct(AssetService $assetService)
    {
        $this->assetService = $assetService;
    }

    public function export(Request $request)
    {
        return (new AssetsExport($request->all()))->download('assets-'.now()->format('Y-m-d').'.xlsx');
    }

    private function replacementCategories(): Builder
    {
        return Category::whereHas('masterCategory', fn ($q) => $q->where('name', 'IT Asset'));
    }

    public function updateReplacementAlerts(Request $request)
    {
        $settings = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'useful_life_years' => ['required', 'integer', 'between:1,30'],
            'replacement_notice_months' => ['required', 'integer', 'between:1,12'],
        ]);

        $category = $this->replacementCategories()->findOrFail($settings['category_id']);
        $category->update([
            'useful_life_years' => $settings['useful_life_years'],
            'replacement_notice_months' => $settings['replacement_notice_months'],
        ]);

        return to_route('assets.replacements', ['tab' => 'due_soon', 'category_id' => $category->id])
            ->with('success', "Age alerts saved for {$category->name}.");
    }

    public function requestReplacement(Request $request, Asset $asset)
    {
        $validated = $request->validate(['replacement_request_reason' => 'nullable|string|max:500']);

        return DB::transaction(function () use ($asset, $request, $validated) {
            $asset = Asset::whereKey($asset)->lockForUpdate()->firstOrFail();
            if (! $asset->isActiveForReplacement()) {
                return back()->with('error', 'Only active assets can be added to the replacement planner.');
            }

            $filter = ['search' => $asset->asset_tag];
            if (Asset::whereKey($asset)->eligibleForReplacement()->exists()) {
                return to_route('assets.replacements', $filter)->with('success', 'This asset is already in the replacement planner.');
            }

            $asset->replacement_requested_at = now();
            $asset->replacement_requested_by = $request->user()->id;
            $asset->replacement_request_reason = $validated['replacement_request_reason'] ?? null;
            $asset->save();

            return to_route('assets.replacements', ['tab' => 'manual', ...$filter])
                ->with('success', "Added {$asset->asset_tag} to the replacement planner for review.");
        });
    }

    public function withdrawReplacement(Asset $asset)
    {
        if ($asset->replacement_requested_at) {
            $asset->clearReplacementRequest();
            $asset->save();
        }

        return back()->with('success', 'Manual request withdrawn. Automatic replacement criteria still apply.');
    }

    private function replacementPlan(Request $request): array
    {
        $deviceType = $request->input('type');
        $tab = $request->input('tab', $request->input('priority'));
        $query = Asset::with([
            'product.category',
            'product.brand',
            'status',
            'department.company',
            'location',
            'currentCheckout.checkedOutToUser.department',
            'assignedToUser',
            'replacementRequester:id,name',
            'activePlacement.site.customer',
        ])
            ->withCount(['maintenances', 'tickets'])
            ->withSum('maintenances', 'cost');

        if ($request->filled('category_id')) {
            $query->whereHas('product', fn ($q) => $q->where('category_id', $request->category_id));
        }

        if ($request->filled('company_id')) {
            $query->whereHas('department', fn ($q) => $q->where('company_id', $request->company_id));
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->filled('status_id')) {
            $query->where('status_id', $request->status_id);
        }
        if ($request->filled('search')) {
            $like = '%'.$request->search.'%';
            $query->where(function ($q) use ($like) {
                $q->where('asset_tag', 'like', $like)
                    ->orWhere('serial_number', 'like', $like)
                    ->orWhere('device_name', 'like', $like)
                    ->orWhere('notes', 'like', $like)
                    ->orWhere('replacement_request_reason', 'like', $like)
                    ->orWhereHas('assignedToUser', fn ($u) => $u->where('name', 'like', $like))
                    ->orWhereHas('currentCheckout.checkedOutToUser', fn ($u) => $u->where('name', 'like', $like));
            });
        }

        $upcoming = (clone $query)->replacementDueSoon($deviceType);
        $query->eligibleForReplacement($deviceType);
        $allEligible = (clone $query)->get();
        $statusGroups = [
            'deployed' => ['deployed'],
            'broken' => ['broken'],
            'ready' => ['ready to deploy', 'ready'],
            'service' => ['service', 'service & repair', 'in repair', 'maintenance'],
            'retired' => ['retired', 'disposal', 'disposed'],
        ];
        $groups = array_fill_keys(['manual', 'user_needs', 'troubled', 'critical', 'high', 'medium', 'low', ...array_keys($statusGroups)], []);
        $rank = [];
        foreach ($allEligible as $asset) {
            $status = strtolower($asset->placementStatus());
            $evaluation = $asset->replacement_evaluation;
            $groups[strtolower($evaluation['tier'])][] = $asset->id;
            $rank[$asset->id] = ($evaluation['score'] * 100) + min(99, (int) round(($asset->age_years ?? 0) * 10));

            if ($asset->replacement_requested_at) {
                $groups['manual'][] = $asset->id;
            }
            if ($asset->isCurrentlyCheckedOut()) {
                $groups['user_needs'][] = $asset->id;
            }
            if ($status === 'broken' || in_array($status, $statusGroups['service'], true)
                || $evaluation['maint_count'] >= 2 || $evaluation['ticket_count'] >= 3) {
                $groups['troubled'][] = $asset->id;
            }
            foreach ($statusGroups as $name => $statuses) {
                if (in_array($status, $statuses, true)) {
                    $groups[$name][] = $asset->id;
                }
            }
        }

        $summary = [
            'total' => $allEligible->count(),
            'due_soon' => (clone $upcoming)->count(),
            ...array_map('count', $groups),
        ];

        if ($tab === 'due_soon') {
            $query = $upcoming;
        } elseif (isset($groups[$tab])) {
            $query->whereKey($groups[$tab]);
        }

        return [$query, $summary, $rank];
    }

    public function replacements(Request $request)
    {
        [$query, $replacementSummary, $rank] = $this->replacementPlan($request);
        $deviceType = $request->input('type');
        $tab = $request->input('tab', $request->input('priority'));
        $perPage = in_array((int) $request->input('per_page'), [10, 25, 50, 100]) ? (int) $request->input('per_page') : 25;
        $sortBy = $request->input('sort_by');
        $sortDir = strtolower((string) $request->input('sort_dir')) === 'asc' ? 'asc' : 'desc';

        if ($sortBy === 'asset_tag') {
            $query->orderBy('assets.asset_tag', $sortDir);
        } elseif ($sortBy === 'age' || $sortBy === 'release_date') {
            $query->orderByRaw("COALESCE(assets.release_date, assets.purchase_date, assets.created_at) $sortDir");
        } elseif ($sortBy === 'purchase_cost' || $sortBy === 'cost') {
            $query->orderBy('assets.purchase_cost', $sortDir);
        } elseif ($sortBy === 'notes' || $sortBy === 'note') {
            $query->orderBy('assets.notes', $sortDir);
        } elseif ($sortBy === 'status') {
            $query->orderBy(Status::select('name')->whereColumn('statuses.id', 'assets.status_id'), $sortDir);
        } elseif ($sortBy === 'holder' || $sortBy === 'assigned_holder') {
            $query->orderBy(
                User::select('name')
                    ->join('asset_checkouts', 'users.id', '=', 'asset_checkouts.checked_out_to_user_id')
                    ->whereColumn('asset_checkouts.id', 'assets.current_checkout_id'),
                $sortDir
            );
        } else {
            $orderedIds = $tab === 'due_soon'
                ? (clone $query)->get()->sortBy('replacement_due_date')->pluck('id')->values()
                : collect($rank)->sortDesc()->keys();

            if ($orderedIds->isNotEmpty()) {
                $cases = $orderedIds->map(fn ($id, $idx) => "WHEN {$id} THEN {$idx}")->implode(' ');
                $query->orderByRaw("CASE assets.id {$cases} ELSE 999999 END");
            } else {
                $query->latest('assets.release_date');
            }
        }
        $assets = $query->paginate($perPage)->withQueryString();

        $companies = Company::orderBy('name')->get();
        $departments = Department::orderBy('name')->get();
        $categories = $this->replacementCategories()->orderBy('name')->get();
        $statuses = Status::whereHas('masterCategory', fn ($q) => $q->where('name', 'IT Asset'))->get();

        $replacementStockOptions = Asset::with(['product.brand', 'product.category', 'status'])
            ->availableForCheckout()
            ->whereNull('replacement_requested_at')
            ->whereHas('status', fn ($q) => $q->whereIn('name', ['Ready to Deploy', 'Ready']))
            ->orderByDesc('release_date')
            ->orderByDesc('purchase_date')
            ->get()
            ->map(fn ($item) => [
                'id' => $item->id,
                'asset_tag' => $item->asset_tag,
                'device_name' => $item->device_name ?: 'Unnamed Device',
                'model' => trim(($item->product?->brand?->name ?? '').' '.($item->product?->model ?? $item->product?->name ?? '')),
                'category' => $item->product?->category?->name ?? '-',
                'age_years' => $item->age_years ?? 0.0,
                'useful_life_years' => $item->useful_life_years,
                'is_aged' => $item->isDueForReplacement(),
                'notes' => $item->notes ?? '',
            ])
            ->values();

        return view('pages.assets.replacements', compact(
            'assets',
            'companies',
            'departments',
            'categories',
            'statuses',
            'deviceType',
            'tab',
            'replacementSummary',
            'replacementStockOptions'
        ));
    }

    public function exportReplacements(Request $request)
    {
        [$query] = $this->replacementPlan($request);
        $assetIds = $query->pluck('assets.id')->all();

        // An empty ID filter in the general inventory export means "all assets".
        return (new AssetsExport(['ids' => $assetIds ?: [0]]))->download('hardware-replacement-plan-'.now()->format('Y-m-d').'.xlsx');
    }

    public function index(Request $request)
    {
        $baseQuery = Asset::with([
            'product.category', 'product.brand',
            'status', 'assignedToUser', 'department.company',
            'location', 'vendor', 'depreciation',
            'currentCheckout.checkedOutToUser',
            'lastCheckout.checkedOutToUser', 'activePlacement.site.customer',
        ])->filter($request->except('tab'));

        $now4 = Carbon::now()->subYears(4);
        $agedScope = function ($q) use ($now4) {
            $q->where(function ($sub) use ($now4) {
                $sub->where('assets.release_date', '<=', $now4)
                    ->orWhere(function ($s2) use ($now4) {
                        $s2->whereNull('assets.release_date')
                            ->where('assets.purchase_date', '<=', $now4);
                    });
            });
        };

        $inventorySummary = [
            'total' => (clone $baseQuery)->count(),
            'today' => (clone $baseQuery)->whereDate('assets.created_at', Carbon::today())->count(),
            'draft' => (clone $baseQuery)->whereHas('status', fn ($q) => $q->whereIn('name', ['Draft']))->count(),
            'placed' => (clone $baseQuery)->whereHas('activePlacement')->count(),
            'ready' => (clone $baseQuery)->availableForCheckout()->whereHas('status', fn ($q) => $q->whereIn('name', ['Ready to Deploy']))->count(),
            'deployed' => (clone $baseQuery)->whereHas('status', fn ($q) => $q->whereIn('name', ['Deployed', 'Borrowed']))->count(),
            'in_service' => (clone $baseQuery)->whereHas('status', fn ($q) => $q->whereIn('name', ['Service', 'Maintenance', 'In Repair']))->count(),
            'broken' => (clone $baseQuery)->whereHas('status', fn ($q) => $q->whereIn('name', ['Broken']))->count(),
            'retired' => (clone $baseQuery)->whereHas('status', fn ($q) => $q->whereIn('name', ['Retired', 'Disposal']))->count(),
            'sold' => (clone $baseQuery)->whereHas('status', fn ($q) => $q->whereIn('name', ['Sold', 'For Sale']))->count(),
            'aged' => (clone $baseQuery)->where($agedScope)->count(),
        ];

        $query = (clone $baseQuery);
        if ($request->filled('tab')) {
            $query->filter(['tab' => $request->input('tab')]);
        }

        $perPage = in_array((int) $request->input('per_page'), [10, 25, 50, 100, 250, 500]) ? (int) $request->input('per_page') : 50;
        $sortBy = $request->input('sort_by');
        $sortDir = strtolower((string) $request->input('sort_dir')) === 'asc' ? 'asc' : 'desc';

        if ($sortBy === 'asset_tag') {
            $query->orderBy('assets.asset_tag', $sortDir);
        } elseif ($sortBy === 'name' || $sortBy === 'device_name') {
            $query->orderBy('assets.device_name', $sortDir);
        } elseif ($sortBy === 'serial_number' || $sortBy === 'serial') {
            $query->orderBy('assets.serial_number', $sortDir);
        } elseif ($sortBy === 'status' || $sortBy === 'lifecycle') {
            $query->orderBy(Status::select('name')->whereColumn('statuses.id', 'assets.status_id'), $sortDir);
        } elseif ($sortBy === 'purchase_cost' || $sortBy === 'cost') {
            $query->orderBy('assets.purchase_cost', $sortDir);
        } elseif ($sortBy === 'notes' || $sortBy === 'note') {
            $query->orderBy('assets.notes', $sortDir);
        } elseif ($sortBy === 'holder' || $sortBy === 'assigned_holder') {
            $query->orderBy(
                User::select('name')
                    ->join('asset_checkouts', 'users.id', '=', 'asset_checkouts.checked_out_to_user_id')
                    ->whereColumn('asset_checkouts.id', 'assets.current_checkout_id'),
                $sortDir
            );
        } elseif ($sortBy === 'age' || $sortBy === 'acquisition') {
            $query->orderByRaw("COALESCE(assets.release_date, assets.purchase_date, assets.created_at) {$sortDir}");
        } elseif ($sortBy === 'purchase_date') {
            $query->orderBy('assets.purchase_date', $sortDir);
        } elseif ($sortBy === 'warranty_expiry_date' || $sortBy === 'warranty') {
            $query->orderBy('assets.warranty_expiry_date', $sortDir);
        } else {
            $query->latest('assets.created_at')->orderByDesc('assets.id');
        }

        $assets = $query->paginate($perPage)->withQueryString();
        $statuses = Status::whereHas('masterCategory', function ($q) {
            $q->where('name', 'IT Asset');
        })->get();
        $departments = Department::all();
        $locations = Location::all();
        $products = Product::whereHas('masterCategory', function ($q) {
            $q->where('name', 'IT Asset');
        })->get();
        $categories = Category::whereHas('masterCategory', function ($q) {
            $q->where('name', 'IT Asset');
        })->get();
        $depreciations = Depreciation::all();

        // Get distinct years from release_date, purchase_date, and created_at
        $isSqlite = DB::connection()->getDriverName() === 'sqlite';
        $yearFunc = $isSqlite ? "strftime('%%Y', %s)" : 'YEAR(%s)';

        $yearsFromRelease = Asset::whereNotNull('release_date')
            ->selectRaw(sprintf($yearFunc, 'release_date').' as yr')
            ->distinct()
            ->pluck('yr');
        $yearsFromPurchase = Asset::whereNotNull('purchase_date')
            ->selectRaw(sprintf($yearFunc, 'purchase_date').' as yr')
            ->distinct()
            ->pluck('yr');
        $availableYears = $yearsFromRelease->merge($yearsFromPurchase)
            ->push(now()->year)
            ->map(fn ($y) => (int) $y)
            ->unique()
            ->filter()
            ->sortDesc()
            ->values();

        $companies = Company::orderBy('name')->get();

        $canManagePlanner = $request->user()->hasAnyRole(['super_admin', 'group_admin', 'it_admin']);
        $plannerIds = $canManagePlanner
            ? Asset::whereKey($assets->getCollection()->modelKeys())->eligibleForReplacement()->pluck('assets.id')->flip()
            : collect();

        $placeableIds = $canManagePlanner
            ? Asset::whereKey($assets->getCollection()->modelKeys())->placeable()->pluck('assets.id')->flip()
            : collect();

        return view('pages.assets.index', compact('assets', 'statuses', 'departments', 'companies', 'locations', 'products', 'categories', 'depreciations', 'inventorySummary', 'availableYears', 'canManagePlanner', 'plannerIds', 'placeableIds'));
    }

    public function clone(Asset $asset)
    {
        return redirect()->route('assets.create', ['clone_from' => $asset->id]);
    }

    public function create(Request $request)
    {
        $clonedAsset = null;
        if ($request->filled('clone_from')) {
            $clonedAsset = Asset::with(['product.brand', 'product.category', 'department.company'])->find($request->clone_from);
        }

        $products = Product::with(['category', 'brand'])
            ->whereHas('masterCategory', function ($q) {
                $q->where('name', 'IT Asset');
            })->get();
        $statuses = Status::whereHas('masterCategory', function ($q) {
            $q->where('name', 'IT Asset');
        })->get();
        $vendors = Vendor::all();
        $operatingSystems = OperatingSystem::all();
        $departments = Department::with('company')->get();
        $locations = Location::all();
        $depreciations = Depreciation::all();

        $productOpts = $products->map(fn ($product) => [
            'id' => $product->id,
            'text' => trim($product->brand?->name.' '.$product->name)
                .($product->category ? ' ('.$product->category->name.')' : ''),
        ])->toArray();
        $statusOpts = $statuses->map(fn ($s) => ['id' => $s->id, 'text' => $s->name])->toArray();
        $vendorOpts = $vendors->map(fn ($v) => ['id' => $v->id, 'text' => $v->name])->toArray();
        $deptOpts = $departments->map(fn ($d) => ['id' => $d->id, 'text' => $d->name.($d->company ? ' - '.$d->company->name : '')])->toArray();
        $locationOpts = $locations->map(fn ($l) => ['id' => $l->id, 'text' => $l->name])->toArray();
        $osOpts = $operatingSystems->map(fn ($o) => ['id' => $o->id, 'text' => $o->name])->toArray();

        return view('pages.assets.create', compact(
            'products', 'statuses', 'vendors', 'operatingSystems', 'departments', 'locations', 'depreciations',
            'productOpts', 'statusOpts', 'vendorOpts', 'deptOpts', 'locationOpts', 'osOpts', 'clonedAsset'
        ));
    }

    public function store(Request $request)
    {
        $isDraft = $request->input('is_draft') == '1';

        if ($isDraft) {
            $validated = $request->validate([
                'product_id' => 'nullable|exists:products,id',
                'status_id' => 'nullable|exists:statuses,id',
                'vendor_id' => 'nullable|exists:vendors,id',
                'operating_system_id' => 'nullable|exists:operating_systems,id',
                'department_id' => 'nullable|exists:departments,id',
                'location_id' => 'nullable|exists:locations,id',
                'serial_number' => 'nullable|string|unique:assets,serial_number',
                'user_name' => 'nullable|string',
                'license_windows' => 'nullable|string',
                'license_office' => 'nullable|string',
                'specification' => 'nullable|string',
                'accessories' => 'nullable|string',
                'purchase_date' => 'nullable|date',
                'release_date' => 'nullable|date',
                'warranty_expiry_date' => 'nullable|date',
                'purchase_cost' => 'nullable|numeric',
                'notes' => 'nullable|string',
                'asset_tag' => 'nullable|string|unique:assets,asset_tag',
                'device_name' => 'nullable|string',
                'depreciation_id' => 'nullable|exists:depreciations,id',
                'sale_price' => 'nullable|numeric',
                'buyer_name' => 'nullable|string',
                'sale_date' => 'nullable|date',
                'is_components_stripped' => 'nullable|boolean',
            ]);

            if (empty($validated['status_id']) || $isDraft) {
                $draftStatus = Status::firstOrCreate(
                    ['name' => 'Draft'],
                    ['color' => 'gray', 'icon' => 'file-text']
                );
                $validated['status_id'] = $draftStatus->id;
            }
        } else {
            $validated = $request->validate([
                'product_id' => 'required|exists:products,id',
                'status_id' => 'required|exists:statuses,id',
                'vendor_id' => 'nullable|exists:vendors,id',
                'operating_system_id' => 'nullable|exists:operating_systems,id',
                'department_id' => 'required|exists:departments,id',
                'location_id' => 'nullable|exists:locations,id',
                'serial_number' => 'required|string|unique:assets,serial_number',
                'user_name' => 'nullable|string',
                'license_windows' => 'nullable|string',
                'license_office' => 'nullable|string',
                'specification' => 'nullable|string',
                'accessories' => 'nullable|string',
                'purchase_date' => 'nullable|date',
                'release_date' => 'required|date',
                'warranty_expiry_date' => 'nullable|date',
                'purchase_cost' => 'nullable|numeric',
                'depreciation_id' => 'nullable|exists:depreciations,id',
                'notes' => 'nullable|string',
                'sale_price' => 'nullable|numeric',
                'buyer_name' => 'nullable|string',
                'sale_date' => 'nullable|date',
                'is_components_stripped' => 'nullable|boolean',
            ]);
        }

        $asset = Asset::create($validated);

        if ($request->has('create_another')) {
            return redirect()->route('assets.create')->with('success', 'Asset created successfully. Add another one.');
        }

        return redirect()->route('assets.index')->with('success', $isDraft ? 'Asset saved as draft successfully.' : 'Asset created successfully.');
    }

    public function productKey(Asset $asset, string $product): JsonResponse
    {
        $key = match ($product) {
            'windows' => $asset->license_windows,
            'office' => $asset->license_office,
        };
        abort_if(blank($key), 404);

        return response()->json(['product_key' => $key])->header('Cache-Control', 'private, no-store');
    }

    public function show(Asset $asset)
    {
        $asset->load([
            'product.category', 'product.brand', 'status', 'vendor', 'operatingSystem', 'department.company', 'location',
            'assignedToUser.department',
            'currentCheckout.checkedOutToUser.department', 'currentCheckout.checkedOutByUser', 'currentCheckout.department', 'currentCheckout.location',
            'lastCheckout.checkedOutToUser.department', 'lastCheckout.checkedOutByUser', 'lastCheckout.checkedInByUser', 'lastCheckout.department', 'lastCheckout.location', 'lastCheckout.checkinStatus',
            'checkoutHistory.checkedOutToUser.department', 'checkoutHistory.department', 'checkoutHistory.location', 'checkoutHistory.checkinStatus', 'checkoutHistory.checkedInByUser',
            'maintenances.maintenanceType', 'activePlacement.site.customer', 'placements.site.customer',
            'tickets.status', 'tickets.priority', 'tickets.assignedTo',
            'activityLogs.user', 'installedComponents.product', 'installedComponents.vendor',
            'custodyEvents.actor', 'custodyEvents.custodian', 'custodyEvents.component',
            'custodyEvents.transfer.fromDepartment', 'custodyEvents.transfer.toDepartment',
            'custodyEvents.transfer.fromLocation', 'custodyEvents.transfer.toLocation',
        ]);

        $canManagePlacement = auth()->user()->hasAnyRole(['super_admin', 'group_admin', 'it_admin']);
        $canPlace = $canManagePlacement && Asset::whereKey($asset)->placeable()->exists();

        return view('pages.assets.show', compact('asset', 'canManagePlacement', 'canPlace'));
    }

    public function edit(Asset $asset)
    {
        $products = Product::with(['category', 'brand'])
            ->whereHas('masterCategory', function ($q) {
                $q->where('name', 'IT Asset');
            })->get();
        $statuses = Status::whereHas('masterCategory', function ($q) {
            $q->where('name', 'IT Asset');
        })->get();
        $vendors = Vendor::all();
        $operatingSystems = OperatingSystem::all();
        $departments = Department::with('company')->get();
        $locations = Location::all();
        $depreciations = Depreciation::all();

        $productOpts = $products->map(fn ($p) => ['id' => $p->id, 'text' => ($p->brand->name ?? '').' - '.$p->model.' ('.($p->category->name ?? '').')'])->toArray();
        $statusOpts = $statuses->map(fn ($s) => ['id' => $s->id, 'text' => $s->name])->toArray();
        $vendorOpts = $vendors->map(fn ($v) => ['id' => $v->id, 'text' => $v->name])->toArray();
        $deptOpts = $departments->map(fn ($d) => ['id' => $d->id, 'text' => $d->name.($d->company ? ' - '.$d->company->name : '')])->toArray();
        $locationOpts = $locations->map(fn ($l) => ['id' => $l->id, 'text' => $l->name])->toArray();
        $osOpts = $operatingSystems->map(fn ($o) => ['id' => $o->id, 'text' => $o->name])->toArray();

        return view('pages.assets.edit', compact(
            'asset', 'products', 'statuses', 'vendors', 'operatingSystems', 'departments', 'locations', 'depreciations',
            'productOpts', 'statusOpts', 'vendorOpts', 'deptOpts', 'locationOpts', 'osOpts'
        ));
    }

    public function update(Request $request, Asset $asset)
    {
        $isDraft = $request->input('is_draft') == '1';

        if ($isDraft) {
            $validated = $request->validate([
                'product_id' => 'nullable|exists:products,id',
                'status_id' => 'nullable|exists:statuses,id',
                'vendor_id' => 'nullable|exists:vendors,id',
                'operating_system_id' => 'nullable|exists:operating_systems,id',
                'department_id' => 'nullable|exists:departments,id',
                'location_id' => 'nullable|exists:locations,id',
                'serial_number' => 'nullable|string|unique:assets,serial_number,'.$asset->id,
                'user_name' => 'nullable|string',
                'license_windows' => 'nullable|string',
                'license_office' => 'nullable|string',
                'specification' => 'nullable|string',
                'accessories' => 'nullable|string',
                'purchase_date' => 'nullable|date',
                'release_date' => 'nullable|date',
                'warranty_expiry_date' => 'nullable|date',
                'purchase_cost' => 'nullable|numeric',
                'notes' => 'nullable|string',
                'asset_tag' => 'nullable|string|unique:assets,asset_tag,'.$asset->id,
                'device_name' => 'nullable|string',
                'depreciation_id' => 'nullable|exists:depreciations,id',
                'sale_price' => 'nullable|numeric',
                'buyer_name' => 'nullable|string',
                'sale_date' => 'nullable|date',
                'is_components_stripped' => 'nullable|boolean',
            ]);

            $draftStatus = Status::firstOrCreate(
                ['name' => 'Draft'],
                ['color' => 'gray', 'icon' => 'file-text']
            );
            $validated['status_id'] = $draftStatus->id;
        } else {
            $validated = $request->validate([
                'product_id' => 'required|exists:products,id',
                'status_id' => 'required|exists:statuses,id',
                'vendor_id' => 'nullable|exists:vendors,id',
                'operating_system_id' => 'nullable|exists:operating_systems,id',
                'department_id' => 'required|exists:departments,id',
                'location_id' => 'nullable|exists:locations,id',
                'serial_number' => 'required|string|unique:assets,serial_number,'.$asset->id,
                'user_name' => 'nullable|string',
                'license_windows' => 'nullable|string',
                'license_office' => 'nullable|string',
                'specification' => 'nullable|string',
                'accessories' => 'nullable|string',
                'purchase_date' => 'nullable|date',
                'release_date' => 'required|date',
                'warranty_expiry_date' => 'nullable|date',
                'purchase_cost' => 'nullable|numeric',
                'depreciation_id' => 'nullable|exists:depreciations,id',
                'notes' => 'nullable|string',
                'sale_price' => 'nullable|numeric',
                'buyer_name' => 'nullable|string',
                'sale_date' => 'nullable|date',
                'is_components_stripped' => 'nullable|boolean',
            ]);
        }

        $asset->update($validated);

        return redirect()->route('assets.index')->with('success', $isDraft ? 'Asset saved as draft successfully.' : 'Asset updated successfully.');
    }

    public function printLabel(Asset $asset)
    {
        $asset->load(['product.category', 'product.brand', 'department.company', 'location']);
        $assets = collect([$asset]);

        return view('pages.labels.print', compact('assets'));
    }

    public function destroy(Asset $asset)
    {
        $asset->delete();

        return redirect()->route('assets.index')->with('success', 'Asset deleted successfully.');
    }

    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:assets,id',
        ]);

        $assets = Asset::whereIn('id', $request->ids)->with('activePlacement')->get();
        if ($assets->contains(fn ($asset) => $asset->activePlacement)) {
            return back()->with('error', 'Return customer placements before deleting the selected assets.');
        }
        foreach ($assets as $asset) {
            $asset->delete();
        }

        return redirect()->route('assets.index')->with('success', 'Selected assets deleted successfully.');
    }

    public function bulkEdit(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:assets,id',
            'status_id' => 'nullable|exists:statuses,id',
            'department_id' => 'nullable|exists:departments,id',
            'location_id' => 'nullable|exists:locations,id',
            'vendor_id' => 'nullable|exists:vendors,id',
        ]);

        $data = array_filter($request->only(['status_id', 'department_id', 'location_id', 'vendor_id']));

        if (empty($data)) {
            return back()->with('error', 'No changes selected.');
        }

        $assets = Asset::whereIn('id', $request->ids)->get();
        foreach ($assets as $asset) {
            $asset->update($data);
        }

        return redirect()->route('assets.index')->with('success', count($assets).' assets updated successfully.');
    }

    public function bulkCheckoutForm(Request $request)
    {
        $rawIds = $request->input('ids');
        if (empty($rawIds)) {
            return redirect()->route('assets.index')->with('error', 'Please select at least one available asset to check out using the checkboxes.');
        }

        $ids = is_array($rawIds) ? $rawIds : array_filter(explode(',', (string) $rawIds));
        $assets = Asset::whereIn('id', $ids)
            ->availableForCheckout()
            ->whereHas('status', fn ($q) => $q->where('name', 'Ready to Deploy'))
            ->get();

        if ($assets->isEmpty()) {
            return redirect()->route('assets.index')->with('error', 'None of the selected assets are currently available for checkout.');
        }

        $users = User::orderBy('name')->get();
        $departments = Department::all();
        $locations = Location::all();

        return view('pages.assets.bulk-checkout', compact('assets', 'users', 'departments', 'locations'));
    }

    public function bulkCheckout(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:assets,id',
            'checked_out_to_user_id' => 'required|exists:users,id',
            'location_id' => 'nullable|exists:locations,id',
            'department_id' => 'nullable|exists:departments,id',
            'supervisor_user_id' => 'nullable|exists:users,id',
            'checked_out_at' => 'nullable|date',
            'expected_return_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        $toUser = User::findOrFail($request->checked_out_to_user_id);
        $assets = Asset::whereIn('id', $request->ids)
            ->availableForCheckout()
            ->whereHas('status', fn ($q) => $q->where('name', 'Ready to Deploy'))
            ->get();

        $count = 0;
        foreach ($assets as $asset) {
            $this->assetService->processCheckout($asset, $toUser, [
                'location_id' => $request->location_id,
                'department_id' => $request->department_id,
                'supervisor_user_id' => $request->supervisor_user_id,
                'checkout_date' => $request->checked_out_at ?? now(),
                'expected_return_date' => $request->expected_return_date,
                'notes' => $request->notes,
            ]);
            $count++;
        }

        $skipped = count($request->ids) - $count;

        return redirect()->route('assets.index')->with('success', "{$count} assets checked out successfully.".($skipped > 0 ? " {$skipped} skipped (already checked out or not ready)." : ''));
    }

    public function publicScan($assetId)
    {
        $asset = Asset::withoutGlobalScopes()->findOrFail($assetId);
        $asset->load([
            'product.brand',
            'product.category',
            'operatingSystem',
            'status',
            'location',
            'department.company',
            'maintenances' => function ($q) {
                $q->orderBy('start_date', 'desc');
            },
        ]);

        $title = ($asset->asset_tag ?? 'Asset').' | '.config('app.name');

        return view('pages.assets.public-scan', compact('asset', 'title'));
    }

    public function myAssets(Request $request)
    {
        $user = $request->user();
        $canDownloadHandover = $user->hasAnyRole(['super_admin', 'group_admin', 'it_admin']);
        $activeCheckout = fn ($checkout) => $checkout
            ->where('checked_out_to_user_id', $user->id)
            ->whereNull('checked_in_at');
        $query = Asset::where(fn (Builder $assets) => $assets
            ->where('assigned_to_user_id', $user->id)
            ->orWhereHas('currentCheckout', $activeCheckout));

        $search = $request->string('search')->trim()->toString();
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('asset_tag', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%")
                    ->orWhere('device_name', 'like', "%{$search}%")
                    ->orWhereHas('product', function ($pq) use ($search) {
                        $pq->where('name', 'like', "%{$search}%")
                            ->orWhereHas('brand', function ($bq) use ($search) {
                                $bq->where('name', 'like', "%{$search}%");
                            });
                    });
            });
        }

        $computerCategory = fn (Builder $category) => $category->whereIn(
            DB::raw('LOWER(name)'), ['notebook', 'laptop', 'desktop', 'pc', 'workstation']
        );
        $computers = (clone $query)->whereHas('product.category', $computerCategory);
        $handovers = (clone $query)->whereHas('currentCheckout', $activeCheckout);
        $total = $query->count();
        $computerCount = $computers->count();
        $summary = [
            'total' => $total,
            'laptops' => $computerCount,
            'other' => $total - $computerCount,
            'bast_count' => $handovers->count(),
        ];

        $tab = in_array($request->input('tab'), ['laptops', 'other', 'bast'], true) ? $request->input('tab') : null;
        [$filtered, $filteredTotal] = match ($tab) {
            'laptops' => [$computers, $summary['laptops']],
            'other' => [$query->whereDoesntHave('product.category', $computerCategory), $summary['other']],
            'bast' => [$handovers, $summary['bast_count']],
            default => [$query, $summary['total']],
        };
        if ($canDownloadHandover) {
            $filtered->with(['department.company', 'currentCheckout.checkedOutToUser']);
        }
        $perPage = in_array((int) $request->input('per_page'), [10, 25, 50, 100, 250, 500]) ? (int) $request->input('per_page') : 50;
        $assets = $filtered->with([
            'product.category', 'product.brand', 'status', 'location',
            'currentCheckout' => $activeCheckout,
            'currentCheckout.location',
        ])->latest('assets.created_at')->orderByDesc('assets.id')->paginate($perPage, total: $filteredTotal)->withQueryString();

        return view('pages.assets.my-assets', compact('assets', 'summary', 'tab', 'canDownloadHandover'));
    }
}
