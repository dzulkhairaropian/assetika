<details class="ui-panel group" x-data="{ category: 'all' }">
    <summary class="flex list-none items-center gap-3 rounded-2xl p-5">
        <span class="dashboard-icon"><i data-lucide="chart-column" aria-hidden="true"></i></span>
        <span class="flex-1">
            <span class="ui-title block">Deeper Analytics</span>
            <span class="ui-muted mt-1 block">Component allocation, hardware age, and vendor volume</span>
        </span>
        <i data-lucide="chevron-down" class="group-open:rotate-180" aria-hidden="true"></i>
    </summary>
    <div class="grid gap-4 border-t border-gray-100 p-4 lg:grid-cols-3 dark:border-gray-800">
        <x-dashboard.breakdown title="Components Allocation" :series="['all' => $componentChartData]"
            :caption="number_format($totalComponentUnits).' component units'" :url="route('components.index')" />
        <x-dashboard.breakdown title="Hardware Lifecycle & Age" :series="['all' => $assetAgeDistribution]" caption="Assets by age group" />
        <x-dashboard.breakdown title="Top Hardware Vendors" :series="['all' => $vendorChartData]" caption="Inventory volume by brand" />
    </div>
</details>
