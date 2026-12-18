@extends('layouts.app', ['title' => 'Consumables'])

@section('content')
    @php
        $sorts = ['name' => 'Product', 'category' => 'Category', 'quantity' => 'Available', 'purchase_cost' => 'Unit Cost'];
        $items = $consumables->getCollection();
        $unavailable = $items->filter(fn ($item) => $item->isOutOfStock())->values()->modelKeys();
    @endphp
    <div class="space-y-4" x-data="{
        selected: [],
        ids: @js($items->modelKeys()),
        unavailable: @js($unavailable),
        get selectAll() { return this.ids.length > 0 && this.selected.length === this.ids.length },
        get hasEmptyItem() { return this.selected.some(id => this.unavailable.includes(id)) },
        toggleAll() { this.selected = this.selectAll ? [] : [...this.ids] }
    }">
        <x-assets.page-header heading="Consumables" description="Check stock levels, restock supplies and issue items to users." />
        @include('pages.consumables._sections')

        <div class="asset-surface">
            @include('pages.consumables._toolbar', ['history' => false, 'summary' => $consumableSummary])

            <form action="{{ route('consumables.bulk-delete') }}" method="POST" x-show="selected.length" x-cloak
                  @submit="if (!confirm('Delete ' + selected.length + ' selected inventory items?')) $event.preventDefault()"
                  class="flex flex-wrap items-center gap-3 border-t border-brand-100 bg-brand-50 px-4 py-2 dark:border-gray-800 dark:bg-brand-500/10">
                @csrf
                <template x-for="id in selected" :key="id"><input type="hidden" name="ids[]" :value="id"></template>
                <span class="text-theme-sm font-medium" aria-live="polite"><span x-text="selected.length"></span> selected</span>
                <button type="button" class="asset-link mr-auto" @click="selected = []">Clear selection</button>
                <span x-show="hasEmptyItem" role="status" class="text-theme-sm text-warning-800 dark:text-warning-300">
                    Deselect out-of-stock items to check out.
                </span>
                <x-ui.button size="sm" x-bind:disabled="hasEmptyItem"
                    @click="window.location.assign('{{ route('consumables.bulk-checkout') }}?ids=' + selected.join(','))">
                    <i data-lucide="log-out" class="size-4" aria-hidden="true"></i> Checkout Selected
                </x-ui.button>
                <x-ui.button type="submit" size="sm" variant="danger">
                    <i data-lucide="trash-2" class="size-4" aria-hidden="true"></i> Delete Selected
                </x-ui.button>
            </form>

            <div class="lg:overflow-x-auto">
                <table class="asset-grid ui-table">
                    <caption class="sr-only">Consumable inventory</caption>
                    <thead>
                        <tr>
                            <th scope="col" class="w-10 text-center">
                                <input type="checkbox" class="asset-select" aria-label="Select all items on this page"
                                       :checked="selectAll" @change="toggleAll()" x-effect="$el.indeterminate = selected.length > 0 && !selectAll">
                            </th>
                            <th scope="col" class="lg:w-1/4"><x-common.sortable-header column="name" :label="$sorts['name']" /></th>
                            <th scope="col"><x-common.sortable-header column="category" :label="$sorts['category']" /></th>
                            <th scope="col"><x-common.sortable-header column="quantity" :label="$sorts['quantity']" /></th>
                            <th scope="col">Stock Status</th>
                            <th scope="col"><x-common.sortable-header column="purchase_cost" :label="$sorts['purchase_cost']" /></th>
                            <th scope="col" class="asset-controls lg:pr-4!">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($consumables as $consumable)
                            @php
                                $product = $consumable->product;
                                $name = $product?->name ?? 'Unknown product';
                                $subtitle = $product?->product_type ?: $consumable->notes;
                                $empty = $consumable->isOutOfStock();
                            @endphp
                            <tr :aria-selected="selected.includes({{ $consumable->id }})">
                                <td class="asset-pick">
                                    <label class="mx-auto flex size-10 cursor-pointer items-center justify-center">
                                        <input type="checkbox" class="asset-select" value="{{ $consumable->id }}"
                                               x-model.number="selected" aria-label="Select {{ $name }}">
                                    </label>
                                </td>
                                <td class="asset-identity wrap-anywhere max-lg:pr-0!">
                                    <a href="{{ route('consumables.show', $consumable) }}" class="text-brand-600 hover:underline dark:text-brand-400">
                                        <span class="font-sans text-theme-sm font-medium">{{ $name }}</span>
                                    </a>
                                    @if($subtitle)
                                        <p class="ui-meta lg:line-clamp-2" title="{{ $consumable->notes ?: $subtitle }}">{{ $subtitle }}</p>
                                    @endif
                                </td>
                                <td data-label="Category" class="wrap-anywhere lg:max-w-44">
                                    {{ $product?->category?->name ?? '—' }}
                                    @if($product?->brand)<p class="ui-meta">{{ $product->brand->name }}</p>@endif
                                </td>
                                <td data-label="Available" class="tabular-nums">
                                    <span class="font-semibold text-gray-900 dark:text-white">{{ number_format($consumable->quantity) }}</span>
                                    <p class="ui-meta">Min. {{ number_format($consumable->low_threshold) }}</p>
                                </td>
                                <td data-label="Stock status" class="lg:whitespace-nowrap">
                                    @include('pages.consumables._badge')
                                </td>
                                <td data-label="Unit cost" class="tabular-nums lg:whitespace-nowrap">
                                    @if($consumable->purchase_cost !== null)
                                        Rp {{ number_format($consumable->purchase_cost, 0, ',', '.') }}
                                        <p class="ui-meta">Total Rp {{ number_format($consumable->purchase_cost * $consumable->quantity, 0, ',', '.') }}</p>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="asset-controls lg:pr-4!">
                                    <div class="flex items-center justify-end gap-2 lg:flex-nowrap!">
                                        <a href="{{ route($empty ? 'consumables.restock' : 'consumables.checkout', $consumable) }}"
                                           aria-label="{{ $empty ? 'Restock' : 'Checkout' }} {{ $name }}"
                                           @class(['max-lg:grow', 'asset-primary' => $empty, 'asset-action' => !$empty])>
                                            <i data-lucide="{{ $empty ? 'package-plus' : 'log-out' }}" class="size-4" aria-hidden="true"></i>
                                            {{ $empty ? 'Restock' : 'Checkout' }}
                                        </a>
                                        @include('pages.consumables._actions')
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <x-empty-state columns="7" variant="activity" title="No consumables yet"
                                description="Add supplies to track stock levels and usage."
                                action-label="Add Consumable" :action-href="route('consumables.create')"
                                secondary-label="Import CSV" :secondary-href="route('import.index')" />
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-common.table-pagination :paginator="$consumables" />
        </div>

        <x-ui.modal label="Download Stock Count Sheet" @open-stock-count.window="open = true" class="max-w-md">
            <form action="{{ route('consumables.opname-template') }}" method="GET" @submit="open = false" class="space-y-4 p-5 sm:p-6">
                <div class="pr-12">
                    <h2 class="ui-title">Download Stock Count Sheet</h2>
                    <p class="ui-muted mt-1">Includes all items matching the current filters across all pages.</p>
                </div>
                @foreach(request()->only('search', 'tab', 'status', 'category_id', 'product_id', 'brand_id') as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ is_array($value) ? implode(',', $value) : $value }}">
                @endforeach
                <label class="asset-field">
                    Count date
                    <input type="date" name="opname_date" class="asset-input min-w-0" value="{{ today()->toDateString() }}" required>
                </label>
                <label class="asset-field">
                    Storage location
                    <input type="text" name="location" class="asset-input" value="Central IT Storage">
                </label>
                <label class="asset-field">
                    File format
                    <select name="format" class="asset-input">
                        <option value="excel">Excel with formulas (.xlsx)</option>
                        <option value="csv">CSV (.csv)</option>
                    </select>
                </label>
                <div class="flex flex-wrap justify-end gap-2 border-t border-gray-100 pt-4 dark:border-gray-800">
                    <x-ui.button variant="outline" @click="open = false">Cancel</x-ui.button>
                    <x-ui.button type="submit"><i data-lucide="download" class="size-4" aria-hidden="true"></i>Download</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    </div>
@endsection
