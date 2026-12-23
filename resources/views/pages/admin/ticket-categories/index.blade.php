@extends('layouts.app', ['title' => 'Ticket Categories'])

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
        <x-common.page-breadcrumb pageTitle="Ticket Categories" />

        <p class="-mt-3 ui-muted">
            Manage ticket categories used across ITSM support ticketing system.
        </p>

        @if(session('success'))
            <x-ui.alert variant="success" message="{{ session('success') }}" />
        @endif

        <!-- Bulk Delete Form -->
        <form id="bulkDeleteForm" action="{{ route('admin.ticket-categories.bulk-delete') }}" method="POST" class="hidden">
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
                    <span x-text="selectedItems.length"></span> categories selected.
                </span>
            </div>
            <div class="flex items-center gap-3">
                <button type="button" @click="if (confirm('Are you sure you want to delete the selected categories?')) { document.getElementById('bulkDeleteForm').submit(); }"
                    class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-red-500 px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-red-600">
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    Delete Selected
                </button>
            </div>
        </div>

        <div class="asset-surface">
            @php
                $tabs = [
                    ['key' => null, 'label' => 'All Categories', 'count' => $categorySummary['total'] ?? 0, 'badge' => 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300'],
                    ['key' => 'active', 'label' => 'Active', 'count' => $categorySummary['active'] ?? 0, 'badge' => 'bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-500'],
                    ['key' => 'inactive', 'label' => 'Inactive', 'count' => $categorySummary['inactive'] ?? 0, 'badge' => 'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-500'],
                ];
            @endphp
            <x-assets.list-toolbar placeholder="Search ticket categories"
                :tabs="$tabs" :current="request('tab') ?: match (request('status')) { '1' => 'active', '0' => 'inactive', default => null }" :selectable="$categories->isNotEmpty()" :sorts="['code' => 'Code', 'name' => 'Category Name', 'description' => 'Description', 'is_active' => 'Status']">
                <x-slot:actions>
                    <a href="{{ route('admin.ticket-categories.create') }}" class="asset-primary"><i data-lucide="plus" class="size-4" aria-hidden="true"></i>Add Ticket Category</a>
                </x-slot:actions>
            </x-assets.list-toolbar>

            <div class="min-w-0 lg:overflow-x-auto">
                <table class="asset-grid ui-table ui-directory">
                    <thead>
                        <tr>
                            <th class="w-12 text-center" scope="col"><input type="checkbox" :checked="selectAll" @change="toggleAll()" aria-label="Select page" class="asset-select" @disabled($categories->isEmpty())></th>
                            <th class="text-start" scope="col">
                                <x-common.sortable-header column="code" label="Code" />
                            </th>
                            <th class="text-start" scope="col">
                                <x-common.sortable-header column="name" label="Category Name" />
                            </th>
                            <th class="text-start" scope="col">
                                <x-common.sortable-header column="description" label="Description" />
                            </th>
                            <th class="text-start" scope="col">
                                <x-common.sortable-header column="is_active" label="Status" />
                            </th>
                            <th class="text-end font-medium text-gray-500 dark:text-gray-400" scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($categories as $cat)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition" :aria-selected="selectedItems.includes({{ $cat->id }})">
                                <td class="asset-pick text-center"><input type="checkbox" value="{{ $cat->id }}" :checked="selectedItems.includes({{ $cat->id }})" @click="toggleItem({{ $cat->id }})" class="asset-select row-checkbox" aria-label="Select record {{ $cat->id }}"></td>
                                <td class="asset-identity font-medium text-gray-900 dark:text-white/90 font-mono dark:text-white">
                                    <span class="inline-flex items-center rounded-md bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                        {{ $cat->code }}
                                    </span>
                                </td>
                                <td class="font-medium text-gray-900 dark:text-white" data-label="Category Name">
                                    {{ $cat->name }}
                                </td>
                                <td class="asset-wide text-gray-500 dark:text-gray-400" data-label="Description">
                                    {{ $cat->description ?: '-' }}
                                </td>
                                <td data-label="Status">
                                    @if($cat->is_active)
                                        <x-ui.badge color="success" variant="light" size="sm">Active</x-ui.badge>
                                    @else
                                        <x-ui.badge color="error" variant="light" size="sm">Inactive</x-ui.badge>
                                    @endif
                                </td>
                                <td class="asset-row-menu text-end">
                                    <x-assets.row-actions :tag="$cat->name ?? $cat->id">
                                        <a href="{{ route('admin.ticket-categories.edit', $cat) }}" class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-theme-sm font-medium text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-white/[0.03] transition-colors">
                                            <i data-lucide="edit-3" class="w-3.5 h-3.5 text-gray-400"></i>
                                            Edit Category
                                        </a>

                                        <div class="my-1 border-t border-gray-100 dark:border-gray-800"></div>

                                        <form action="{{ route('admin.ticket-categories.destroy', $cat) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this category?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-theme-sm font-medium text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10 transition-colors">
                                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                Delete Category
                                            </button>
                                        </form>
                                    </x-assets.row-actions>
                                </td>
                            </tr>
                        @empty
                            <x-empty-state columns="6" title="No ticket categories yet"
                                description="Group similar support requests into a category."
                                action-label="Add Ticket Category" :action-href="route('admin.ticket-categories.create')" />
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination Footer --}}
            <x-common.table-pagination :paginator="$categories" :sizes="[10, 25, 50, 100]" />
        </div>
    </div>
@endsection
