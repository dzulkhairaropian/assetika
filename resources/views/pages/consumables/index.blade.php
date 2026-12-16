@extends('layouts.app')

@section('content')
    <div class="space-y-4" x-data="{
        selected: [],
        ids: @js($consumables->getCollection()->modelKeys()),
        unavailable: @js($consumables->getCollection()->filter(fn ($c) => $c->isOutOfStock())->values()->modelKeys()),
        get hasEmptyItem() { return this.selected.some(id => this.unavailable.includes(Number(id))) },
        opnameModalOpen: false
    }">
        <x-common.page-breadcrumb pageTitle="Consumables" />
        <p class="-mt-3 text-xs text-gray-500 dark:text-gray-400">Check stock levels, restock supplies and issue items to users.</p>
        @include('pages.consumables._sections')
        @include('pages.consumables._feedback')

        <form action="{{ route('consumables.bulk-delete') }}" method="POST" x-show="selected.length" x-cloak
              @submit="if (!confirm('Delete ' + selected.length + ' selected inventory items?')) $event.preventDefault()"
              class="sticky top-20 z-30 flex flex-wrap items-center gap-2 rounded-xl border border-brand-200 bg-brand-50 p-3 text-xs dark:border-brand-900 dark:bg-gray-900">
            @csrf
            <template x-for="id in selected" :key="id"><input type="hidden" name="ids[]" :value="id"></template>
            <strong class="text-brand-700 dark:text-brand-300"><span x-text="selected.length"></span> selected</strong>
            <button type="button" @click="selected = []" class="mr-auto text-gray-600 underline dark:text-gray-300">Clear</button>
            <span x-show="hasEmptyItem" class="text-amber-800 dark:text-amber-300">Deselect out-of-stock items to check out.</span>
            <button type="button" :disabled="hasEmptyItem" @click="window.location.assign('{{ route('consumables.bulk-checkout') }}?ids=' + selected.join(','))" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50">
                <i data-lucide="log-out" class="size-3.5"></i>Checkout Selected
            </button>
            <button type="submit" class="inline-flex h-9 items-center gap-1 rounded-lg px-3 font-semibold text-red-700 hover:bg-red-100 dark:text-red-400 dark:hover:bg-red-950">
                <i data-lucide="trash-2" class="size-3.5"></i>Delete Selected
            </button>
        </form>

        <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
            @include('pages.consumables._toolbar', ['history' => false, 'summary' => $consumableSummary])
            <div class="overflow-x-auto">
                <table class="w-full whitespace-nowrap text-left text-xs text-gray-800 dark:text-gray-200">
                    <thead class="border-y border-gray-100 bg-gray-50 text-left text-xs font-medium text-gray-600 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-300">
                        <tr class="[&>th]:px-4 [&>th]:py-3 [&>th]:font-medium">
                            <th class="w-10">
                                <input type="checkbox" aria-label="Select all items on this page" class="size-4 cursor-pointer rounded accent-brand-600"
                                    :disabled="!ids.length" :checked="ids.length > 0 && selected.length === ids.length"
                                    x-effect="$el.indeterminate = selected.length > 0 && selected.length < ids.length"
                                    @change="selected = $el.checked ? ids.map(String) : []">
                            </th>
                            <th><x-common.sortable-header column="name" label="Product & Type" /></th>
                            <th><x-common.sortable-header column="category" label="Category & Brand" /></th>
                            <th><x-common.sortable-header column="quantity" label="Available / Minimum" /></th>
                            <th>Status</th>
                            <th><x-common.sortable-header column="purchase_cost" label="Unit Cost & Value" /></th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($consumables as $consumable)
                            @php $product = $consumable->product; @endphp
                            <tr class="hover:bg-gray-50 dark:hover:bg-white/[0.03] [&>td]:px-4 [&>td]:py-2">
                                <td>
                                    <input type="checkbox" value="{{ $consumable->id }}" x-model="selected" aria-label="Select {{ $product?->name ?? 'item' }}" class="size-4 cursor-pointer rounded accent-brand-600">
                                </td>
                                <td>
                                    <a href="{{ route('consumables.show', $consumable) }}" class="font-semibold hover:text-brand-600 dark:hover:text-brand-400">{{ $product?->name ?? 'Unknown product' }}</a>
                                    <p class="max-w-60 truncate text-[11px] text-gray-500 dark:text-gray-400" title="{{ $consumable->notes }}">{{ $product?->product_type ?: $consumable->notes }}</p>
                                </td>
                                <td>{{ $product?->category?->name ?? '—' }}<p class="text-[11px] text-gray-500 dark:text-gray-400">{{ $product?->brand?->name }}</p></td>
                                <td class="tabular-nums"><strong>{{ number_format($consumable->quantity) }}</strong> / {{ number_format($consumable->low_threshold) }}</td>
                                <td>@include('pages.consumables._badge')</td>
                                <td class="tabular-nums">
                                    @if($consumable->purchase_cost !== null)
                                        Rp {{ number_format($consumable->purchase_cost, 0, ',', '.') }}
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400">Total Rp {{ number_format($consumable->purchase_cost * $consumable->quantity, 0, ',', '.') }}</p>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        @if($consumable->isOutOfStock())
                                            <a href="{{ route('consumables.restock', $consumable) }}" class="rounded-lg bg-brand-50 px-2.5 py-1.5 font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">Restock</a>
                                        @else
                                            <a href="{{ route('consumables.checkout', $consumable) }}" class="rounded-lg bg-brand-600 px-2.5 py-1.5 font-semibold text-white hover:bg-brand-700">Checkout</a>
                                        @endif
                                        @include('pages.consumables._actions')
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <x-empty-state columns="7" title="No consumables yet"
                                description="Add supplies to track stock levels and usage."
                                action-label="Add Consumable" :action-href="route('consumables.create')"
                                secondary-label="Import CSV" :secondary-href="route('import.index')" />
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-common.table-pagination :paginator="$consumables" />
        </div>

        <dialog x-ref="audit" @close="opnameModalOpen = false" aria-labelledby="count-title"
                class="m-auto w-[calc(100%-2rem)] max-w-md rounded-xl bg-white p-5 shadow-xl backdrop:bg-gray-900/50 dark:bg-gray-900">
            <form action="{{ route('consumables.opname-template') }}" method="GET" @submit="$refs.audit.close()" class="space-y-4">
                <h3 id="count-title" class="font-semibold text-gray-900 dark:text-white">Download Stock Count Sheet</h3>
                <p class="text-xs text-gray-600 dark:text-gray-400">Includes all items matching the current filters across all pages.</p>
                @foreach(request()->only('search', 'tab', 'status', 'category_id', 'product_id', 'brand_id') as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ is_array($value) ? implode(',', $value) : $value }}">
                @endforeach
                <label class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">Count Date *
                    <input type="date" name="opname_date" value="{{ today()->toDateString() }}" required class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">
                </label>
                <label class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">Storage Location
                    <input type="text" name="location" value="Central IT Storage" class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">
                </label>
                <label class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">File Format
                    <select name="format" class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">
                        <option value="excel">Excel with formulas (.xlsx)</option>
                        <option value="csv">CSV (.csv)</option>
                    </select>
                </label>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="$refs.audit.close()" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">Cancel</button>
                    <button type="submit" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50">Download</button>
                </div>
            </form>
        </dialog>
    </div>
@endsection
