@extends('layouts.app', ['title' => 'Master Categories'])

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
        <x-common.page-breadcrumb pageTitle="Master Categories" />

        <p class="-mt-3 ui-muted">
            Manage top-level catalog groups (IT Asset, IT Consumable, GA Asset, etc.)
        </p>

        @if(session('success'))
            <x-ui.alert variant="success" message="{{ session('success') }}" />
        @endif

        <!-- Bulk Delete Form -->
        <form id="bulkDeleteForm" action="{{ route('master-categories.bulk-delete') }}" method="POST" class="hidden">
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
            <x-assets.list-toolbar placeholder="Search master categories"
                :selectable="$masterCategories->isNotEmpty()">
                <x-slot:actions>
                    <a href="{{ route('master-categories.create') }}" class="asset-primary"><i data-lucide="plus" class="size-4" aria-hidden="true"></i>Add Master Category</a>
                </x-slot:actions>
                <x-slot:summary><span class="ui-meta tabular-nums max-sm:hidden">{{ number_format($masterCategories->total()) }} {{ Str::plural('record', $masterCategories->total()) }}</span></x-slot:summary>
            </x-assets.list-toolbar>

            <div class="min-w-0 lg:overflow-x-auto">
                <table class="asset-grid ui-table ui-directory">
                    <thead>
                        <tr>
                            <th class="w-12 text-center" scope="col"><input type="checkbox" :checked="selectAll" @change="toggleAll()" aria-label="Select page" class="asset-select" @disabled($masterCategories->isEmpty())></th>
                            <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Code</th>
                            <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Category Name</th>
                            <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Categories Count</th>
                            <th class="text-end font-medium text-gray-500 dark:text-gray-400" scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($masterCategories as $mc)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition" :aria-selected="selectedItems.includes({{ $mc->id }})">
                                <td class="asset-pick text-center"><input type="checkbox" value="{{ $mc->id }}" class="row-checkbox asset-select" :checked="selectedItems.includes({{ $mc->id }})" @click="toggleItem({{ $mc->id }})" aria-label="Select record {{ $mc->id }}"></td>
                                <td class="asset-identity font-medium text-gray-900 dark:text-white/90">
                                    <span class="font-mono font-semibold text-gray-900 dark:text-white">{{ $mc->code }}</span>
                                </td>
                                <td class="font-medium text-gray-900 dark:text-white" data-label="Category Name">
                                    {{ $mc->name }}
                                </td>
                                <td class="font-semibold text-gray-800 dark:text-gray-200" data-label="Categories Count">
                                    {{ $mc->categories_count ?? 0 }} categories
                                </td>
                                <td class="asset-row-menu text-end">
                                    <x-assets.row-actions :tag="$mc->name ?? $mc->id">
                                        <a href="{{ route('master-categories.edit', $mc) }}" class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-theme-sm font-medium text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-white/[0.03] transition-colors">
                                            <i data-lucide="edit-3" class="w-3.5 h-3.5 text-gray-400"></i>
                                            Edit
                                        </a>

                                        <div class="my-1 border-t border-gray-100 dark:border-gray-800"></div>

                                        <form action="{{ route('master-categories.destroy', $mc) }}" method="POST" onsubmit="return confirm('Are you sure?')">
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
                            <x-empty-state columns="5" title="No master categories"
                                description="Create a master category to group related categories."
                                action-label="Add Master Category" :action-href="route('master-categories.create')" />
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination Footer --}}
            <x-common.table-pagination :paginator="$masterCategories" />
        </div>
    </div>
@endsection
