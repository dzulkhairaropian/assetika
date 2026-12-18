<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Category;
use App\Models\Department;
use App\Support\AcquisitionTimeline;
use Illuminate\Http\Request;

class FinanceDashboardController extends Controller
{
    public function index(Request $request)
    {
        $assetsWithDepr = Asset::with('depreciation')->whereNotNull('purchase_cost')->get();
        $totalPurchaseCost = (float) $assetsWithDepr->sum('purchase_cost');
        $totalBookValue = (float) $assetsWithDepr->sum(fn ($a) => $a->book_value ?? $a->purchase_cost);
        $totalDepreciated = max(0, $totalPurchaseCost - $totalBookValue);

        $totalAssetsWithCost = $assetsWithDepr->where('purchase_cost', '>', 0)->count();
        $avgAssetCost = $totalAssetsWithCost > 0 ? ($totalPurchaseCost / $totalAssetsWithCost) : 0;

        $timeline = new AcquisitionTimeline(
            $assetsWithDepr, $request->integer('purchase_year'), fn (Asset $asset) => $asset->purchase_cost
        );
        $purchaseYears = $timeline->years;
        $selectedYear = $timeline->selectedYear;
        $spendTimelineChartData = $timeline->chart;

        $costs = Asset::query()->select('department_id', 'product_id', 'purchase_cost')->where('purchase_cost', '>', 0);
        $costByCategory = Category::query()
            ->select('categories.id', 'categories.name')
            ->leftJoin('products', 'products.category_id', '=', 'categories.id')
            ->joinSub($costs, 'assets', 'assets.product_id', '=', 'products.id')
            ->selectRaw('SUM(assets.purchase_cost) as total_cost')
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('total_cost')
            ->limit(5)
            ->get();

        $categoryChartData = [
            'labels' => $costByCategory->pluck('name')->toArray(),
            'data' => $costByCategory->pluck('total_cost')->map(fn ($v) => (float) $v)->toArray(),
        ];

        $costByDepartment = Department::query()
            ->select('departments.id', 'departments.name')
            ->joinSub($costs, 'assets', 'assets.department_id', '=', 'departments.id')
            ->selectRaw('SUM(assets.purchase_cost) as total_cost')
            ->groupBy('departments.id', 'departments.name')
            ->orderByDesc('total_cost')
            ->limit(5)
            ->get();

        $departmentChartData = [
            'labels' => $costByDepartment->pluck('name')->toArray(),
            'data' => $costByDepartment->pluck('total_cost')->map(fn ($v) => (float) $v)->toArray(),
        ];

        $recentHighValueAssets = $assetsWithDepr->sortByDesc('purchase_cost')->take(5)
            ->load(['product.brand', 'product.category']);

        $fullyDepreciated = $assetsWithDepr->filter(fn ($asset) => $asset->book_value !== null && $asset->book_value <= 0);
        $fullyDepreciatedCount = $fullyDepreciated->count();
        $fullyDepreciatedAssets = $fullyDepreciated->take(5)->loadMissing('product.brand');

        return view('pages.dashboard.finance', compact(
            'totalPurchaseCost',
            'totalBookValue',
            'totalDepreciated',
            'avgAssetCost',
            'purchaseYears',
            'selectedYear',
            'spendTimelineChartData',
            'categoryChartData',
            'departmentChartData',
            'recentHighValueAssets',
            'fullyDepreciatedCount',
            'fullyDepreciatedAssets'
        ));
    }
}
