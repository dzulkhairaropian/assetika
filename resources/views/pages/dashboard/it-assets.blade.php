@extends('layouts.app', ['title' => 'IT Dashboard'])

@section('content')
<div class="ui-dashboard space-y-4 xl:space-y-5">
    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="ui-page-title">IT Fleet Operations</h1>
            <p class="ui-muted mt-1">Inventory, assignments, and service at a glance.</p>
        </div>
        @hasanyrole('super_admin|group_admin|it_admin')
            <nav class="flex items-center gap-2 max-sm:w-full max-sm:[&>a]:gap-1 max-sm:[&>a]:px-2 max-sm:[&>a]:text-theme-xs" aria-label="Inventory actions">
                <x-ui.button :href="route('assets.export')" variant="outline" title="Export Data" class="max-sm:w-11">
                    <i data-lucide="download" aria-hidden="true"></i> <span class="max-sm:sr-only">Export Data</span>
                </x-ui.button>
                <x-ui.button :href="route('assets.bulk-checkout')" variant="outline" class="max-sm:flex-1">
                    <i data-lucide="log-out" aria-hidden="true"></i> Bulk Checkout
                </x-ui.button>
                <x-ui.button :href="route('assets.create')" class="max-sm:flex-1">
                    <i data-lucide="plus" aria-hidden="true"></i> Add IT Asset
                </x-ui.button>
            </nav>
        @endhasanyrole
    </header>

    @php
        $aging = $assetsOlderThan4Years->count();
        $metrics = [
            ['IT Assets', 'monitor', $totalAssets, route('assets.index'),
                $totalBookValue > 0 ? 'Book value Rp '.number_format($totalBookValue, 0, ',', '.') : 'Total inventory', false],
            ['Ready to Deploy', 'circle-check', $readyToDeploy, route('assets.index', ['tab' => 'ready']),
                'Available for checkout', false],
            ['Active Loans', 'calendar-clock', $activeLoansCount, route('asset-transactions.index', ['tab' => $overdueLoansCount ? 'overdue' : 'active']),
                $overdueLoansCount ? number_format($overdueLoansCount).' overdue '.Str::plural('loan', $overdueLoansCount) : 'No overdue loans', $overdueLoansCount > 0],
            ['Aging 4+ Years', 'history', $aging, route('assets.replacements'), 'Replacement Planner', false],
        ];
    @endphp

    <x-dashboard.metrics label="IT asset summary" :items="$metrics" />

    @include('pages.dashboard.partials.attention')

    <div class="grid gap-4 lg:grid-cols-3 xl:gap-5">
        <x-dashboard.timeline title="Activity Hub" :views="[
            'checkouts' => ['Checkouts & Returns', ['checkouts' => 'Checkouts', 'checkins' => 'Returns'], $checkoutCheckinTimeframes],
            'maintenance' => ['Maintenance & Service', ['data' => 'Maintenance jobs'], $maintenanceTimeframes],
        ]" />

        <section class="ui-panel flex flex-col overflow-hidden">
            <div class="flex flex-1 flex-col p-5">
                <h2 class="ui-title">Deployment Ratio</h2>
                <p class="ui-muted mt-1">{{ number_format($deployed) }} of {{ number_format($totalAssets) }} {{ Str::plural('asset', $totalAssets) }} deployed</p>
                <div class="my-auto pt-4">
                    <x-dashboard.gauge :rate="$deploymentRate" label="Allocated" class="max-w-56" />
                    @hasanyrole('super_admin|group_admin|it_admin')
                        <a href="{{ route('placements.index', ['tab' => 'active']) }}" class="dashboard-link mt-2 flex items-center justify-center gap-1.5">
                            <i data-lucide="map-pin" aria-hidden="true"></i> {{ number_format($placedCount) }} at customer sites
                            <i data-lucide="chevron-right" aria-hidden="true"></i>
                        </a>
                    @endhasanyrole
                </div>
            </div>
            @php
                $states = [
                    ['Deployed', $deployed, ['status_id' => $deployedStatusId], 'bg-brand-500'],
                    ['Ready', $readyToDeploy, ['tab' => 'ready'], 'bg-success-500'],
                    ['Service', $service, ['status_id' => $serviceStatusId], 'bg-warning-500'],
                    ['Broken', $brokenDisposal, ['status_id' => $brokenStatusId], 'bg-error-500'],
                ];
            @endphp
            <div class="bg-gray-50 px-4 py-3 dark:bg-white/[0.03]">
                <div class="flex h-1.5 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700" aria-hidden="true">
                    @foreach($states as [$label, $count, $params, $tone])
                        <span class="{{ $tone }}" style="width: {{ $totalAssets ? $count / $totalAssets * 100 : 0 }}%"></span>
                    @endforeach
                </div>
                <div class="mt-2 grid grid-cols-4">
                    @foreach($states as [$label, $count, $params, $tone])
                        <a href="{{ route('assets.index', $params) }}" class="group flex flex-col items-center justify-center rounded-lg py-1 hover:bg-white dark:hover:bg-gray-800"
                           title="{{ $label === 'Broken' ? 'Broken or retired' : $label }} · {{ $totalAssets ? round($count / $totalAssets * 100) : 0 }}%">
                            <span class="text-theme-xs text-gray-600 dark:text-gray-400">{{ $label }}@if($label === 'Broken')<span class="sr-only"> or retired</span>@endif</span>
                            <span class="font-semibold tabular-nums group-hover:text-brand-600 dark:group-hover:text-brand-300">{{ number_format($count) }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    </div>

    @include('pages.dashboard.partials.distribution')

    <div class="grid gap-4 lg:grid-cols-3 xl:gap-5">
        <x-dashboard.timeline title="Inflow & Usage" type="bar" :views="[
            'purchases' => ['Asset Acquisitions', ['data' => 'Assets acquired'], $purchaseTimeframes],
            'consumables' => ['Consumable Distribution', ['data' => 'Units distributed'], $consumableTimeframes],
        ]" />

        <section class="ui-panel flex flex-col p-5">
            <h2 class="ui-title">Inventory Summary</h2>
            <div class="mt-2 grid flex-1 grid-rows-3 divide-y divide-gray-100 dark:divide-gray-800">
                @foreach([
                    ['Components', 'cpu', $totalComponentUnits, number_format($installedComponents).' installed · '.number_format($readyComponents).' in stock', route('components.index')],
                    ['Consumables Stock', 'package', $totalConsumables, number_format($lowStockConsumablesCount).' low stock '.Str::plural('item', $lowStockConsumablesCount), route('consumables.index')],
                    ['Ready for Sale', 'shopping-bag', $readyForSale, 'Approved for sale', route('assets.index', ['status_id' => $readyForSaleStatusId])],
                ] as [$label, $icon, $count, $detail, $link])
                    <a href="{{ $link }}" class="group flex items-center gap-3 py-4">
                        <span class="dashboard-icon"><i data-lucide="{{ $icon }}" aria-hidden="true"></i></span>
                        <span class="flex-1">
                            <span class="block font-medium group-hover:text-brand-600 dark:group-hover:text-brand-300">{{ $label }}</span>
                            <span class="mt-1 block text-theme-xs text-gray-600 dark:text-gray-400">{{ $detail }}</span>
                        </span>
                        <strong class="text-lg font-semibold tabular-nums">{{ number_format($count) }}</strong>
                        <i data-lucide="chevron-right" aria-hidden="true" class="text-gray-400"></i>
                    </a>
                @endforeach
            </div>
        </section>
    </div>

    @include('pages.dashboard.partials.records')
    @include('pages.dashboard.partials.deeper-analytics')
</div>
@endsection

@push('scripts')
    @vite('resources/js/dashboard-charts.js')
@endpush
