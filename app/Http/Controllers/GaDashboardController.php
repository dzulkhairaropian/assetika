<?php

namespace App\Http\Controllers;

use App\Models\GaAsset;
use App\Models\GaAssetAssignment;
use App\Models\GaAssetVehicle;
use App\Models\GaMaintenanceLog;
use App\Support\AcquisitionTimeline;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GaDashboardController extends Controller
{
    public function index(Request $request)
    {
        $assets = GaAsset::get(['purchase_date', 'total_asset_value', 'qty', 'status']);
        $acquisitionCost = fn (GaAsset $asset) => $asset->total_asset_value * $asset->qty;
        $totalAssets = (int) $assets->sum('qty');
        $totalAssetValue = (float) $assets->sum($acquisitionCost);
        $assignments = GaAssetAssignment::whereNull('returned_at');
        $activeAssignments = $assignments->count();
        $assignedUnits = (int) GaAsset::whereIn('id', $assignments->select('asset_id'))->sum('qty');
        $availableUnits = (int) $assets->where('status', 'Available')->sum('qty');
        $pendingMaintenance = GaMaintenanceLog::whereNull('completed_date')->count();
        $totalVehicles = GaAssetVehicle::count();
        $upcomingVehicleTaxes = GaAssetVehicle::whereNotNull('tax_due_date')
            ->whereDate('tax_due_date', '<=', now()->addDays(30))
            ->count();
        $expiringWarranties = GaAsset::whereBetween('warranty_expiry_date', [today(), today()->addDays(30)])->count();
        $monthlyMaintenanceSpend = (float) GaMaintenanceLog::whereYear('completed_date', now()->year)
            ->whereMonth('completed_date', now()->month)
            ->sum('cost');

        $statusYear = (string) $request->get('status_year', 'all');
        $statusMonth = (string) $request->get('status_month', 'all');

        $statusQuery = GaAsset::select('status', DB::raw('SUM(qty) as total_qty'));
        if ($statusYear !== 'all') {
            $statusQuery->whereYear('created_at', $statusYear);
        }
        if ($statusMonth !== 'all') {
            $statusQuery->whereMonth('created_at', $statusMonth);
        }
        $statusesRaw = $statusQuery->groupBy('status')->get();

        $statusChart = [
            'labels' => $statusesRaw->pluck('status')->map(fn ($s) => ucfirst($s))->toArray(),
            'data' => $statusesRaw->pluck('total_qty')->map(fn ($val) => (int) $val)->toArray(),
            'colors' => $statusesRaw->map(function ($item) {
                return match (strtolower($item->status)) {
                    'available', 'ready' => '#22c55e',
                    'deployed', 'in use', 'assigned' => '#3b82f6',
                    'maintenance', 'in repair', 'service' => '#f97316',
                    'retired', 'disposal', 'disposed', 'broken' => '#ef4444',
                    default => '#8b5cf6'
                };
            })->toArray(),
        ];

        $categoryYear = (string) $request->get('category_year', 'all');
        $categoryMonth = (string) $request->get('category_month', 'all');

        $categoryQuery = GaAsset::with('category');
        if ($categoryYear !== 'all') {
            $categoryQuery->whereYear('created_at', $categoryYear);
        }
        if ($categoryMonth !== 'all') {
            $categoryQuery->whereMonth('created_at', $categoryMonth);
        }

        $categoriesRaw = $categoryQuery->get()
            ->groupBy(fn ($a) => $a->category->name ?? 'Uncategorized')
            ->map(fn ($group) => $group->sum('qty'))->sortDesc();

        $categoryChart = [
            'labels' => $categoriesRaw->keys()->toArray(),
            'data' => $categoriesRaw->values()->map(fn ($val) => (int) $val)->toArray(),
        ];

        $timeline = new AcquisitionTimeline($assets, $request->integer('purchase_year'), $acquisitionCost);
        $purchaseYears = $timeline->years;
        $selectedYear = $timeline->selectedYear;
        $purchaseChart = $timeline->chart;

        $maintenanceByType = GaMaintenanceLog::with('maintenanceType')->get()
            ->groupBy(fn ($log) => $log->maintenanceType?->name ?? 'Uncategorized')
            ->map(fn ($logs) => (float) $logs->sum('cost'))
            ->sortDesc()
            ->take(5);
        $maintCategoryChart = [
            'labels' => $maintenanceByType->keys()->values()->all(),
            'data' => $maintenanceByType->values()->all(),
        ];

        $recentAssignments = GaAssetAssignment::with(['asset.category', 'user'])
            ->latest('assigned_at')
            ->limit(5)
            ->get();

        $recentMaintenance = GaMaintenanceLog::with(['asset'])
            ->latest('created_at')
            ->limit(5)
            ->get();

        return view('pages.dashboard.ga-assets', compact(
            'totalAssets',
            'totalAssetValue',
            'activeAssignments',
            'assignedUnits',
            'availableUnits',
            'pendingMaintenance',
            'totalVehicles',
            'upcomingVehicleTaxes',
            'expiringWarranties',
            'monthlyMaintenanceSpend',
            'statusChart',
            'categoryChart',
            'purchaseChart',
            'maintCategoryChart',
            'recentAssignments',
            'recentMaintenance',
            'purchaseYears',
            'selectedYear',
        ));
    }
}
