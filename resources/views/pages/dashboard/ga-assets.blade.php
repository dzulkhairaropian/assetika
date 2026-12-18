@extends('layouts.app', ['title' => 'General Affair Dashboard'])

@section('content')
@php
    $canManage = auth()->user()->hasAnyRole(['super_admin', 'ga_admin']);
    $inventory = $canManage ? route('ga-assets.index') : null;
    $assignmentRate = $totalAssets ? round($assignedUnits * 100 / $totalAssets, 1) : 0;
    $metrics = [
        ['GA Assets', 'building-2', $totalAssets, $inventory,
            'Capital value Rp '.number_format($totalAssetValue, 0, ',', '.'), false],
        ['Available', 'circle-check', $availableUnits, $canManage ? route('ga-assets.index', ['status' => 'Available']) : null,
            'Ready for assignment', false],
        ['Active Assignments', 'user-check', $activeAssignments, '#assignments',
            number_format($assignedUnits).' '.Str::plural('unit', $assignedUnits).' assigned · '.$assignmentRate.'%', false],
        ['Vehicles', 'truck', $totalVehicles, $inventory,
            'Registered fleet', false],
    ];
@endphp
<div class="ui-dashboard space-y-4 xl:space-y-5">
    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="ui-page-title">Facilities & Physical Assets</h1>
            <p class="ui-muted mt-1">GA inventory, vehicle deadlines, and maintenance costs.</p>
        </div>
        @if($canManage)
            <nav class="flex items-center gap-2 max-sm:w-full" aria-label="GA inventory actions">
                <x-ui.button :href="$inventory" variant="outline" class="max-sm:flex-1 max-sm:px-2">
                    <i data-lucide="briefcase" aria-hidden="true"></i> Inventory<span class="sr-only"> List</span>
                </x-ui.button>
                <x-ui.button :href="route('ga-assets.create')" class="max-sm:flex-1 max-sm:px-2">
                    <i data-lucide="plus" aria-hidden="true"></i> Add GA Asset
                </x-ui.button>
            </nav>
        @endif
    </header>

    <x-dashboard.metrics label="GA asset summary" :items="$metrics" />

    <section class="ui-panel grid divide-y divide-gray-100 px-5 sm:grid-cols-3 sm:divide-x sm:divide-y-0 sm:px-0 dark:divide-gray-800" aria-label="Deadlines and maintenance">
        @foreach([
            ['Vehicle tax due', 'Overdue or due within 30 days', $upcomingVehicleTaxes, 'calendar-clock'],
            ['Warranties expiring', 'Within 30 days', $expiringWarranties, 'shield-alert'],
            ['Pending maintenance', 'Scheduled jobs still open', $pendingMaintenance, 'wrench'],
        ] as [$label, $detail, $count, $icon])
            <div class="flex items-center gap-3 py-4 sm:px-5">
                <span @class(['dashboard-icon sm:max-lg:hidden', 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300' => $count])>
                    <i data-lucide="{{ $icon }}" aria-hidden="true"></i>
                </span>
                <div class="flex-1">
                    <h2 class="font-medium">{{ $label }}</h2>
                    <p class="ui-meta mt-0.5">{{ $detail }}</p>
                </div>
                <strong class="text-lg font-semibold tabular-nums">{{ number_format($count) }}</strong>
            </div>
        @endforeach
    </section>

    <div class="grid gap-4 lg:grid-cols-3 xl:gap-5">
        <x-dashboard.spend :data="$purchaseChart" :years="$purchaseYears" :year="$selectedYear"
            empty="No acquisition spend for this year." />
        <x-dashboard.breakdown title="Status Breakdown" :data="$statusChart" :url="$inventory" ring empty="No status data yet." />
    </div>

    <div class="grid gap-4 lg:grid-cols-2 xl:gap-5">
        <x-dashboard.breakdown title="Assets by Category" :data="$categoryChart" caption="Inventory units by category" empty="No category data yet." />
        <x-dashboard.breakdown title="Maintenance Cost by Category" :data="$maintCategoryChart" currency
            caption="Top five maintenance types by total cost" empty="No maintenance costs recorded yet.">
            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-lg bg-gray-50 px-3 py-2 dark:bg-white/5">
                <span class="ui-muted">Completed in {{ now()->format('M Y') }}</span>
                <strong class="font-semibold tabular-nums">Rp {{ number_format($monthlyMaintenanceSpend, 0, ',', '.') }}</strong>
            </div>
        </x-dashboard.breakdown>
    </div>

    <div id="assignments" class="grid scroll-mt-24 gap-4 lg:grid-cols-2 xl:gap-5">
        <x-dashboard.records title="Recent Assignments" description="Latest GA equipment checkouts"
            :columns="['Asset', 'Assigned To', 'Date', 'Status']" :has-rows="$recentAssignments->isNotEmpty()"
            :href="$inventory" action="View GA Inventory" empty="No recent assignments found.">
            @foreach($recentAssignments as $assignment)
                <tr>
                    <td class="asset-identity">
                        @if($canManage && $assignment->asset)
                            <a href="{{ route('ga-assets.show', $assignment->asset) }}" class="dashboard-link">{{ $assignment->asset->asset_code }}</a>
                        @else
                            <span class="font-mono text-theme-xs">{{ $assignment->asset?->asset_code ?? '—' }}</span>
                        @endif
                        <small>{{ $assignment->asset?->name ?? 'Unknown asset' }}</small>
                    </td>
                    <td data-label="Assigned To">{{ $assignment->user?->name ?? '—' }}</td>
                    <td data-label="Date">{{ $assignment->assigned_at?->format('d M Y') ?? '—' }}</td>
                    <td data-label="Status">
                        <x-ui.badge :color="$assignment->returned_at ? 'success' : 'primary'">
                            {{ $assignment->returned_at ? 'Returned' : 'Active' }}
                        </x-ui.badge>
                    </td>
                </tr>
            @endforeach
        </x-dashboard.records>

        <x-dashboard.records title="Recent Maintenance Logs" description="Latest repairs and servicing"
            :columns="['Asset', 'Scheduled', 'Cost', 'Status']" :has-rows="$recentMaintenance->isNotEmpty()"
            :href="$inventory" action="View GA Inventory" empty="No maintenance logs found.">
            @foreach($recentMaintenance as $log)
                <tr>
                    <td class="asset-identity">
                        @if($canManage && $log->asset)
                            <a href="{{ route('ga-assets.show', $log->asset) }}" class="dashboard-link">{{ $log->asset->asset_code }}</a>
                        @else
                            <span class="font-mono text-theme-xs">{{ $log->asset?->asset_code ?? '—' }}</span>
                        @endif
                        <small>{{ $log->asset?->name ?? 'Unknown asset' }}</small>
                    </td>
                    <td data-label="Scheduled">{{ $log->scheduled_date?->format('d M Y') ?? '—' }}</td>
                    <td data-label="Cost" class="tabular-nums">Rp {{ number_format($log->cost, 0, ',', '.') }}</td>
                    <td data-label="Status">
                        <x-ui.badge :color="$log->completed_date ? 'success' : 'warning'">
                            {{ $log->completed_date ? 'Completed' : 'Scheduled' }}
                        </x-ui.badge>
                    </td>
                </tr>
            @endforeach
        </x-dashboard.records>
    </div>
</div>
@endsection

@push('scripts')
    @vite('resources/js/dashboard-charts.js')
@endpush
