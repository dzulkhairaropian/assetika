<div x-data="{ open: false }"
    class="rounded-2xl border border-gray-200 bg-white shadow-xs dark:border-gray-800 dark:bg-gray-900">
    <button type="button"
        @click="open = !open; if (open) { $nextTick(() => window.dispatchEvent(new Event('resize'))); }"
        class="flex w-full items-center justify-between gap-4 p-4 text-left"
        aria-controls="deeper-analytics-panel"
        :aria-expanded="open.toString()">
        <div class="flex items-center gap-2.5">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-500/10 text-brand-600 dark:text-brand-400">
                <i data-lucide="bar-chart-3" class="h-4 w-4"></i>
            </span>
            <div>
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Deeper Analytics</h2>
                <p class="text-[11px] text-gray-500 dark:text-gray-400">Component allocation, lifecycle age &amp; vendor volume</p>
            </div>
        </div>
        <span class="flex items-center gap-2 text-[11px] font-medium text-gray-400 dark:text-gray-500">
            <span x-text="open ? 'Hide' : 'Show'">Show</span>
            <i data-lucide="chevron-down" class="h-4 w-4 transition-transform duration-200" :class="{ 'rotate-180': open }"></i>
        </span>
    </button>

    <div id="deeper-analytics-panel" x-show="open" x-cloak class="border-t border-gray-100 p-4 dark:border-gray-800">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            {{-- Component Allocation --}}
            <div class="flex h-full flex-col justify-between rounded-xl border border-gray-200/80 bg-white shadow-xs transition-colors duration-200 hover:border-brand-500/30 dark:border-gray-800/80 dark:bg-gray-900">
                <div class="flex items-center justify-between gap-5 border-b border-gray-100 p-4 pb-2 dark:border-gray-800/60">
                    <div>
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Components Allocation</h3>
                        <p class="text-xs text-gray-400">Stock &amp; installation status ratio</p>
                    </div>
                    <a href="{{ route('components.index') }}" class="text-xs font-medium text-brand-600 hover:underline dark:text-brand-400">View All</a>
                </div>
                <div class="flex flex-1 flex-col justify-between gap-4 p-4">
                    <div class="flex justify-center">
                        @if (($totalComponentUnits ?? 0) > 0)
                            <div id="componentPieChart" role="img" aria-label="Component allocation distribution" class="flex h-44 w-full items-center justify-center"></div>
                        @else
                            <div class="flex h-44 items-center justify-center text-xs text-gray-400">No component unit data available</div>
                        @endif
                    </div>
                    @if (isset($componentChartData['labels']) && count($componentChartData['labels']) > 0)
                        <div class="flex max-h-24 flex-wrap items-center justify-center gap-x-4 gap-y-2 overflow-y-auto border-t border-gray-100 pt-3 text-xs dark:border-gray-800">
                            @foreach ($componentChartData['labels'] as $index => $label)
                                @php
                                    $count = $componentChartData['data'][$index] ?? 0;
                                    $color = $componentChartData['colors'][$index] ?? \App\Helpers\AppSetting::get('brand_color');
                                @endphp
                                <div class="flex shrink-0 items-center gap-1.5">
                                    <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background-color: {{ $color }}"></span>
                                    <span class="font-medium text-gray-700 dark:text-gray-300">{{ $label }}</span>
                                    <span class="font-bold tabular-nums text-gray-900 dark:text-white">({{ number_format($count) }})</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            {{-- Hardware Lifecycle & Age --}}
            <div class="rounded-xl border border-gray-200/80 bg-white p-4 shadow-xs transition-colors duration-200 hover:border-brand-500/30 dark:border-gray-800/80 dark:bg-gray-900">
                <div class="mb-4">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Hardware Lifecycle &amp; Age</h3>
                    <p class="text-xs text-gray-400">Inventory unit count by age bracket</p>
                </div>
                @if (count($assetAgeDistribution['data']) > 0)
                    <div id="assetAgeChart" role="img" aria-label="Hardware lifecycle and age distribution" class="h-56"></div>
                @else
                    <div class="flex h-56 items-center justify-center text-xs text-gray-400">No lifecycle data available</div>
                @endif
            </div>

            {{-- Top Hardware Vendors --}}
            <div class="rounded-xl border border-gray-200/80 bg-white p-4 shadow-xs transition-colors duration-200 hover:border-brand-500/30 dark:border-gray-800/80 dark:bg-gray-900">
                <div class="mb-4">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Top Hardware Vendors</h3>
                    <p class="text-xs text-gray-400">Inventory volume by brand / vendor</p>
                </div>
                @if (count($vendorChartData['data']) > 0)
                    <div id="vendorAssetChart" role="img" aria-label="Top hardware vendors by volume" class="h-56"></div>
                @else
                    <div class="flex h-56 items-center justify-center text-xs text-gray-400">No vendor volume data available</div>
                @endif
            </div>
        </div>
    </div>
</div>
