@extends('layouts.app', ['title' => 'Asset Kits'])

@section('content')
    @php
        $selectable = $kits->getCollection()->modelKeys();
    @endphp
    <div class="space-y-4" x-data="{ selected: [], ids: @js($selectable) }">
        <x-common.page-breadcrumb pageTitle="Asset Kits" />
        <p class="-mt-3 ui-muted">Group assets, license seats, components and supplies for checkout.</p>
        @include('pages.kits._feedback')

        <form action="{{ route('kits.bulk-delete') }}" method="POST" x-show="selected.length" x-cloak
              @submit="if (!confirm('Permanently delete ' + selected.length + ' selected kits?')) $event.preventDefault()"
              class="sticky top-20 z-30 flex flex-wrap items-center gap-3 rounded-xl border border-brand-200 bg-brand-50 p-3 text-xs dark:border-brand-900 dark:bg-gray-900">
            @csrf
            <template x-for="id in selected" :key="id"><input type="hidden" name="ids[]" :value="id"></template>
            <strong class="text-brand-700 dark:text-brand-300"><span x-text="selected.length"></span> selected</strong>
            <button type="button" @click="selected = []" class="mr-auto text-gray-600 underline dark:text-gray-300">Clear</button>
            <button type="submit" class="inline-flex h-9 items-center gap-1 rounded-lg px-3 font-semibold text-red-700 hover:bg-red-100 dark:text-red-400 dark:hover:bg-red-950">
                <i data-lucide="trash-2" class="size-3.5"></i>Delete Selected
            </button>
        </form>

        <div class="asset-surface">
            @php
                $tabs = [
                    ['key' => null, 'label' => 'All Kits', 'count' => $summary['total'], 'badge' => 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300'],
                    ['key' => 'today', 'label' => 'Added Today', 'count' => $summary['today'] ?? 0, 'badge' => 'bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400'],
                ];
            @endphp
            <x-assets.list-toolbar placeholder="Search kit name or description"
                :tabs="$tabs" :current="request('tab')" :sorts="['name' => 'Kit Name', 'created_at' => 'Created']">
                <x-slot:actions>
                    <a href="{{ route('kits.create') }}" class="asset-primary"><i data-lucide="plus" class="size-4" aria-hidden="true"></i>Add Kit</a>
                </x-slot:actions>
            </x-assets.list-toolbar>

            <div class="overflow-x-auto">
                <label x-show="ids.length" x-cloak class="flex min-h-11 items-center gap-3 px-4 text-theme-sm font-medium text-gray-700 lg:hidden dark:text-gray-300">
                    <input type="checkbox" aria-label="Select all kits on this page" class="size-4 cursor-pointer rounded accent-brand-600"
                                    :disabled="!ids.length" :checked="ids.length > 0 && selected.length === ids.length"
                                    x-effect="$el.indeterminate = selected.length > 0 && selected.length < ids.length"
                                    @change="selected = $el.checked ? ids.map(String) : []">
                    Select page
                </label>
                <table class="asset-grid ui-table ui-directory">
                    <thead>
                        <tr>
                            <th class="w-12 text-center" scope="col">
                                <input type="checkbox" aria-label="Select all kits on this page" class="size-4 cursor-pointer rounded accent-brand-600"
                                    :disabled="!ids.length" :checked="ids.length > 0 && selected.length === ids.length"
                                    x-effect="$el.indeterminate = selected.length > 0 && selected.length < ids.length"
                                    @change="selected = $el.checked ? ids.map(String) : []">
                            </th>
                            <th scope="col"><x-common.sortable-header column="name" label="Kit Name" /></th>
                            @foreach(\App\Models\Kit::GROUPS as $group => $label)
                                <th class="text-center" scope="col">{{ $group === 'licenses' ? 'Seats' : $label }}</th>
                            @endforeach
                            <th scope="col"><x-common.sortable-header column="created_at" label="Created" /></th>
                            <th class="text-right" scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($kits as $kit)
                            <tr :aria-selected="selected.includes('{{ $kit->id }}')">
                                <td class="asset-pick text-center"><input type="checkbox" x-model="selected" value="{{ $kit->id }}" aria-label="Select {{ $kit->name }}" class="size-4 cursor-pointer rounded accent-brand-600"></td>
                                <td class="asset-identity font-medium text-gray-900 dark:text-white/90 min-w-44 max-w-xs whitespace-normal">
                                    <a href="{{ route('kits.show', $kit) }}" class="font-semibold break-words text-brand-600 hover:underline dark:text-brand-400">{{ $kit->name }}</a>
                                    @if($kit->description)
                                        <p class="mt-0.5 truncate text-gray-500 dark:text-gray-400">{{ $kit->description }}</p>
                                    @endif
                                </td>
                                @foreach(\App\Models\Kit::GROUPS as $group => $label)
                                    <td class="text-center tabular-nums" data-label="{{ $group === 'licenses' ? 'Seats' : $label }}">{{ $kit->{$group.'_qty'} ?: '—' }}</td>
                                @endforeach
                                <td data-label="Created">{{ $kit->created_at?->format('d M Y') }}</td>
                                <td class="asset-wide ui-directory-actions">
                                    <div class="flex items-center justify-end gap-1">
                                        @if($kit->assets_qty || $kit->licenses_qty || $kit->components_qty || $kit->consumables_qty)
                                            <a href="{{ route('kits.checkout-form', $kit) }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">Checkout</a>
                                        @else
                                            <a href="{{ route('kits.edit', $kit) }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">Add Items</a>
                                        @endif
                                        @include('pages.kits._actions')
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <x-empty-state :columns="4 + count(\App\Models\Kit::GROUPS)" title="No kits yet"
                                description="Group equipment into a kit for repeatable assignments."
                                action-label="Add Kit" :action-href="route('kits.create')" />
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-common.table-pagination :paginator="$kits" />
        </div>
    </div>
@endsection
