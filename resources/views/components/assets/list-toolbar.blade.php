@props([
    'tabs' => [], 'current' => null, 'placeholder', 'parameter' => 'tab', 'sorts' => [],
    'filterKeys' => [], 'selectable' => false, 'tabAliases' => [], 'mobileGrid' => false,
])
@php
    $params = request()->except(['page', 'tab', $parameter, ...$tabAliases, ...array_diff(['status', 'priority'], $filterKeys)]);
    $base = array_filter([$parameter => $current, 'per_page' => request('per_page')], 'filled');
    $active = collect(request()->only($filterKeys))->filter(fn ($value, $key) =>
        is_array($value) ? collect($value)->contains(fn ($item) => filled($item))
            : filled($value) && !($key === 'date_type' && $value === 'both')
    )->count();
@endphp
<div class="space-y-3 p-4">
    @if($tabs || isset($headerActions))
        <div @class(['min-w-0', 'flex flex-wrap items-center justify-between gap-3' => isset($headerActions)])>
            @if($tabs)
                <nav @class([
                        'asset-tabs w-fit sm:flex-wrap sm:gap-0.5 sm:[&>a]:gap-1 sm:[&>a]:px-2',
                        'max-sm:grid max-sm:w-full max-sm:grid-cols-2 max-sm:[&>a]:justify-between max-sm:[&>a]:px-1.5' => isset($headerActions) || $mobileGrid,
                    ]) aria-label="Filter records"
                     x-data x-init="$nextTick(() => { const item = $el.querySelector('[aria-current]'); if (item) $el.scrollLeft = item.offsetLeft - 12 })">
                    @foreach($tabs as $item)
                        <a href="{{ url()->query(request()->url(), filled($item['key']) ? $params + [$parameter => $item['key']] : $params) }}"
                           @if($current === $item['key']) aria-current="page" @endif>
                            {{ $item['label'] }}
                            <span class="rounded-full px-1.5 py-0.5 text-[11px] font-semibold tabular-nums {{ $item['badge'] }}">{{ number_format($item['count']) }}</span>
                        </a>
                    @endforeach
                </nav>
            @endif
            @isset($headerActions)
                <div class="flex flex-wrap items-center gap-2">{{ $headerActions }}</div>
            @endisset
        </div>
    @endif

    <div class="flex flex-wrap items-center gap-2">
        <form action="{{ request()->url() }}" method="GET" role="search" class="contents" x-data="{ expanded: false }"
              @keydown.escape="if (expanded) { expanded = false; $refs.trigger.focus() }">
            @foreach($base + array_filter(request()->only('sort_by', 'sort_dir')) as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach
            <div class="flex w-full min-w-0 flex-wrap items-center gap-2 sm:w-auto sm:grow sm:basis-96">
                <label class="relative min-w-0 grow basis-28 sm:max-w-sm sm:basis-48">
                    <span class="sr-only">{{ $placeholder }}</span>
                    <i data-lucide="search" aria-hidden="true" class="pointer-events-none absolute top-3 left-3 size-4 text-gray-400"></i>
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="{{ $placeholder }}" class="asset-input pl-9">
                </label>
                <button type="submit" class="asset-action">
                    <span class="max-sm:sr-only">Search</span>
                    <i data-lucide="arrow-right" class="size-4 sm:hidden" aria-hidden="true"></i>
                </button>
                @if($filterKeys)
                    <button type="button" x-ref="trigger" @click="expanded = !expanded" :aria-expanded="expanded"
                            aria-controls="asset-filters" class="asset-action">
                        <i data-lucide="sliders-horizontal" class="size-4" aria-hidden="true"></i><span class="max-sm:sr-only">Filters</span>
                        @if($active)<x-ui.badge size="sm">{{ $active }}</x-ui.badge>@endif
                    </button>
                @endif
                @if(request()->filled('search') || $active)
                    <a href="{{ url()->query(request()->url(), $base) }}" class="asset-link px-1">Clear filters</a>
                @endif
                @isset($summary)
                    <div class="flex flex-wrap items-center gap-2 text-xs text-gray-600 sm:ml-auto dark:text-gray-400">{{ $summary }}</div>
                @endisset
            </div>

            @if($filterKeys)
                <section id="asset-filters" x-show="expanded" x-cloak
                         class="order-last mt-1 w-full rounded-xl border border-gray-200 bg-gray-50 p-3 dark:border-gray-800 dark:bg-gray-950">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">{{ $slot }}</div>
                    <div class="mt-3 flex items-center justify-end gap-3">
                        <a class="asset-link" href="{{ url()->query(request()->url(), $base) }}">Clear All Filters</a>
                        <button class="asset-primary" type="submit">Apply Filters</button>
                    </div>
                </section>
            @endif
        </form>
        @isset($actions)
            <div class="flex flex-wrap items-center gap-1.5 max-sm:[&>*]:gap-1 max-sm:[&>*]:px-2 sm:ml-auto sm:gap-2">{{ $actions }}</div>
        @endisset
        @if($selectable || $sorts)
            <div @class(['flex flex-wrap items-center justify-between gap-2 lg:hidden', 'w-full' => $selectable, 'ml-auto' => !$selectable])>
                @if($selectable)
                    <label class="flex min-h-10 items-center gap-2 text-xs font-medium text-gray-700 dark:text-gray-300">
                        <input type="checkbox" class="asset-select" :checked="selectAll" @change="toggleAll()">Select page
                    </label>
                @endif
                @if($sorts)
                    <select class="asset-input w-auto max-w-full" aria-label="Sort records" x-data @change="if ($el.value) window.location.assign($el.value)">
                        <option value="">Sort by</option>
                        @foreach($sorts as $column => $label)
                            @foreach(['asc' => '↑', 'desc' => '↓'] as $direction => $arrow)
                                <option value="{{ url()->query(request()->url(), ['sort_by' => $column, 'sort_dir' => $direction] + request()->except('page')) }}"
                                    @selected(request('sort_by') === $column && request('sort_dir', 'asc') === $direction)>{{ $label }} {{ $arrow }}</option>
                            @endforeach
                        @endforeach
                    </select>
                @endif
            </div>
        @endif
    </div>
</div>
