@extends('layouts.app', ['title' => 'Depreciations'])

@section('content')
    <div class="space-y-4" x-data="{
        selectedItems: [],
        selectAll: false,
        toggleAll() {
            this.selectAll = !this.selectAll;
            if (this.selectAll) {
                this.selectedItems = Array.from(document.querySelectorAll('.row-checkbox')).map(el => Number(el.value));
            } else {
                this.selectedItems = [];
            }
        },
        toggleItem(id) {
            if (this.selectedItems.includes(id)) {
                this.selectedItems = this.selectedItems.filter(i => i !== id);
            } else {
                this.selectedItems.push(id);
            }
            this.selectAll = this.selectedItems.length === document.querySelectorAll('.row-checkbox').length;
        }
    }">
        <x-common.page-breadcrumb pageTitle="Depreciations" />

        <p class="-mt-3 ui-muted">
            Manage depreciation profiles to calculate straight-line asset value loss over time.
        </p>

        @if(session('success'))
            <x-ui.alert variant="success" message="{{ session('success') }}" />
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" message="{{ session('error') }}" />
        @endif

        <!-- Bulk Delete Form -->
        <form id="bulkDeleteForm" action="{{ route('depreciations.bulk-delete') }}" method="POST" class="hidden">
            @csrf
            <template x-for="id in selectedItems" :key="id">
                <input type="hidden" name="ids[]" :value="id">
            </template>
        </form>

        <!-- Bulk Action Bar -->
        <div x-show="selectedItems.length > 0"
            x-transition
            class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-brand-100 bg-brand-50/50 p-3 dark:border-brand-900/30 dark:bg-brand-500/10"
            style="display: none;">
            <div class="flex items-center gap-2">
                <i data-lucide="info" class="w-4 h-4 text-brand-500"></i>
                <span class="text-xs font-semibold text-brand-700 dark:text-brand-400">
                    <span x-text="selectedItems.length"></span> items selected.
                </span>
            </div>
            <div class="flex items-center gap-3">
                <button type="button" @click="if (confirm('Are you sure you want to delete the selected items?')) { document.getElementById('bulkDeleteForm').submit(); }"
                    class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-red-500 px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-red-600">
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    Delete Selected
                </button>
            </div>
        </div>

        <div class="asset-surface">
            @php
                $tabs = [
                    ['key' => null, 'label' => 'All Profiles', 'count' => $summary['total'] ?? 0, 'badge' => 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300'],
                    ['key' => 'today', 'label' => 'Added Today', 'count' => $summary['today'] ?? 0, 'badge' => 'bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400'],
                ];
            @endphp
            <x-assets.list-toolbar placeholder="Search depreciations"
                :tabs="$tabs" :current="request('tab')" :selectable="$depreciations->isNotEmpty()">
                <x-slot:actions>
                    <a href="{{ route('depreciations.create') }}" class="asset-primary"><i data-lucide="plus" class="size-4" aria-hidden="true"></i>Add Depreciation</a>
                </x-slot:actions>
            </x-assets.list-toolbar>

            <div class="min-w-0 lg:overflow-x-auto">
                <table class="asset-grid ui-table ui-directory">
                    <thead>
                        <tr>
                            <th class="w-12 text-center" scope="col"><input type="checkbox" :checked="selectAll" @change="toggleAll()" aria-label="Select page" class="asset-select" @disabled($depreciations->isEmpty())></th>
                            <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Profile Name</th>
                            <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Duration (Months)</th>
                            <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Assigned Assets</th>
                            <th class="text-end font-medium text-gray-500 dark:text-gray-400" scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($depreciations as $depr)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition" :aria-selected="selectedItems.includes({{ $depr->id }})">
                                <td class="asset-pick text-center"><input type="checkbox" value="{{ $depr->id }}" class="row-checkbox asset-select" :checked="selectedItems.includes({{ $depr->id }})" @click="toggleItem({{ $depr->id }})" aria-label="Select record {{ $depr->id }}"></td>
                                <td class="asset-identity font-medium text-gray-900 dark:text-white/90 font-semibold dark:text-white">
                                    {{ $depr->name }}
                                </td>
                                <td class="text-gray-600 dark:text-gray-400 font-mono" data-label="Duration (Months)">
                                    {{ $depr->months }} months
                                </td>
                                <td class="font-semibold text-gray-800 dark:text-gray-200" data-label="Assigned Assets">
                                    <x-ui.badge color="brand" variant="light" size="sm" featherIcon="hard-drive">{{ $depr->assets_count ?? 0 }} assets</x-ui.badge>
                                </td>
                                <td class="asset-row-menu text-end">
                                    <x-assets.row-actions :tag="$depr->name ?? $depr->id">
                                        <a href="{{ route('depreciations.edit', $depr) }}" class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-theme-sm font-medium text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-white/[0.03] transition-colors">
                                            <i data-lucide="edit-3" class="w-3.5 h-3.5 text-gray-400"></i>
                                            Edit
                                        </a>

                                        <div class="my-1 border-t border-gray-100 dark:border-gray-800"></div>

                                        <form action="{{ route('depreciations.destroy', $depr) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this profile?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-theme-sm font-medium text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10 transition-colors">
                                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                Delete
                                            </button>
                                        </form>
                                    </x-assets.row-actions>
                                </td>
                            </tr>
                        @empty
                            <x-empty-state columns="5" title="No depreciation profiles"
                                description="Create a profile to calculate asset depreciation."
                                action-label="Add Depreciation" :action-href="route('depreciations.create')" />
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination Footer --}}
            <x-common.table-pagination :paginator="$depreciations" />
        </div>
    </div>
@endsection
