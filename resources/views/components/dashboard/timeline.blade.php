@props(['title', 'views', 'type' => 'line', 'currency' => false, 'empty' => 'No activity in this period.'])

<section class="ui-panel flex flex-col gap-4 p-4 sm:p-5 lg:col-span-2" data-timeline="{{ $type }}" @if($currency) data-currency="IDR" @endif>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="ui-title">{{ $title }}</h2>
        @isset($controls)
            {{ $controls }}
        @else
            <div class="asset-tabs" role="group" aria-label="{{ $title }} timeframe">
                @foreach(['12months' => ['12 months', '12m'], '30days' => ['30 days', '30d'], '7days' => ['7 days', '7d'], '24hours' => ['24 hours', '24h']] as $key => [$label, $short])
                    <button type="button" data-period="{{ $key }}" aria-pressed="{{ $key === '30days' ? 'true' : 'false' }}" aria-label="{{ $label }}">
                        <span class="hidden sm:inline">{{ $label }}</span>
                        <span class="sm:hidden">{{ $short }}</span>
                    </button>
                @endforeach
            </div>
        @endisset
    </div>
    @if(count($views) > 1)
        <div role="group" aria-label="{{ $title }} activity" class="flex gap-4 border-b border-gray-100 dark:border-gray-800">
            @foreach($views as $key => [$label])
                <button type="button" data-view="{{ $key }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                    class="min-h-10 border-b-2 border-transparent pb-2 text-left font-medium text-gray-600 hover:text-gray-900 aria-pressed:border-brand-500 aria-pressed:text-brand-600 dark:text-gray-400 dark:hover:text-white dark:aria-pressed:text-brand-400">
                    {{ $label }}
                </button>
            @endforeach
        </div>
    @endif
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1" aria-live="polite" data-totals></div>
        <button type="button" class="dashboard-link ml-auto inline-flex items-center gap-1.5 text-theme-xs" aria-label="Show data for {{ $title }}" aria-pressed="false" data-toggle-table>
            <i data-lucide="table-2" aria-hidden="true"></i> <span>View data</span>
        </button>
    </div>
    <div class="relative min-h-44 min-w-0 flex-1" data-plot>
        <canvas aria-hidden="true"></canvas>
        <p class="ui-muted absolute inset-0 m-auto h-fit text-center" hidden>{{ $empty }}</p>
    </div>
    <div class="h-44 overflow-auto" data-values hidden>
        <table class="ui-table w-full text-right text-sm tabular-nums [&_:first-child]:text-left [&_th]:font-medium [&_:is(td,th)]:p-2">
            <caption class="sr-only">{{ $title }} data</caption>
            <thead class="sticky top-0 bg-gray-50 dark:bg-gray-800"></thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800"></tbody>
        </table>
    </div>
    <script type="application/json">{!! \Illuminate\Support\Js::encode($views) !!}</script>
</section>
