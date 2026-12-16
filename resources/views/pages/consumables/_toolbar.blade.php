@php
    $path = $history ? 'consumable-transactions.index' : 'consumables.index';
    $currentTab = request('tab') ?: request($history ? 'type' : 'status');
    $tabFilters = request()->except(['tab', 'page', 'type', 'status']);
    $tabs = $history ? [
        ['total', 'All Transactions', 'layers'],
        ['restock', 'Restock', 'circle-plus'],
        ['checkout', 'Checkout', 'log-out'],
        ['today', 'Today', 'calendar'],
    ] : [
        ['total', 'All Consumables', 'layers'],
        ['in_stock', 'In Stock', 'circle-check'],
        ['low_stock', 'Low Stock', 'triangle-alert'],
        ['out_of_stock', 'Out of Stock', 'circle-x'],
    ];
    $filterKeys = $history ? ['start_date', 'end_date', 'from_date', 'to_date', 'created_from', 'created_to', 'consumable_id'] : ['category_id', 'brand_id', 'product_id'];
    $activeCount = count(array_filter(request()->only($filterKeys)));
@endphp
<div class="space-y-3 p-4" x-data="{ filters: false }" @keydown.escape="if (filters) { filters = false; $refs.toggle.focus() }">
    <nav aria-label="Filter {{ $history ? 'transactions' : 'inventory' }}" class="flex w-fit max-w-full overflow-x-auto rounded-lg bg-gray-100 p-1 dark:bg-gray-950">
        @foreach($tabs as [$key, $text, $icon])
            @php
                $active = ($currentTab ?: 'total') === $key;
                $badge = match ($key) {
                    'low_stock' => 'bg-amber-50 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300',
                    'out_of_stock' => 'bg-red-50 text-red-700 dark:bg-red-500/15 dark:text-red-300',
                    'in_stock', 'restock' => 'bg-green-50 text-green-700 dark:bg-green-500/15 dark:text-green-300',
                    default => 'bg-gray-200/70 text-gray-700 dark:bg-white/10 dark:text-gray-300',
                };
            @endphp
            <a href="{{ route($path, $key === 'total' ? $tabFilters : ['tab' => $key] + $tabFilters) }}" @if($active) aria-current="page" @endif
               class="inline-flex shrink-0 items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium {{ $active ? 'bg-white text-gray-900 shadow-sm dark:bg-gray-800 dark:text-white' : 'text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white' }}">
                <i data-lucide="{{ $icon }}" class="size-3.5"></i>{{ $text }}
                <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold tabular-nums {{ $badge }}">{{ number_format($summary[$key]) }}</span>
            </a>
        @endforeach
    </nav>
    <form action="{{ route($path) }}" method="GET" class="space-y-3">
        @if($currentTab)<input type="hidden" name="tab" value="{{ $currentTab }}">@endif
        @foreach(['per_page', 'sort_by', 'sort_dir'] as $param)
            @if(request()->filled($param))<input type="hidden" name="{{ $param }}" value="{{ request($param) }}">@endif
        @endforeach
        <div class="flex flex-wrap items-center gap-2">
            <div class="relative min-w-36 flex-1 sm:max-w-64">
                <input type="search" name="search" value="{{ request('search') }}" aria-label="Search {{ $history ? 'transactions' : 'inventory' }}"
                       placeholder="{{ $history ? 'Search product or user' : 'Search product, brand or type' }}" class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 pl-8 pr-2 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">
                <button type="submit" aria-label="Search" class="absolute inset-y-0 left-0 grid w-8 place-items-center text-gray-500"><i data-lucide="search" class="size-3.5"></i></button>
            </div>
            <button type="button" x-ref="toggle" @click="filters = !filters" :aria-expanded="filters" aria-controls="list-filters" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">
                <i data-lucide="sliders-horizontal" class="size-3.5"></i>Filters @if($activeCount)({{ $activeCount }})@endif
            </button>
            @if(request()->filled('search') || $activeCount)
                <a href="{{ route($path, request()->only('per_page') + ['tab' => $currentTab]) }}" class="text-xs font-medium text-brand-600 dark:text-brand-400">Clear</a>
            @endif
            <div class="flex flex-wrap gap-2 sm:ml-auto">
                @if($history)
                    <a href="{{ route('consumable-transactions.export', request()->query()) }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800"><i data-lucide="download" class="size-3.5"></i>Export Excel</a>
                @else
                    <button type="button" @click="opnameModalOpen = true; $refs.audit.showModal()" title="Download Form Opname" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800"><i data-lucide="clipboard-list" class="size-3.5"></i>Stock Count Sheet</button>
                    <a href="{{ route('consumables.create') }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50"><i data-lucide="plus" class="size-3.5"></i>Add Consumable</a>
                @endif
            </div>
        </div>
        @if($history && $item)
            <div class="flex items-center gap-2 text-xs text-gray-700 dark:text-gray-300">
                <input type="hidden" name="consumable_id" value="{{ $item->id }}">
                <a class="font-semibold text-brand-600 dark:text-brand-400" href="{{ route('consumables.show', $item) }}">{{ $item->product?->name ?? 'Consumable' }}</a>
                <a href="{{ route($path, request()->except(['page', 'consumable_id'])) }}" aria-label="Remove item filter"><i data-lucide="x" class="size-4"></i></a>
            </div>
        @endif
        <div id="list-filters" x-show="filters" x-cloak class="grid items-end gap-3 border-t border-gray-100 pt-3 sm:grid-cols-2 xl:grid-cols-4 dark:border-gray-800">
            @if($history)
                @foreach(['start' => 'From', 'end' => 'To'] as $side => $caption)
                    <label class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">{{ $caption }}
                        <input type="date" name="{{ $side }}_date" value="{{ $side === 'start' ? request('start_date', request('from_date', request('created_from'))) : request('end_date', request('to_date', request('created_to'))) }}" class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">
                    </label>
                @endforeach
            @else
                @foreach(['category_id' => ['Category', $categories], 'brand_id' => ['Brand', $brands], 'product_id' => ['Product', $products]] as $name => [$caption, $options])
                    <x-form.searchable-select :name="$name" :label="$caption" :options="$options->map(fn($o) => ['id' => $o->id, 'text' => $o->name])->all()" :multiple="true" :selected="request($name)" :placeholder="'Select '.strtolower($caption)" />
                @endforeach
            @endif
            <button type="submit" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50">Apply Filters</button>
        </div>
    </form>
</div>
