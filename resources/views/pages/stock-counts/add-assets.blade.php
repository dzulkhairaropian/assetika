@extends('layouts.app', ['title' => 'Add Assets'])

@section('content')
    @php $selectable = $assets->getCollection()->modelKeys(); @endphp
    <div class="space-y-4" x-data="{ ids: @js($selectable), selected: [] }">
        <x-common.page-breadcrumb pageTitle="Add Assets" :items="[['label' => 'Stock Audit', 'url' => route('stock-counts.index')], ['label' => $stockCount->name, 'url' => route('stock-counts.show', $stockCount)]]" />
        <div class="-mt-3 flex flex-wrap items-center justify-between gap-2">
            <p class="text-xs text-gray-600 dark:text-gray-400"><strong>{{ $stockCount->name }}</strong> · {{ $stockCount->location?->name ?? 'All Locations' }} · {{ number_format($assets->total()) }} eligible</p>
            <a href="{{ route('stock-counts.show', $stockCount) }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800"><i data-lucide="arrow-left" class="size-3.5"></i>Back to Audit</a>
        </div>
        @include('pages.stock-counts._feedback')
        <section class="asset-surface">
            <div class="flex flex-wrap items-center justify-between gap-3 p-4">
                @include('pages.stock-counts._search', ['url' => route('stock-counts.add-assets', $stockCount)])
                <p class="text-xs text-gray-500 dark:text-gray-400">Add your selection before changing pages or filters.</p>
            </div>
            <form action="{{ route('stock-counts.process-add-assets', $stockCount) }}" method="POST">
                @csrf
                <div class="overflow-x-auto">
                    <label x-show="ids.length" x-cloak class="flex min-h-11 items-center gap-3 px-4 text-theme-sm font-medium text-gray-700 lg:hidden dark:text-gray-300">
                    <input type="checkbox" aria-label="Select all assets on this page" class="size-4 cursor-pointer rounded accent-brand-600"
                                        :disabled="!ids.length" :checked="ids.length > 0 && selected.length === ids.length"
                                        x-effect="$el.indeterminate = selected.length > 0 && selected.length < ids.length"
                                        @change="selected = $el.checked ? ids.map(String) : []">
                    Select page
                </label>
                <table class="asset-grid ui-table ui-directory">
                        <thead>
                            <tr>
                                <th class="w-12 text-center" scope="col">
                                    <input type="checkbox" aria-label="Select all assets on this page" class="size-4 cursor-pointer rounded accent-brand-600"
                                        :disabled="!ids.length" :checked="ids.length > 0 && selected.length === ids.length"
                                        x-effect="$el.indeterminate = selected.length > 0 && selected.length < ids.length"
                                        @change="selected = $el.checked ? ids.map(String) : []">
                                </th>
                                <th scope="col">Asset</th>
                                <th scope="col">Serial Number</th>
                                <th scope="col">Location</th>
                                <th scope="col">Assigned To</th>
                                <th scope="col">Expected Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse($assets as $asset)
                                <tr :aria-selected="selected.includes('{{ $asset->id }}')">
                                    <td class="asset-pick text-center"><input type="checkbox" id="asset-{{ $asset->id }}" name="asset_ids[]" value="{{ $asset->id }}" x-model="selected" class="size-4 cursor-pointer rounded accent-brand-600"></td>
                                    <td class="asset-identity font-medium text-gray-900 dark:text-white/90">
                                        <label for="asset-{{ $asset->id }}" class="block cursor-pointer">
                                            <span class="font-mono font-semibold text-brand-600 dark:text-brand-400">{{ $asset->asset_tag }}</span>
                                            <span class="mt-0.5 block text-gray-600 dark:text-gray-400">{{ $asset->name }}</span>
                                        </label>
                                    </td>
                                    <td class="font-mono" data-label="Serial Number">{{ $asset->serial_number ?: '—' }}</td>
                                    <td data-label="Location">{{ $asset->location?->name ?? '—' }}</td>
                                    <td data-label="Assigned To">{{ $asset->assignedToUser?->name ?? $asset->user_name ?: '—' }}</td>
                                    <td data-label="Expected Status">{{ Str::headline(\App\Models\StockCountItem::expectedStatus($asset)) }}</td>
                                </tr>
                            @empty
                                <x-empty-state columns="6" title="No eligible assets"
                                    description="Assets already included in this audit are excluded." />
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="sticky bottom-0 flex flex-wrap items-center justify-end gap-2 border-t border-gray-100 bg-white px-4 py-3 text-xs dark:border-gray-800 dark:bg-gray-900">
                    <span class="mr-auto text-gray-600 dark:text-gray-300" aria-live="polite"><strong x-text="selected.length">0</strong> selected on this page</span>
                    <button type="button" @click="selected = []" x-show="selected.length" x-cloak class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">Clear</button>
                    <button type="submit" :disabled="!selected.length" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50"><i data-lucide="plus" class="size-3.5"></i>Add Selected</button>
                </div>
            </form>
            <x-common.table-pagination :paginator="$assets" />
        </section>
    </div>
@endsection
