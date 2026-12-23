<?php

namespace App\Http\Controllers;

use App\Helpers\AppSetting;
use App\Models\Asset;
use App\Models\AssetCheckout;
use App\Models\AssetMaintenance;
use App\Models\AssetPlacement;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\ConsumableRequestItem;
use App\Models\ConsumableTransaction;
use App\Models\Department;
use App\Models\MasterCategory;
use App\Models\Product;
use App\Models\Renewal;
use App\Models\Status;
use App\Models\Ticket;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    private function calculateTrend($current, $previous)
    {
        if ($previous === 0) {
            return $current > 0 ? 100 : 0;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    public function index()
    {
        $startOfMonth = now()->startOfMonth();
        $cacheTtl = 60; // Cache heavy aggregation for 60 seconds

        $scopeKey = 'u'.(auth()->id() ?? 'guest');
        $metrics = Cache::remember("dashboard_metrics_summary:{$scopeKey}", $cacheTtl, function () use ($startOfMonth) {
            $totalAssets = Asset::count();
            $totalAssetsPrev = Asset::where('created_at', '<', $startOfMonth)->count();

            $deployed = Asset::whereHas('status', fn ($q) => $q->where('name', 'Deployed'))->count();
            $deployedPrev = Asset::whereHas('status', fn ($q) => $q->where('name', 'Deployed'))->where('created_at', '<', $startOfMonth)->count();

            $broken = Asset::whereHas('status', fn ($q) => $q->where('name', 'Broken'))->count();
            $brokenPrev = Asset::whereHas('status', fn ($q) => $q->where('name', 'Broken'))->where('created_at', '<', $startOfMonth)->count();

            $brokenDisposal = Asset::whereHas('status', fn ($q) => $q->whereIn('name', ['Broken', 'Retired']))->count();
            $brokenDisposalPrev = Asset::whereHas('status', fn ($q) => $q->whereIn('name', ['Broken', 'Retired']))->where('created_at', '<', $startOfMonth)->count();

            $service = Asset::whereHas('status', fn ($q) => $q->where('name', 'Service'))->count();
            $servicePrev = Asset::whereHas('status', fn ($q) => $q->where('name', 'Service'))->where('created_at', '<', $startOfMonth)->count();

            $readyForSale = Asset::whereHas('status', fn ($q) => $q->whereIn('name', ['Ready for Sale', 'For Sale', 'Available for Sale']))->count();
            $readyForSalePrev = Asset::whereHas('status', fn ($q) => $q->whereIn('name', ['Ready for Sale', 'For Sale', 'Available for Sale']))->where('created_at', '<', $startOfMonth)->count();

            return [
                'totalAssets' => $totalAssets,
                'totalAssetsTrend' => $this->calculateTrend($totalAssets, $totalAssetsPrev),
                'deployed' => $deployed,
                'deployedTrend' => $this->calculateTrend($deployed, $deployedPrev),
                'broken' => $broken,
                'brokenTrend' => $this->calculateTrend($broken, $brokenPrev),
                'brokenDisposal' => $brokenDisposal,
                'brokenDisposalTrend' => $this->calculateTrend($brokenDisposal, $brokenDisposalPrev),
                'service' => $service,
                'serviceTrend' => $this->calculateTrend($service, $servicePrev),
                'readyForSale' => $readyForSale,
                'readyForSaleTrend' => $this->calculateTrend($readyForSale, $readyForSalePrev),
            ];
        });

        extract($metrics);

        // Placements and returns change availability immediately, even within the cache window.
        $readyQuery = Asset::availableForCheckout()->whereHas('status', fn ($q) => $q->whereIn('name', Asset::READY_STATUSES));
        $readyToDeploy = (clone $readyQuery)->count();
        $readyToDeployTrend = $this->calculateTrend($readyToDeploy, $readyQuery->where('created_at', '<', $startOfMonth)->count());

        $totalConsumables = Consumable::sum('quantity');

        $recentCheckouts = AssetCheckout::with(['asset.product.brand', 'asset.department', 'asset.status', 'checkedOutToUser.department'])
            ->latest('checked_out_at')
            ->limit(5)
            ->get();

        // Recent Consumable Checkouts
        $recentConsumableCheckouts = ConsumableTransaction::with(['consumable.product', 'checkedOutToUser.department'])
            ->where('type', 'checkout')
            ->latest('transaction_date')
            ->limit(5)
            ->get();

        // Chart Data 1: Assets by Status
        $statuses = Status::whereHas('masterCategory', function ($q) {
            $q->where('name', 'IT Asset');
        })->get();

        // Categories separated by Master Category
        $itAssetMaster = MasterCategory::where('name', 'like', 'IT Asset%')->first();
        $categories = collect();
        if ($itAssetMaster) {
            $categories = Category::where('master_category_id', $itAssetMaster->id)->orderBy('name')->get();
        }
        if ($categories->isEmpty()) {
            $categories = Category::orderBy('name')->get();
        }

        $consumableMaster = MasterCategory::where('name', 'like', '%Consumable%')->first();
        $consumableCategories = collect();
        if ($consumableMaster) {
            $consumableCategories = Category::where('master_category_id', $consumableMaster->id)->orderBy('name')->get();
        }
        if ($consumableCategories->isEmpty()) {
            $consumableCategories = $categories;
        }

        // Chart Data 1: Status Distribution with Category filter
        $statusColorsPalette = [
            'Ready to Deploy' => '#12b76a', // Emerald Green
            Asset::PLACED_STATUS => '#0891b2',
            'Deployed' => AppSetting::get('brand_color'), // Primary accent
            'Borrowed' => '#8b5cf6',        // Purple
            'Service' => '#f79009',         // Amber
            'In Repair' => '#f59e0b',       // Amber
            'Maintenance' => '#d97706',     // Dark Amber
            'Draft' => '#06b6d4',           // Cyan
            'Broken' => '#f04438',          // Red
            'Retired' => '#64748b',         // Slate
            'Disposal' => '#475569',        // Dark Slate
            'Checked Out' => '#3b82f6',     // Indigo Blue
            'Returned' => '#10b981',        // Teal
            'Ready for Sale' => '#ec4899',  // Pink
            'For Sale' => '#f43f5e',        // Rose
            'Sold' => '#059669',            // Dark Green
        ];

        $fallbackColors = ['#a855f7', '#14b8a6', '#eab308', '#6366f1', '#d97706', '#ec4899', '#f43f5e'];

        // Read current custody once for the entire distribution, including each category.
        $groups = Asset::query()
            ->leftJoin('products as model', 'model.id', '=', 'assets.product_id')
            ->leftJoin('statuses as condition_status', 'condition_status.id', '=', 'assets.status_id')
            ->leftJoinSub(AssetPlacement::active()->select('asset_id')->distinct(), 'placed', 'placed.asset_id', '=', 'assets.id')
            ->groupBy('model.category_id', 'condition_status.name')
            ->select(['model.category_id', 'condition_status.name as condition_name'])
            ->selectRaw('COUNT(*) as units, COUNT(placed.asset_id) as placed_units')
            ->toBase()->get();

        $labels = $statuses->pluck('name')->push(Asset::PLACED_STATUS)
            ->merge($groups->map(fn ($group) => $group->condition_name ?? 'Unknown'))->unique()->values();
        $colors = $labels->map(fn ($name, $index) => $statusColorsPalette[$name] ?? $fallbackColors[$index % count($fallbackColors)]);
        $counts = [];
        foreach ($groups as $group) {
            $condition = $group->condition_name ?? 'Unknown';
            $placed = in_array($condition, Asset::READY_STATUSES, true) ? (int) $group->placed_units : 0;
            foreach (array_filter(['all', $group->category_id]) as $key) {
                $counts[$key][$condition] = ($counts[$key][$condition] ?? 0) + $group->units - $placed;
                $counts[$key][Asset::PLACED_STATUS] = ($counts[$key][Asset::PLACED_STATUS] ?? 0) + $placed;
            }
        }

        $chartDataByCategory = [];
        foreach (['all', ...$categories->pluck('id')->all()] as $key) {
            $chartDataByCategory[$key] = [
                'labels' => $labels->all(),
                'data' => $labels->map(fn ($name) => $counts[$key][$name] ?? 0)->all(),
                'colors' => $colors->all(),
            ];
        }

        $chartData = $chartDataByCategory['all'];

        // Chart Data 2: Department with most assets by Category
        $deptDataByCategory = [];
        $deptColorsList = [AppSetting::get('brand_color'), '#12b76a', '#3b82f6', '#8b5cf6', '#06b6d4', '#ec4899', '#f43f5e', '#14b8a6', '#6366f1', '#d97706'];

        $deptOverall = Department::withCount('assets')
            ->orderBy('assets_count', 'desc')
            ->limit(5)
            ->get();

        $deptDataByCategory['all'] = [
            'labels' => $deptOverall->pluck('name')->toArray(),
            'data' => $deptOverall->pluck('assets_count')->toArray(),
            'colors' => array_slice($deptColorsList, 0, $deptOverall->count()),
        ];

        foreach ($categories as $cat) {
            $deptCat = Department::withCount(['assets' => function ($q) use ($cat) {
                $q->whereHas('product', fn ($pr) => $pr->where('category_id', $cat->id));
            }])
                ->orderBy('assets_count', 'desc')
                ->limit(5)
                ->get();

            $deptDataByCategory[$cat->id] = [
                'labels' => $deptCat->pluck('name')->toArray(),
                'data' => $deptCat->pluck('assets_count')->toArray(),
                'colors' => array_slice($deptColorsList, 0, $deptCat->count()),
            ];
        }

        $deptChartData = $deptDataByCategory['all'];

        $productDataByCategory = [];

        // All Categories
        $overallProducts = Product::withCount('assets')
            ->orderBy('assets_count', 'desc')
            ->limit(5)
            ->get();

        $productDataByCategory['all'] = [
            'labels' => $overallProducts->pluck('name')->toArray(),
            'data' => $overallProducts->pluck('assets_count')->toArray(),
        ];

        // Group by category
        foreach ($categories as $cat) {
            $catProducts = Product::where('category_id', $cat->id)
                ->withCount('assets')
                ->orderBy('assets_count', 'desc')
                ->limit(5)
                ->get();

            $productDataByCategory[$cat->id] = [
                'labels' => $catProducts->pluck('name')->toArray(),
                'data' => $catProducts->pluck('assets_count')->toArray(),
            ];
        }

        // Chart Data 4: Monthly Purchases by Release Date / Purchase Date
        $isSqlite = \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'sqlite';
        $yearRawExpr = $isSqlite ? "strftime('%Y', COALESCE(release_date, purchase_date)) as year" : 'YEAR(COALESCE(release_date, purchase_date)) as year';
        $yearCondition = $isSqlite ? "strftime('%Y', COALESCE(release_date, purchase_date)) = ?" : 'YEAR(COALESCE(release_date, purchase_date)) = ?';

        $purchaseYears = Asset::where(function ($q) {
            $q->whereNotNull('release_date')->orWhereNotNull('purchase_date');
        })
            ->selectRaw($yearRawExpr)
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year')
            ->map(fn ($year) => (string) $year)
            ->values();

        $purchaseYear = request('purchase_year');
        if (! $purchaseYear || ! $purchaseYears->contains($purchaseYear)) {
            $purchaseYear = $purchaseYears->first() ?? (string) now()->year;
        }

        $purchaseCategoryId = request('purchase_category_id');

        $baseTimelineQuery = Asset::where(function ($q) {
            $q->whereNotNull('release_date')->orWhereNotNull('purchase_date');
        })
            ->whereRaw($yearCondition, [$purchaseYear]);

        if ($purchaseCategoryId && $purchaseCategoryId !== 'all') {
            $baseTimelineQuery->whereHas('product', function ($q) use ($purchaseCategoryId) {
                $q->where('category_id', $purchaseCategoryId);
            });
        }

        $monthlyPurchasesRaw = $baseTimelineQuery
            ->get()
            ->groupBy(function ($asset) {
                $date = $asset->release_date ?? $asset->purchase_date;

                return $date->format('Y-m');
            })
            ->map(function ($group) {
                $date = $group->first()->release_date ?? $group->first()->purchase_date;

                return [
                    'label' => $date->format('M Y'),
                    'count' => $group->count(),
                ];
            })
            ->sortKeys()
            ->values();

        $purchaseChartData = [
            'labels' => $monthlyPurchasesRaw->pluck('label'),
            'data' => $monthlyPurchasesRaw->pluck('count'),
        ];

        // Also pre-build category data per purchase year for instant client-side category switching
        $purchaseDataByCategory = [];
        $allYearAssets = Asset::with('product')
            ->where(function ($q) {
                $q->whereNotNull('release_date')->orWhereNotNull('purchase_date');
            })
            ->whereRaw($yearCondition, [$purchaseYear])
            ->get();

        $monthlyAll = $allYearAssets
            ->groupBy(fn ($a) => ($a->release_date ?? $a->purchase_date)->format('Y-m'))
            ->map(fn ($g) => ['label' => ($g->first()->release_date ?? $g->first()->purchase_date)->format('M Y'), 'count' => $g->count()])
            ->sortKeys()->values();

        $purchaseDataByCategory['all'] = [
            'labels' => $monthlyAll->pluck('label')->toArray(),
            'data' => $monthlyAll->pluck('count')->toArray(),
        ];

        foreach ($categories as $cat) {
            $catAssets = $allYearAssets->filter(fn ($a) => $a->product?->category_id == $cat->id);
            $monthlyCat = $catAssets
                ->groupBy(fn ($a) => ($a->release_date ?? $a->purchase_date)->format('Y-m'))
                ->map(fn ($g) => ['label' => ($g->first()->release_date ?? $g->first()->purchase_date)->format('M Y'), 'count' => $g->count()])
                ->sortKeys()->values();

            $purchaseDataByCategory[$cat->id] = [
                'labels' => $monthlyCat->pluck('label')->toArray(),
                'data' => $monthlyCat->pluck('count')->toArray(),
            ];
        }

        $purchaseChartYears = $purchaseYears->toArray();
        $purchaseChartYear = $purchaseYear;

        // Chart Data 5: Consumables most requested (Top 5) with Consumable Category filter
        $consumableDataByCategory = [];

        $requestedConsumables = ConsumableRequestItem::with(['consumable.product'])
            ->select('consumable_id', \DB::raw('sum(quantity_requested) as total_requested'))
            ->groupBy('consumable_id')
            ->orderBy('total_requested', 'desc')
            ->limit(5)
            ->get();

        if ($requestedConsumables->isEmpty() || $requestedConsumables->sum('total_requested') == 0) {
            // Fallback: Query from ConsumableTransaction (type = checkout)
            $requestedConsumables = ConsumableTransaction::with(['consumable.product'])
                ->where('type', 'checkout')
                ->select('consumable_id', \DB::raw('sum(quantity) as total_requested'))
                ->groupBy('consumable_id')
                ->orderBy('total_requested', 'desc')
                ->limit(5)
                ->get();
        }

        $consumableDataByCategory['all'] = [
            'labels' => $requestedConsumables->map(fn ($item) => $item->consumable->product->name ?? 'Unknown Consumable')->toArray(),
            'data' => $requestedConsumables->pluck('total_requested')->map(fn ($val) => (int) $val)->toArray(),
        ];

        foreach ($consumableCategories as $cat) {
            $catConsumables = ConsumableRequestItem::with(['consumable.product'])
                ->whereHas('consumable.product', fn ($q) => $q->where('category_id', $cat->id))
                ->select('consumable_id', \DB::raw('sum(quantity_requested) as total_requested'))
                ->groupBy('consumable_id')
                ->orderBy('total_requested', 'desc')
                ->limit(5)
                ->get();

            if ($catConsumables->isEmpty() || $catConsumables->sum('total_requested') == 0) {
                $catConsumables = ConsumableTransaction::with(['consumable.product'])
                    ->where('type', 'checkout')
                    ->whereHas('consumable.product', fn ($q) => $q->where('category_id', $cat->id))
                    ->select('consumable_id', \DB::raw('sum(quantity) as total_requested'))
                    ->groupBy('consumable_id')
                    ->orderBy('total_requested', 'desc')
                    ->limit(5)
                    ->get();
            }

            $consumableDataByCategory[$cat->id] = [
                'labels' => $catConsumables->map(fn ($item) => $item->consumable->product->name ?? 'Unknown Consumable')->toArray(),
                'data' => $catConsumables->pluck('total_requested')->map(fn ($val) => (int) $val)->toArray(),
            ];
        }

        $consumableChartData = $consumableDataByCategory['all'];

        // Chart Data 6: Consumable Distribution Timeline (Line Chart)
        $txYearRaw = $isSqlite ? "strftime('%Y', transaction_date) as year" : 'YEAR(transaction_date) as year';
        $txYearCondition = $isSqlite ? "strftime('%Y', transaction_date) = ?" : 'YEAR(transaction_date) = ?';

        $consumableTxYears = ConsumableTransaction::whereNotNull('transaction_date')
            ->selectRaw($txYearRaw)
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year')
            ->map(fn ($y) => (string) $y)
            ->values();

        $consumableTxYear = request('consumable_year');
        if (! $consumableTxYear || ! $consumableTxYears->contains($consumableTxYear)) {
            $consumableTxYear = $consumableTxYears->first() ?? (string) now()->year;
        }

        $allYearConsumableTx = ConsumableTransaction::with(['consumable.product'])
            ->where('type', 'checkout')
            ->whereNotNull('transaction_date')
            ->whereRaw($txYearCondition, [$consumableTxYear])
            ->get();

        $consumableTimelineByCategory = [];

        $monthlyConsumableAll = $allYearConsumableTx
            ->groupBy(fn ($t) => $t->transaction_date ? $t->transaction_date->format('Y-m') : now()->format('Y-m'))
            ->map(fn ($g) => ['label' => ($g->first()->transaction_date ?? now())->format('M Y'), 'count' => (int) $g->sum('quantity')])
            ->sortKeys()->values();

        $consumableTimelineByCategory['all'] = [
            'labels' => $monthlyConsumableAll->pluck('label')->toArray(),
            'data' => $monthlyConsumableAll->pluck('count')->toArray(),
        ];

        foreach ($consumableCategories as $cat) {
            $catTx = $allYearConsumableTx->filter(fn ($t) => $t->consumable?->product?->category_id == $cat->id);
            $monthlyCatTx = $catTx
                ->groupBy(fn ($t) => ($t->transaction_date ?? now())->format('Y-m'))
                ->map(fn ($g) => ['label' => ($g->first()->transaction_date ?? now())->format('M Y'), 'count' => (int) $g->sum('quantity')])
                ->sortKeys()->values();

            $consumableTimelineByCategory[$cat->id] = [
                'labels' => $monthlyCatTx->pluck('label')->toArray(),
                'data' => $monthlyCatTx->pluck('count')->toArray(),
            ];
        }

        // Realtime Timeframe Datasets for Consumables & Asset Purchases
        $nowTime = now();
        $consumableTxAll = ConsumableTransaction::where('type', 'checkout')->whereNotNull('transaction_date')->get();

        $consumableTimeframes = [
            '12months' => [
                'labels' => collect(range(11, 0))->map(fn ($i) => $nowTime->copy()->subMonthsNoOverflow($i)->format('M Y'))->toArray(),
                'data' => collect(range(11, 0))->map(function ($i) use ($consumableTxAll, $nowTime) {
                    $m = $nowTime->copy()->subMonthsNoOverflow($i);

                    return (int) $consumableTxAll->filter(fn ($t) => $t->transaction_date && $t->transaction_date->format('Y-m') === $m->format('Y-m'))->sum('quantity');
                })->toArray(),
            ],
            '30days' => [
                'labels' => collect(range(29, 0))->map(fn ($i) => $nowTime->copy()->subDays($i)->format('d M'))->toArray(),
                'data' => collect(range(29, 0))->map(function ($i) use ($consumableTxAll, $nowTime) {
                    $d = $nowTime->copy()->subDays($i);

                    return (int) $consumableTxAll->filter(fn ($t) => $t->transaction_date && $t->transaction_date->format('Y-m-d') === $d->format('Y-m-d'))->sum('quantity');
                })->toArray(),
            ],
            '7days' => [
                'labels' => collect(range(6, 0))->map(fn ($i) => $nowTime->copy()->subDays($i)->format('D d M'))->toArray(),
                'data' => collect(range(6, 0))->map(function ($i) use ($consumableTxAll, $nowTime) {
                    $d = $nowTime->copy()->subDays($i);

                    return (int) $consumableTxAll->filter(fn ($t) => $t->transaction_date && $t->transaction_date->format('Y-m-d') === $d->format('Y-m-d'))->sum('quantity');
                })->toArray(),
            ],
            '24hours' => [
                'labels' => collect(range(23, 0))->map(fn ($i) => $nowTime->copy()->subHours($i)->format('H:00'))->toArray(),
                'data' => collect(range(23, 0))->map(function ($i) use ($consumableTxAll, $nowTime) {
                    $h = $nowTime->copy()->subHours($i);

                    return (int) $consumableTxAll->filter(fn ($t) => $t->created_at && $t->created_at->format('Y-m-d H') === $h->format('Y-m-d H'))->sum('quantity');
                })->toArray(),
            ],
        ];

        $allAssetDates = Asset::whereNotNull('purchase_date')->orWhereNotNull('release_date')->get();

        $purchaseTimeframes = [
            '12months' => [
                'labels' => collect(range(11, 0))->map(fn ($i) => $nowTime->copy()->subMonthsNoOverflow($i)->format('M Y'))->toArray(),
                'data' => collect(range(11, 0))->map(function ($i) use ($allAssetDates, $nowTime) {
                    $m = $nowTime->copy()->subMonthsNoOverflow($i);

                    return (int) $allAssetDates->filter(function ($a) use ($m) {
                        $date = $a->purchase_date ?? $a->release_date;

                        return $date && $date->format('Y-m') === $m->format('Y-m');
                    })->count();
                })->toArray(),
            ],
            '30days' => [
                'labels' => collect(range(29, 0))->map(fn ($i) => $nowTime->copy()->subDays($i)->format('d M'))->toArray(),
                'data' => collect(range(29, 0))->map(function ($i) use ($allAssetDates, $nowTime) {
                    $d = $nowTime->copy()->subDays($i);

                    return (int) $allAssetDates->filter(function ($a) use ($d) {
                        $date = $a->purchase_date ?? $a->release_date;

                        return $date && $date->format('Y-m-d') === $d->format('Y-m-d');
                    })->count();
                })->toArray(),
            ],
            '7days' => [
                'labels' => collect(range(6, 0))->map(fn ($i) => $nowTime->copy()->subDays($i)->format('D d M'))->toArray(),
                'data' => collect(range(6, 0))->map(function ($i) use ($allAssetDates, $nowTime) {
                    $d = $nowTime->copy()->subDays($i);

                    return (int) $allAssetDates->filter(function ($a) use ($d) {
                        $date = $a->purchase_date ?? $a->release_date;

                        return $date && $date->format('Y-m-d') === $d->format('Y-m-d');
                    })->count();
                })->toArray(),
            ],
            '24hours' => [
                'labels' => collect(range(23, 0))->map(fn ($i) => $nowTime->copy()->subHours($i)->format('H:00'))->toArray(),
                'data' => collect(range(23, 0))->map(function ($i) use ($allAssetDates, $nowTime) {
                    $h = $nowTime->copy()->subHours($i);

                    return (int) $allAssetDates->filter(fn ($a) => $a->created_at && $a->created_at->format('Y-m-d H') === $h->format('Y-m-d H'))->count();
                })->toArray(),
            ],
        ];

        $allCheckouts = AssetCheckout::whereNotNull('checked_out_at')->orWhereNotNull('checked_in_at')->get();

        $checkoutCheckinTimeframes = [
            '12months' => [
                'labels' => collect(range(11, 0))->map(fn ($i) => $nowTime->copy()->subMonthsNoOverflow($i)->format('M Y'))->toArray(),
                'checkouts' => collect(range(11, 0))->map(function ($i) use ($allCheckouts, $nowTime) {
                    $m = $nowTime->copy()->subMonthsNoOverflow($i);

                    return (int) $allCheckouts->filter(fn ($c) => $c->checked_out_at && $c->checked_out_at->format('Y-m') === $m->format('Y-m'))->count();
                })->toArray(),
                'checkins' => collect(range(11, 0))->map(function ($i) use ($allCheckouts, $nowTime) {
                    $m = $nowTime->copy()->subMonthsNoOverflow($i);

                    return (int) $allCheckouts->filter(fn ($c) => $c->checked_in_at && $c->checked_in_at->format('Y-m') === $m->format('Y-m'))->count();
                })->toArray(),
            ],
            '30days' => [
                'labels' => collect(range(29, 0))->map(fn ($i) => $nowTime->copy()->subDays($i)->format('d M'))->toArray(),
                'checkouts' => collect(range(29, 0))->map(function ($i) use ($allCheckouts, $nowTime) {
                    $d = $nowTime->copy()->subDays($i);

                    return (int) $allCheckouts->filter(fn ($c) => $c->checked_out_at && $c->checked_out_at->format('Y-m-d') === $d->format('Y-m-d'))->count();
                })->toArray(),
                'checkins' => collect(range(29, 0))->map(function ($i) use ($allCheckouts, $nowTime) {
                    $d = $nowTime->copy()->subDays($i);

                    return (int) $allCheckouts->filter(fn ($c) => $c->checked_in_at && $c->checked_in_at->format('Y-m-d') === $d->format('Y-m-d'))->count();
                })->toArray(),
            ],
            '7days' => [
                'labels' => collect(range(6, 0))->map(fn ($i) => $nowTime->copy()->subDays($i)->format('D d M'))->toArray(),
                'checkouts' => collect(range(6, 0))->map(function ($i) use ($allCheckouts, $nowTime) {
                    $d = $nowTime->copy()->subDays($i);

                    return (int) $allCheckouts->filter(fn ($c) => $c->checked_out_at && $c->checked_out_at->format('Y-m-d') === $d->format('Y-m-d'))->count();
                })->toArray(),
                'checkins' => collect(range(6, 0))->map(function ($i) use ($allCheckouts, $nowTime) {
                    $d = $nowTime->copy()->subDays($i);

                    return (int) $allCheckouts->filter(fn ($c) => $c->checked_in_at && $c->checked_in_at->format('Y-m-d') === $d->format('Y-m-d'))->count();
                })->toArray(),
            ],
            '24hours' => [
                'labels' => collect(range(23, 0))->map(fn ($i) => $nowTime->copy()->subHours($i)->format('H:00'))->toArray(),
                'checkouts' => collect(range(23, 0))->map(function ($i) use ($allCheckouts, $nowTime) {
                    $h = $nowTime->copy()->subHours($i);

                    return (int) $allCheckouts->filter(fn ($c) => $c->checked_out_at && $c->checked_out_at->format('Y-m-d H') === $h->format('Y-m-d H'))->count();
                })->toArray(),
                'checkins' => collect(range(23, 0))->map(function ($i) use ($allCheckouts, $nowTime) {
                    $h = $nowTime->copy()->subHours($i);

                    return (int) $allCheckouts->filter(fn ($c) => $c->checked_in_at && $c->checked_in_at->format('Y-m-d H') === $h->format('Y-m-d H'))->count();
                })->toArray(),
            ],
        ];

        $checkoutCheckinTimelineChartData = $checkoutCheckinTimeframes['30days'];

        $allMaintenances = AssetMaintenance::all();

        $maintenanceTimeframes = [
            '12months' => [
                'labels' => collect(range(11, 0))->map(fn ($i) => $nowTime->copy()->subMonthsNoOverflow($i)->format('M Y'))->toArray(),
                'data' => collect(range(11, 0))->map(function ($i) use ($allMaintenances, $nowTime) {
                    $m = $nowTime->copy()->subMonthsNoOverflow($i);

                    return (int) $allMaintenances->filter(function ($main) use ($m) {
                        $date = $main->start_date ?? $main->created_at;

                        return $date && $date->format('Y-m') === $m->format('Y-m');
                    })->count();
                })->toArray(),
            ],
            '30days' => [
                'labels' => collect(range(29, 0))->map(fn ($i) => $nowTime->copy()->subDays($i)->format('d M'))->toArray(),
                'data' => collect(range(29, 0))->map(function ($i) use ($allMaintenances, $nowTime) {
                    $d = $nowTime->copy()->subDays($i);

                    return (int) $allMaintenances->filter(function ($main) use ($d) {
                        $date = $main->start_date ?? $main->created_at;

                        return $date && $date->format('Y-m-d') === $d->format('Y-m-d');
                    })->count();
                })->toArray(),
            ],
            '7days' => [
                'labels' => collect(range(6, 0))->map(fn ($i) => $nowTime->copy()->subDays($i)->format('D d M'))->toArray(),
                'data' => collect(range(6, 0))->map(function ($i) use ($allMaintenances, $nowTime) {
                    $d = $nowTime->copy()->subDays($i);

                    return (int) $allMaintenances->filter(function ($main) use ($d) {
                        $date = $main->start_date ?? $main->created_at;

                        return $date && $date->format('Y-m-d') === $d->format('Y-m-d');
                    })->count();
                })->toArray(),
            ],
            '24hours' => [
                'labels' => collect(range(23, 0))->map(fn ($i) => $nowTime->copy()->subHours($i)->format('H:00'))->toArray(),
                'data' => collect(range(23, 0))->map(function ($i) use ($allMaintenances, $nowTime) {
                    $h = $nowTime->copy()->subHours($i);

                    return (int) $allMaintenances->filter(fn ($main) => $main->created_at && $main->created_at->format('Y-m-d H') === $h->format('Y-m-d H'))->count();
                })->toArray(),
            ],
        ];

        $maintenanceTimelineChartData = $maintenanceTimeframes['30days'];

        $consumableTimelineChartData = $consumableTimelineByCategory['all'];
        $consumableTimelineYears = $consumableTxYears->toArray();
        $consumableTimelineYear = $consumableTxYear;

        $userName = Auth::user() ? Auth::user()->name : 'Guest';
        $greetings = [
            'Welcome back! Hope you have a productive day ahead.',
            'Great to see you again. Let\'s make today count!',
            'Ready to tackle your tasks?',
            'Good to have you back! Your dashboard awaits.',
            'Wishing you a day full of achievements.',
            'What\'s on your agenda today?',
            'Dive into your work.',
            'Here\'s to a successful day.',
            'Your IT assets are ready for management.',
            'Let\'s get things done.',
        ];
        // Store random greeting in session if not already set
        if (! session()->has('dashboard_greeting')) {
            session(['dashboard_greeting' => $greetings[array_rand($greetings)]]);
        }
        $randomGreeting = session('dashboard_greeting');

        $lowStockConsumablesCount = Consumable::where(function ($query) {
            $query->where('quantity', '<=', 0)
                ->orWhereRaw('quantity <= low_threshold');
        })->count();

        $fourYearsAgo = Carbon::now()->subYears(4);
        $assetsOlderThan4Years = Asset::with(['checkedOutToUser.department', 'currentCheckout.checkedOutToUser.department', 'product.brand', 'department', 'status'])
            ->where(function ($query) use ($fourYearsAgo) {
                $query->where('purchase_date', '<=', $fourYearsAgo)
                    ->orWhere(function ($q) use ($fourYearsAgo) {
                        $q->whereNull('purchase_date')
                            ->where('release_date', '<=', $fourYearsAgo);
                    })
                    ->orWhere(function ($q) use ($fourYearsAgo) {
                        $q->whereNull('purchase_date')
                            ->whereNull('release_date')
                            ->where('created_at', '<=', $fourYearsAgo);
                    });
            })
            ->latest()
            ->get();

        // Hardware Lifecycle & Age Distribution Metric
        $allAssets = Asset::all(['id', 'purchase_date', 'release_date', 'created_at']);
        $now = now();
        $ageBuckets = [
            '< 1 Year' => 0,
            '1-2 Years' => 0,
            '2-3 Years' => 0,
            '3-4 Years' => 0,
            '4+ Years' => 0,
        ];

        foreach ($allAssets as $ast) {
            $date = $ast->purchase_date ?? $ast->release_date ?? $ast->created_at;
            if (! $date) {
                continue;
            }
            $years = $date->diffInYears($now);
            if ($years < 1) {
                $ageBuckets['< 1 Year']++;
            } elseif ($years < 2) {
                $ageBuckets['1-2 Years']++;
            } elseif ($years < 3) {
                $ageBuckets['2-3 Years']++;
            } elseif ($years < 4) {
                $ageBuckets['3-4 Years']++;
            } else {
                $ageBuckets['4+ Years']++;
            }
        }

        $assetAgeDistribution = [
            'labels' => array_keys($ageBuckets),
            'data' => array_values($ageBuckets),
        ];

        // Top Hardware Vendors by Volume
        $topVendorsRaw = Brand::query()
            ->withCount(['products as total_assets' => function ($query) {
                $query->join('assets', 'assets.product_id', '=', 'products.id')
                    ->whereNull('assets.deleted_at');
            }])
            ->get()
            ->filter(fn ($b) => $b->total_assets > 0)
            ->sortByDesc('total_assets')
            ->take(5)
            ->values();

        if ($topVendorsRaw->isEmpty()) {
            $topVendorsRaw = Brand::withCount('products')
                ->get()
                ->filter(fn ($b) => $b->products_count > 0)
                ->sortByDesc('products_count')
                ->take(5)
                ->map(function ($b) {
                    $b->total_assets = $b->products_count;

                    return $b;
                })
                ->values();
        }

        $vendorChartData = [
            'labels' => $topVendorsRaw->pluck('name')->toArray(),
            'data' => $topVendorsRaw->pluck('total_assets')->map(fn ($v) => (int) $v)->toArray(),
        ];

        // Financial Metrics
        $allAssetsWithDepr = Asset::with('depreciation')->whereNotNull('purchase_cost')->get();
        $totalBookValue = $allAssetsWithDepr->sum(fn ($a) => $a->bookValue ?? $a->purchase_cost);

        // Status Map for Small-Box Navigation Links
        $statusMap = Status::pluck('id', 'name');
        $readyStatusId = $statusMap['Ready to Deploy'] ?? null;
        $deployedStatusId = $statusMap['Deployed'] ?? null;
        $serviceStatusId = $statusMap['Service'] ?? null;
        $brokenStatusId = $statusMap['Broken'] ?? null;
        $readyForSaleStatusId = $statusMap['Ready for Sale'] ?? ($statusMap['For Sale'] ?? null);

        // Alert & Component Metrics
        $totalComponents = Component::sum('qty');
        $totalComponentUnits = Component::count();
        $readyComponents = Component::whereNull('assigned_asset_id')->count();
        $installedComponents = Component::whereNotNull('assigned_asset_id')->count();
        $serviceComponents = Component::whereHas('status', fn ($s) => $s->whereIn('name', ['In Repair', 'Service', 'Maintenance']))->count();
        $scrappedComponents = Component::whereHas('status', fn ($s) => $s->whereIn('name', ['Scrapped', 'Broken', 'Retired']))->count();

        $componentChartData = [
            'labels' => ['Ready in Stock', 'Installed on Asset', 'Under Repair', 'Retired / Scrapped'],
            'data' => [$readyComponents, $installedComponents, $serviceComponents, $scrappedComponents],
            'colors' => ['#12b76a', AppSetting::get('brand_color'), '#f79009', '#ef4444'],
        ];

        $recentComponentInstallations = Component::with(['assignedAsset.product', 'category', 'product'])
            ->whereNotNull('assigned_asset_id')
            ->latest('updated_at')
            ->take(5)
            ->get();

        $overdueLoansCount = AssetCheckout::overdue()->count();
        $placedCount = AssetPlacement::active()->count();
        $activeLoansCount = AssetCheckout::currentlyCheckedOut()->whereNotNull('expected_return_date')->count();
        $expiringWarrantiesCount = Asset::whereNotNull('warranty_expiry_date')
            ->whereBetween('warranty_expiry_date', [now()->toDateString(), now()->addDays(30)->toDateString()])
            ->count();
        $slaOverdueTicketsCount = Cache::remember('dashboard_sla_overdue_tickets', $cacheTtl, fn () => Ticket::whereNotNull('sla_due_at')
            ->whereNull('sla_paused_at')
            ->whereNull('completed_date')
            ->where('sla_due_at', '<', now())
            ->count());
        $expiringRenewalsCount = Cache::remember('dashboard_expiring_renewals', $cacheTtl, fn () => Renewal::whereNotNull('expiration_date')
            ->whereDate('expiration_date', '>=', now()->toDateString())
            ->whereDate('expiration_date', '<=', now()->addDays(30)->toDateString())
            ->count());
        $deploymentRate = $totalAssets > 0 ? (int) round(($deployed / $totalAssets) * 100) : 0;

        return view('pages.dashboard.it-assets', compact(
            'placedCount',
            'totalAssets',
            'totalAssetsTrend',
            'deploymentRate',
            'overdueLoansCount',
            'activeLoansCount',
            'expiringWarrantiesCount',
            'slaOverdueTicketsCount',
            'expiringRenewalsCount',
            'totalConsumables',
            'totalComponents',
            'totalComponentUnits',
            'readyComponents',
            'installedComponents',
            'componentChartData',
            'recentComponentInstallations',
            'readyToDeploy',
            'readyToDeployTrend',
            'deployed',
            'deployedTrend',
            'broken',
            'brokenTrend',
            'brokenDisposal',
            'brokenDisposalTrend',
            'recentCheckouts',
            'recentConsumableCheckouts',
            'chartData',
            'chartDataByCategory',
            'deptChartData',
            'deptDataByCategory',
            'deptOverall',
            'categories',
            'consumableCategories',
            'productDataByCategory',
            'purchaseChartData',
            'purchaseDataByCategory',
            'purchaseChartYears',
            'purchaseChartYear',
            'consumableChartData',
            'consumableDataByCategory',
            'consumableTimelineChartData',
            'consumableTimelineByCategory',
            'consumableTimeframes',
            'purchaseTimeframes',
            'checkoutCheckinTimelineChartData',
            'checkoutCheckinTimeframes',
            'maintenanceTimelineChartData',
            'maintenanceTimeframes',
            'consumableTimelineYears',
            'consumableTimelineYear',
            'assetsOlderThan4Years',
            'userName',
            'randomGreeting',
            'lowStockConsumablesCount',
            'assetAgeDistribution',
            'vendorChartData',
            'service',
            'serviceTrend',
            'readyForSale',
            'readyForSaleTrend',
            'totalBookValue',
            'readyStatusId',
            'deployedStatusId',
            'serviceStatusId',
            'brokenStatusId',
            'readyForSaleStatusId'
        ));
    }
}
