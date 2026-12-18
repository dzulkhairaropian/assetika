@extends('layouts.app', ['title' => 'Financial Dashboard'])

@section('content')
@php
    $inventory = route('assets.index');
    $depreciation = auth()->user()->hasAnyRole(['super_admin', 'group_admin', 'it_admin', 'ga_admin'])
        ? route('depreciations.index') : null;
    $retained = $totalPurchaseCost > 0 ? round(100 * $totalBookValue / $totalPurchaseCost, 1) : 0;
    $depreciated = $totalPurchaseCost > 0 ? round(100 - $retained, 1) : 0;
    $rupiah = fn ($amount) => 'Rp '.number_format($amount, 0, ',', '.');
    $metrics = [];
    foreach ([
        ['Acquisition Cost', 'wallet', $totalPurchaseCost, $inventory],
        ['Current Book Value', 'book-open', $totalBookValue, $depreciation],
        ['Total Depreciated', 'trending-down', $totalDepreciated, $depreciation],
        ['Avg Asset Cost', 'calculator', $avgAssetCost, $inventory],
    ] as [$label, $icon, $amount, $url]) {
        $short = $amount >= 1000 ? 'Rp '.Illuminate\Support\Number::abbreviate($amount, maxPrecision: 2) : $rupiah($amount);
        $metrics[] = [$label, $icon, $short, $url, $amount >= 1000 ? $rupiah($amount) : 'Indonesian rupiah', false];
    }
@endphp
<div class="ui-dashboard space-y-4 xl:space-y-5">
    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="ui-page-title">Financial & Capital Valuation</h1>
            <p class="ui-muted mt-1">IT asset costs, book value, and accumulated depreciation.</p>
        </div>
        @if($depreciation)
            <nav class="flex gap-2 max-sm:w-full" aria-label="Valuation actions">
                @hasanyrole('super_admin|group_admin|it_admin')
                    <x-ui.button :href="route('assets.export')" variant="outline" class="max-sm:flex-1 max-sm:px-2">
                        <i data-lucide="download" aria-hidden="true"></i> <span>Export<span class="max-sm:sr-only"> Valuation</span></span>
                    </x-ui.button>
                @endhasanyrole
                <x-ui.button :href="$depreciation" class="max-sm:flex-1 max-sm:px-2">
                    <i data-lucide="settings" aria-hidden="true"></i> <span>Depreciation<span class="max-sm:sr-only"> Config</span></span>
                </x-ui.button>
            </nav>
        @endif
    </header>

    <x-dashboard.metrics label="Financial summary" :items="$metrics" />

    <div class="grid gap-4 lg:grid-cols-3 xl:gap-5">
        <x-dashboard.spend :data="$spendTimelineChartData" :years="$purchaseYears" :year="$selectedYear"
            empty="No acquisition spend for {{ $selectedYear }}." />

        <section class="ui-panel flex flex-col gap-4 p-5">
            <h2 class="ui-title">Book Value Retained</h2>
            <x-dashboard.gauge :rate="$totalPurchaseCost > 0 ? $retained : null" label="of acquisition cost" class="my-auto max-w-52" />
            <dl class="space-y-3 border-t border-gray-100 pt-4 dark:border-gray-800">
                <div class="flex justify-between gap-2">
                    <dt class="ui-muted">Depreciation rate</dt>
                    <dd class="font-semibold tabular-nums">{{ $totalPurchaseCost > 0 ? $depreciated.'%' : '—' }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="ui-muted">Fully depreciated</dt>
                    <dd><a class="dashboard-link" href="#fully-depreciated">{{ number_format($fullyDepreciatedCount) }} {{ Str::plural('asset', $fullyDepreciatedCount) }}</a></dd>
                </div>
            </dl>
        </section>
    </div>

    <div class="grid gap-4 lg:grid-cols-2 xl:gap-5">
        <x-dashboard.breakdown title="Cost by Category" :data="$categoryChartData" currency
            caption="Top five categories by acquisition cost" empty="No category spend data available." />
        <x-dashboard.breakdown title="Valuation by Department" :data="$departmentChartData" currency
            caption="Top five departments by acquisition cost" empty="No department spend data available." />
    </div>

    <div class="grid gap-4 lg:grid-cols-2 xl:gap-5">
        <x-dashboard.records title="Highest Value Assets" description="Top five by purchase cost"
            :columns="['Asset / Category', 'Purchase Cost', 'Book Value']" :has-rows="$recentHighValueAssets->isNotEmpty()"
            :href="$inventory" action="View All Assets" empty="No asset cost data available.">
            @foreach($recentHighValueAssets as $asset)
                <tr>
                    <td class="asset-identity">
                        <a href="{{ route('assets.show', $asset) }}" class="dashboard-link">{{ $asset->asset_code ?? $asset->asset_tag ?? $asset->name }}</a>
                        <small>{{ $asset->product?->brand?->name }} {{ $asset->product?->name }}</small>
                        <small>{{ $asset->product?->category?->name ?? 'Uncategorized' }}</small>
                    </td>
                    <td data-label="Purchase Cost" class="tabular-nums">{{ $rupiah($asset->purchase_cost) }}</td>
                    <td data-label="Book Value" class="tabular-nums">{{ $rupiah($asset->book_value ?? $asset->purchase_cost) }}</td>
                </tr>
            @endforeach
        </x-dashboard.records>

        <div id="fully-depreciated" class="grid min-w-0 scroll-mt-24">
            <x-dashboard.records title="Fully Depreciated Assets" description="Assets with zero remaining book value"
                :columns="['Asset / Purchase Date', 'Cost', 'Status']" :has-rows="$fullyDepreciatedAssets->isNotEmpty()"
                :href="$inventory" action="View All Assets" empty="No fully depreciated assets.">
                @foreach($fullyDepreciatedAssets as $asset)
                    <tr>
                        <td class="asset-identity">
                            <a href="{{ route('assets.show', $asset) }}" class="dashboard-link">{{ $asset->asset_code ?? $asset->asset_tag ?? $asset->name }}</a>
                            <small>{{ $asset->product?->brand?->name }} {{ $asset->product?->name }}</small>
                            <small>{{ $asset->purchase_date?->format('d M Y') ?? '—' }}</small>
                        </td>
                        <td data-label="Cost" class="tabular-nums">{{ $rupiah($asset->purchase_cost) }}</td>
                        <td data-label="Status"><x-ui.badge color="warning">Fully depreciated</x-ui.badge></td>
                    </tr>
                @endforeach
            </x-dashboard.records>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    @vite('resources/js/dashboard-charts.js')
@endpush
