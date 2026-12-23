@extends('layouts.app', ['title' => 'Asset & Module Statuses'])

@section('content')
    <div class="space-y-4" x-data="{
        selectedItems: [],
        selectAll: false,
        bulkEditModalOpen: false,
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
        <x-common.page-breadcrumb pageTitle="Asset & Module Statuses" />

        <p class="-mt-3 ui-muted">
            Manage status labels across modules (IT Assets, GA Assets, Consumables, Requests).
        </p>

        @if(session('success'))
            <x-ui.alert variant="success" message="{{ session('success') }}" />
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" message="{{ session('error') }}" />
        @endif

        {{-- Bulk Delete Form --}}
        <form id="bulkDeleteForm" action="{{ route('statuses.bulk-delete') }}" method="POST" class="hidden">
            @csrf
            <template x-for="id in selectedItems" :key="id">
                <input type="hidden" name="ids[]" :value="id">
            </template>
        </form>

        {{-- Bulk Action Bar --}}
        <div x-show="selectedItems.length > 0"
            x-transition
            class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-brand-200 bg-brand-50 p-3 shadow-xs dark:border-brand-900/50 dark:bg-brand-950/40"
            style="display: none;">
            <div class="flex items-center gap-2">
                <i data-lucide="info" class="w-4 h-4 text-brand-500"></i>
                <span class="text-xs font-semibold text-brand-700 dark:text-brand-400">
                    <span x-text="selectedItems.length"></span> statuses selected.
                </span>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" @click="bulkEditModalOpen = true"
                    class="asset-primary">
                    <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                    Bulk Edit
                </button>
                <button type="button" @click="if (confirm('Are you sure you want to delete the selected items?')) { document.getElementById('bulkDeleteForm').submit(); }"
                    class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-rose-600 px-3.5 py-1.5 text-xs font-semibold text-white shadow-xs hover:bg-rose-700 transition">
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    Delete Selected
                </button>
            </div>
        </div>

        {{-- Main Table Container (Exact Asset Index Layout) --}}
        <div class="asset-surface">
            @php
                $tabs = [['key' => null, 'label' => 'All Categories', 'count' => $masterCategories->sum('statuses_count'), 'badge' => 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300']];
                foreach ($masterCategories as $category) {
                    $tabs[] = ['key' => (string) $category->id, 'label' => $category->name, 'count' => $category->statuses_count, 'badge' => 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300'];
                }
            @endphp
            <x-assets.list-toolbar placeholder="Search statuses"
                :tabs="$tabs" parameter="master_category_id" :current="request('master_category_id')" :selectable="$statuses->isNotEmpty()">
                <x-slot:actions>
                    <a href="{{ route('statuses.create') }}" class="asset-primary"><i data-lucide="plus" class="size-4" aria-hidden="true"></i>Add Status</a>
                </x-slot:actions>
            </x-assets.list-toolbar>

            <div class="min-w-0 lg:overflow-x-auto">
                <table class="asset-grid ui-table ui-directory">
                    <thead>
                        <tr>
                            <th class="w-12 text-center" scope="col"><input type="checkbox" :checked="selectAll" @change="toggleAll()" aria-label="Select page" class="asset-select" @disabled($statuses->isEmpty())></th>
                            <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Status Label</th>
                            <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Master Category</th>
                            <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Badge Preview</th>
                            <th class="text-end font-medium text-gray-500 dark:text-gray-400" scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($statuses as $status)
                            <tr class="hover:bg-gray-50/80 dark:hover:bg-white/[0.02] transition-colors duration-150" :aria-selected="selectedItems.includes({{ $status->id }})">
                                <td class="asset-pick text-center"><input type="checkbox" value="{{ $status->id }}" class="row-checkbox asset-select" :checked="selectedItems.includes({{ $status->id }})" @click="toggleItem({{ $status->id }})" aria-label="Select record {{ $status->id }}"></td>
                                <td class="asset-identity font-medium text-gray-900 dark:text-white/90 font-bold dark:text-white">
                                    {{ $status->name }}
                                </td>
                                <td class="text-gray-700 dark:text-gray-300" data-label="Master Category">
                                    {{ optional($status->masterCategory)->name ?? 'General' }}
                                </td>
                                <td data-label="Badge Preview">
                                    <x-ui.badge :color="$status->color" variant="light" size="sm" :lucideIcon="$status->icon">{{ $status->name }}</x-ui.badge>
                                </td>
                                <td class="asset-wide ui-directory-actions text-end">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('statuses.edit', $status) }}"
                                           class="inline-flex items-center justify-center h-7 w-7 rounded-lg border border-gray-200 bg-white text-gray-500 shadow-xs hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-400 transition"
                                           title="Edit Status">
                                            <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <x-empty-state columns="5" title="No statuses yet"
                                description="Define labels for the stages of an asset's lifecycle."
                                action-label="Add Status" :action-href="route('statuses.create')" />
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination Footer --}}
            <x-common.table-pagination :paginator="$statuses" />
        </div>
    </div>
@endsection
