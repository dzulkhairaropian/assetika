@php
    $current = request('tab') ?: request($history ? 'type' : 'status');
    $labels = $history
        ? ['total' => 'All Transactions', 'restock' => 'Restock', 'checkout' => 'Checkout', 'today' => 'Today']
        : ['total' => 'All Consumables', 'in_stock' => 'In Stock', 'low_stock' => 'Low Stock', 'out_of_stock' => 'Out of Stock'];
    $tabs = [];
    foreach ($labels as $key => $label) {
        $badge = match ($key) {
            'in_stock', 'restock' => 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-300',
            'low_stock' => 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300',
            'out_of_stock' => 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-300',
            'checkout' => 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400',
            default => 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300',
        };
        $tabs[] = ['key' => $key === 'total' ? null : $key, 'label' => $label, 'count' => $summary[$key], 'badge' => $badge];
    }
    $filterKeys = $history
        ? ['consumable_id', 'start_date', 'end_date', 'from_date', 'to_date', 'created_from', 'created_to']
        : ['category_id', 'brand_id', 'product_id'];
    $hasRows = $history ? $transactions->isNotEmpty() : $consumables->isNotEmpty();
@endphp

<x-assets.list-toolbar :tabs="$tabs" :current="isset($labels[$current]) && $current !== 'total' ? $current : null"
    :tab-aliases="$history ? ['type'] : []" :filter-keys="$filterKeys" :selectable="!$history && $hasRows"
    :mobile-grid="true" :sorts="$hasRows ? $sorts : []" :placeholder="$history ? 'Search history...' : 'Search supplies...'">
    <x-slot:actions>
        @if($history)
            <a href="{{ route('consumable-transactions.export', request()->query()) }}" class="asset-action">
                <i data-lucide="download" class="size-4" aria-hidden="true"></i> Export Excel
            </a>
        @else
            <button type="button" class="asset-action" aria-haspopup="dialog" aria-label="Stock Count Sheet" @click="$dispatch('open-stock-count')">
                <i data-lucide="clipboard-list" class="size-4" aria-hidden="true"></i>
                <span class="hidden sm:inline">Stock Count Sheet</span><span class="sm:hidden">Count Sheet</span>
            </button>
            <a href="{{ route('consumables.create') }}" class="asset-primary">
                <i data-lucide="plus" class="size-4" aria-hidden="true"></i>
                <span class="hidden sm:inline">Add Consumable</span><span class="sm:hidden">Add Item</span>
            </a>
        @endif
    </x-slot:actions>

    @if($history)
        <x-form.searchable-select name="consumable_id" label="Product" :options="$itemOptions"
            :selected="$item?->id" placeholder="All products" class="min-w-0" input-class="asset-input" />
        <label class="asset-field">
            From date
            <input class="asset-input min-w-0" type="date" name="start_date" value="{{ request('start_date', request('from_date', request('created_from'))) }}">
        </label>
        <label class="asset-field">
            To date
            <input class="asset-input min-w-0" type="date" name="end_date" value="{{ request('end_date', request('to_date', request('created_to'))) }}">
        </label>
    @else
        @foreach(['category_id' => ['Category', 'All categories', $categories], 'brand_id' => ['Brand', 'All brands', $brands], 'product_id' => ['Product', 'All products', $products]] as $name => [$caption, $placeholder, $options])
            <x-form.searchable-select :name="$name" :label="$caption" :placeholder="$placeholder" :selected="request($name)"
                :options="$options->map(fn ($option) => ['id' => $option->id, 'text' => $option->name])->all()"
                :multiple="true" class="min-w-0" input-class="asset-input" />
        @endforeach
    @endif
</x-assets.list-toolbar>

@if($history && $item)
    <div class="flex min-w-0 items-center gap-2 px-4 pb-3">
        <span class="ui-meta">Product</span>
        <a class="asset-link wrap-anywhere" href="{{ route('consumables.show', $item) }}">{{ $item->product?->name ?? 'Consumable' }}</a>
        <a href="{{ route('consumable-transactions.index', request()->except(['page', 'consumable_id'])) }}"
           class="grid size-8 shrink-0 place-items-center rounded-lg text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5"
           aria-label="Remove item filter"><i data-lucide="x" class="size-4" aria-hidden="true"></i></a>
    </div>
@endif
