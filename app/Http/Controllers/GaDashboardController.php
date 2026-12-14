<?php

namespace App\Http\Controllers;

use App\Models\GaAsset;
use App\Models\GaAssetAssignment;
use App\Models\GaAssetVehicle;
use App\Models\GaMaintenanceLog;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class GaDashboardController extends Controller
{
    public function index(Request $request)
    {
        // 1. Core Metrics
        $totalAssets = (int) GaAsset::sum('qty');
        $totalAssetValue = (float) GaAsset::all()->sum(fn ($asset) => $asset->total_asset_value * $asset->qty);
        $activeAssignments = GaAssetAssignment::whereNull('returned_at')->count();
        $pendingMaintenance = GaMaintenanceLog::whereNull('completed_date')->count();
        $totalVehicles = GaAssetVehicle::count();
        $upcomingVehicleTaxes = GaAssetVehicle::whereNotNull('tax_due_date')
            ->whereDate('tax_due_date', '<=', now()->addDays(30))
            ->count();
        $expiringWarranties = GaAsset::whereBetween('warranty_expiry_date', [today(), today()->addDays(30)])->count();
        $monthlyMaintenanceSpend = (float) GaMaintenanceLog::whereYear('completed_date', now()->year)
            ->whereMonth('completed_date', now()->month)
            ->sum('cost');

        // Available years for GA asset purchase filtering
        $purchaseYears = GaAsset::whereNotNull('purchase_date')
            ->pluck('purchase_date')
            ->map(fn ($date) => Carbon::parse($date)->year)
            ->unique()
            ->sortDesc()
            ->values();

        if ($purchaseYears->isEmpty()) {
            $purchaseYears = collect([now()->year, now()->year - 1, now()->year - 2]);
        }

        $monthList = [
            'all' => 'All Months',
            '1' => 'Jan', '2' => 'Feb', '3' => 'Mar', '4' => 'Apr',
            '5' => 'May', '6' => 'Jun', '7' => 'Jul', '8' => 'Aug',
            '9' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Dec',
        ];

        // 2. Status Chart Data (Donut)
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
                    'maintenance', 'service' => '#f97316',
                    'retired', 'disposal', 'broken' => '#ef4444',
                    default => '#8b5cf6'
                };
            })->toArray(),
        ];

        // 3. Category Chart Data (Donut)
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
            ->map(fn ($group) => $group->sum('qty'));

        $categoryChart = [
            'labels' => $categoriesRaw->keys()->toArray(),
            'data' => $categoriesRaw->values()->map(fn ($val) => (int) $val)->toArray(),
        ];

        // 5. Spend Trend / Purchase Timeline (Line Chart)
        $selectedYear = (string) $request->get('purchase_year', $purchaseYears->first() ?? now()->year);

        $monthlySpend = GaAsset::whereNotNull('purchase_date')
            ->whereYear('purchase_date', $selectedYear)
            ->get()
            ->groupBy(fn ($a) => (int) $a->purchase_date->format('m'))
            ->map(fn ($group) => $group->sum(fn ($a) => $a->total_asset_value * $a->qty));

        $purchaseLabels = [];
        $purchaseData = [];
        for ($m = 1; $m <= 12; $m++) {
            $purchaseLabels[] = Carbon::create()->month($m)->format('M');
            $purchaseData[] = (float) ($monthlySpend[$m] ?? 0);
        }

        $purchaseChart = [
            'labels' => $purchaseLabels,
            'data' => $purchaseData,
        ];

        // 6. Maintenance Cost by Category
        $maintenanceByType = GaMaintenanceLog::with('maintenanceType')->get()
            ->groupBy(fn ($log) => $log->maintenanceType?->name ?? 'Uncategorized')
            ->map(fn ($logs) => (float) $logs->sum('cost'))
            ->sortDesc()
            ->take(5);
        $maintCategoryChart = [
            'labels' => $maintenanceByType->keys()->values()->all(),
            'data' => $maintenanceByType->values()->all(),
        ];

        // 7. Recent Assignments Table Data
        $recentAssignments = GaAssetAssignment::with(['asset.category', 'user'])
            ->latest('assigned_at')
            ->limit(5)
            ->get();

        // 8. Recent Maintenance Table Data
        $recentMaintenance = GaMaintenanceLog::with(['asset'])
            ->latest('created_at')
            ->limit(5)
            ->get();

        $userName = auth()->check() ? auth()->user()->name : 'User';
        $greetings = [
            'Here is the latest overview of your General Affairs assets and facilities.',
            'Track GA inventory, assignments, vehicles, and scheduled maintenance.',
            'Here is what is happening across your GA facilities today.',
        ];
        $randomGreeting = $greetings[array_rand($greetings)];

        return view('pages.dashboard.ga-assets', compact(
            'userName',
            'randomGreeting',
            'totalAssets',
            'totalAssetValue',
            'activeAssignments',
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
            'monthList',
            'statusYear',
            'statusMonth',
            'categoryYear',
            'categoryMonth'
        ));
    }
}
