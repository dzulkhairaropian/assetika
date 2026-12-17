@extends('layouts.app', ['title' => 'IT Dashboard'])

@section('content')
<div class="it-dashboard space-y-4 xl:space-y-5">
    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">IT Fleet Operations</h1>
            <p class="it-muted mt-1">Inventory, assignments, and service at a glance.</p>
        </div>
        @hasanyrole('super_admin|group_admin|it_admin')
            <nav class="flex items-center gap-2 max-sm:w-full max-sm:[&>a]:gap-1 max-sm:[&>a]:px-2 max-sm:[&>a]:text-xs" aria-label="Inventory actions">
                <a href="{{ route('assets.export') }}" title="Export Data" class="asset-action max-sm:w-11 bg-white text-sm dark:bg-gray-900">
                    <i data-lucide="download" aria-hidden="true"></i> <span class="max-sm:sr-only">Export Data</span>
                </a>
                <a href="{{ route('assets.bulk-checkout') }}" class="asset-action max-sm:flex-1 bg-white text-sm dark:bg-gray-900">
                    <i data-lucide="log-out" aria-hidden="true"></i> Bulk Checkout
                </a>
                <a href="{{ route('assets.create') }}" class="asset-primary max-sm:flex-1 bg-brand-500 text-sm text-on-brand hover:bg-brand-hover">
                    <i data-lucide="plus" aria-hidden="true"></i> Add IT Asset
                </a>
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

    <section aria-label="IT asset summary" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4 xl:gap-5">
        @foreach($metrics as [$label, $icon, $count, $url, $detail, $urgent])
            <a href="{{ $url }}" class="it-panel group flex flex-col gap-1.5 p-3 hover:border-brand-300 sm:px-5 sm:py-4 dark:hover:border-brand-500">
                <div class="flex items-center justify-between gap-1">
                    <h2 class="it-muted font-medium max-sm:text-xs group-hover:text-brand-600 dark:group-hover:text-brand-300">{{ $label }}</h2>
                    <span class="it-icon max-sm:hidden"><i data-lucide="{{ $icon }}" aria-hidden="true"></i></span>
                </div>
                <div class="text-2xl font-semibold tabular-nums sm:text-3xl">{{ number_format($count) }}</div>
                <p @class(['text-xs wrap-anywhere sm:text-sm', $urgent ? 'font-medium text-error-700 dark:text-error-300' : 'text-gray-600 dark:text-gray-400'])>{{ $detail }}</p>
            </a>
        @endforeach
    </section>

    @include('pages.dashboard.partials.attention')

    <div class="grid gap-4 lg:grid-cols-3 xl:gap-5">
        <x-dashboard.timeline title="Activity Hub" :views="[
            'checkouts' => ['Checkouts & Returns', ['checkouts' => 'Checkouts', 'checkins' => 'Returns'], $checkoutCheckinTimeframes],
            'maintenance' => ['Maintenance & Service', ['data' => 'Maintenance jobs'], $maintenanceTimeframes],
        ]" />

        <section class="it-panel flex flex-col overflow-hidden">
            <div class="flex flex-1 flex-col p-5">
                <h2 class="it-title">Deployment Ratio</h2>
                <p class="it-muted mt-1">{{ number_format($deployed) }} of {{ number_format($totalAssets) }} {{ Str::plural('asset', $totalAssets) }} deployed</p>
                <div class="my-auto pt-4">
                    <div class="relative mx-auto w-full max-w-56">
                        <svg viewBox="0 0 220 116" aria-hidden="true" class="w-full fill-none stroke-15">
                            <path d="M10 108a100 100 0 0 1 200 0" stroke-linecap="round" class="stroke-gray-100 dark:stroke-gray-800" />
                            @if($deployed > 0 && $totalAssets > 0)
                                <path d="M10 108a100 100 0 0 1 200 0" pathLength="100" stroke-linecap="round"
                                    stroke-dasharray="{{ min(100, 100 * $deployed / $totalAssets) }} 100" class="stroke-brand-500" />
                            @endif
                        </svg>
                        <div class="absolute inset-x-0 bottom-0 text-center">
                            <p class="text-3xl font-semibold tabular-nums">{{ $deploymentRate }}%</p>
                            <p class="it-muted">Allocated</p>
                        </div>
                    </div>
                    @hasanyrole('super_admin|group_admin|it_admin')
                        <a href="{{ route('placements.index', ['tab' => 'active']) }}" class="it-link mt-2 flex items-center justify-center gap-1.5">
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
                            <span class="text-xs text-gray-600 dark:text-gray-400">{{ $label }}@if($label === 'Broken')<span class="sr-only"> or retired</span>@endif</span>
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

        <section class="it-panel flex flex-col p-5">
            <h2 class="it-title">Inventory Summary</h2>
            <div class="mt-2 grid flex-1 grid-rows-3 divide-y divide-gray-100 dark:divide-gray-800">
                @foreach([
                    ['Components', 'cpu', $totalComponentUnits, number_format($installedComponents).' installed · '.number_format($readyComponents).' in stock', route('components.index')],
                    ['Consumables Stock', 'package', $totalConsumables, number_format($lowStockConsumablesCount).' low stock '.Str::plural('item', $lowStockConsumablesCount), route('consumables.index')],
                    ['Ready for Sale', 'shopping-bag', $readyForSale, 'Approved for sale', route('assets.index', ['status_id' => $readyForSaleStatusId])],
                ] as [$label, $icon, $count, $detail, $link])
                    <a href="{{ $link }}" class="group flex items-center gap-3 py-4">
                        <span class="it-icon"><i data-lucide="{{ $icon }}" aria-hidden="true"></i></span>
                        <span class="flex-1">
                            <span class="block font-medium group-hover:text-brand-600 dark:group-hover:text-brand-300">{{ $label }}</span>
                            <span class="mt-1 block text-xs text-gray-600 dark:text-gray-400">{{ $detail }}</span>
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
