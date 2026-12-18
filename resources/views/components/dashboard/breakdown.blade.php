@props(['title', 'series' => null, 'data' => null, 'unit' => 'Assets', 'empty' => 'No data for this selection.', 'currency' => false, 'url' => null, 'ring' => false, 'caption' => null])

<section {{ $attributes->class(['ui-panel p-5']) }}
    x-data="{
        series: @js($series ?? ['all' => $data]),
        @if($data !== null) category: 'all', @endif
        get rows() {
            const selected = this.series[this.category];
            return selected.labels.map((label, index) => ({
                label, value: Number(selected.data[index]), color: selected.colors?.[index]
            }));
        },
        get total() { return this.rows.reduce((sum, row) => sum + row.value, 0) },
        get max() { return Math.max(1, ...this.rows.map(row => row.value)) },
        get gradient() {
            if (!this.total) return 'none';
            let end = 0;
            const stops = this.rows.map(row => {
                const start = end;
                end += row.value * 100 / this.total;
                return row.color + ' ' + start + '% ' + end + '%';
            });
            return 'conic-gradient(' + stops.join(', ') + ')';
        }
    }">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h3 class="ui-title">{{ $title }}</h3>
        @if($url)
            <a href="{{ $url }}" class="dashboard-link inline-flex items-center text-theme-xs" aria-label="View all {{ $title }}">View All</a>
        @endif
    </div>
    @if($caption)
        <p class="ui-muted mt-1">{{ $caption }}</p>
    @endif
    @if(!$caption && !$ring && !$currency)
        <p class="ui-muted mt-1 text-theme-xs" x-show="total > 0" x-cloak aria-live="polite">
            <span x-text="total.toLocaleString('en-US')"></span> <span x-text="total === 1 ? 'asset' : 'assets'"></span> shown
        </p>
    @endif
    {{ $slot }}
    <div class="mt-4 max-h-80 overflow-y-auto" x-show="total > 0" x-cloak>
        @if($ring)
            <div class="relative mx-auto mb-4 grid size-36 place-items-center">
                <div class="absolute inset-0 rounded-full [mask-image:radial-gradient(circle_closest-side,transparent_71%,black_72%)]" :style="{backgroundImage: gradient}" aria-hidden="true"></div>
                <div class="text-center" aria-live="polite">
                    <span class="block text-xl font-semibold tabular-nums" x-text="total.toLocaleString('en-US')"></span>
                    <span class="ui-meta">{{ $unit }}</span>
                </div>
            </div>
        @endif
        <ul @class(['space-y-4' => !$ring, 'grid grid-cols-2 gap-x-4 gap-y-2 text-theme-xs' => $ring])>
            <template x-for="(row, i) in rows" :key="i">
                <li class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        @if($ring)
                            <span class="size-2 shrink-0 rounded-full" :style="{ backgroundColor: row.color }" aria-hidden="true"></span>
                        @endif
                        <span class="flex-1 wrap-anywhere text-gray-600 dark:text-gray-400" x-text="row.label"></span>
                        <span class="font-medium tabular-nums">
                            @if($currency)
                                Rp <span x-text="row.value.toLocaleString('id-ID', { maximumFractionDigits: 0 })"></span>
                            @else
                                <span x-text="row.value.toLocaleString('en-US')"></span>
                            @endif
                        </span>
                    </div>
                    @unless($ring)
                        <div class="mt-2 h-1.5 rounded-full bg-gray-100 dark:bg-gray-800" aria-hidden="true">
                            <div class="h-full rounded-full bg-brand-500" :style="{width: (row.value / max * 100) + '%'}"></div>
                        </div>
                    @endunless
                </li>
            </template>
        </ul>
    </div>
    <p x-show="total === 0" x-cloak class="ui-muted py-12 text-center">{{ $empty }}</p>
</section>
