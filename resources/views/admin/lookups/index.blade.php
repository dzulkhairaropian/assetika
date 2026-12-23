@extends('layouts.app')

@section('content')
    <div class="space-y-4" x-data="{
        selectedItems: [],
        selectAll: false,
        bulkEditModalOpen: false,
        toggleAll() {
            this.selectAll = !this.selectAll;
            if (this.selectAll) {
                this.selectedItems = Array.from(document.querySelectorAll('.item-checkbox')).map(el => parseInt(el.dataset.id));
            } else {
                this.selectedItems = [];
            }
        },
        toggleItem(id) {
            const index = this.selectedItems.indexOf(id);
            if (index > -1) {
                this.selectedItems.splice(index, 1);
            } else {
                this.selectedItems.push(id);
            }
            this.selectAll = this.selectedItems.length === document.querySelectorAll('.item-checkbox').length;
        }
    }">
        <x-common.page-breadcrumb pageTitle="{{ Str::plural($title) }}" />

        <p class="-mt-3 ui-muted">
            Manage ticket-related lookups: Priorities, Statuses, Types, SLA Statuses, Sources, and Labels.
        </p>

        @if(session('success'))
            <x-ui.alert variant="success" message="{{ session('success') }}" />
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" message="{{ session('error') }}" />
        @endif

        <form id="bulkDeleteForm" action="{{ route($viewName.'.bulk-delete') }}" method="POST" class="hidden">
            @csrf
            <template x-for="id in selectedItems" :key="id">
                <input type="hidden" name="ids[]" :value="id">
            </template>
        </form>

        <div x-show="selectedItems.length > 0"
            x-transition
            class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-brand-100 bg-brand-50/50 p-3 dark:border-brand-900/30 dark:bg-brand-500/10"
            style="display: none;">
            <div class="flex items-center gap-2">
                <i data-lucide="info" class="w-4 h-4 text-brand-500"></i>
                <span class="text-xs font-semibold text-brand-700 dark:text-brand-400">
                    <span x-text="selectedItems.length"></span> {{ Str::plural($title) }} selected.
                </span>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" @click="bulkEditModalOpen = true"
                    class="asset-primary">
                    <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                    Bulk Edit (Change Selected)
                </button>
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
                    ['key' => null, 'label' => 'All', 'count' => $counts['total'] ?? $items->total(), 'badge' => 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300'],
                    ['key' => '1', 'label' => 'Active', 'count' => $counts['active'] ?? 0, 'badge' => 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-300'],
                    ['key' => '0', 'label' => 'Inactive', 'count' => $counts['inactive'] ?? 0, 'badge' => 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-300'],
                ];
            @endphp
            <x-assets.list-toolbar placeholder="Search {{ Str::plural($title) }}"
                :tabs="$tabs" parameter="is_active" :current="request('is_active')" :selectable="$items->isNotEmpty()">
                <x-slot:actions>
                    <a href="{{ route($viewName.'.create') }}" class="asset-primary"><i data-lucide="plus" class="size-4" aria-hidden="true"></i>Add {{ $title }}</a>
                </x-slot:actions>
            </x-assets.list-toolbar>

            <div class="min-w-0 lg:overflow-x-auto">
                <table class="asset-grid ui-table ui-directory">
                    <thead>
                        <tr>
                            <th class="w-12 text-center" scope="col"><input type="checkbox" :checked="selectAll" @change="toggleAll()" aria-label="Select page" class="asset-select" @disabled($items->isEmpty())></th>
                            <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">{{ $title }} Name</th>
                            <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Code</th>
                            <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Color</th>
                            <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Sort</th>
                            <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Active</th>
                            <th class="text-end font-medium text-gray-500 dark:text-gray-400" scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($items as $item)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition" :aria-selected="selectedItems.includes({{ $item->id }})">
                                <td class="asset-pick text-center"><input type="checkbox" :checked="selectedItems.includes({{ $item->id }})" @click="toggleItem({{ $item->id }})" class="item-checkbox asset-select" data-id="{{ $item->id }}" aria-label="Select record {{ $item->id }}"></td>
                                <td class="asset-identity font-medium text-gray-900 dark:text-white/90">
                                    <div class="flex flex-col gap-0.5">
                                        <x-ui.badge :color="$item->color ?? 'gray'" variant="light" size="sm" :featherIcon="$item->icon">
                                            {{ $item->name }}
                                        </x-ui.badge>
                                        @if($item->description)
                                            <span class="text-theme-xs text-gray-400 mt-0.5">{{ Str::limit($item->description, 60) }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td data-label="Code">
                                    <code class="rounded bg-gray-100 px-2 py-0.5 text-xs font-mono font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ $item->code }}</code>
                                </td>
                                <td data-label="Color">
                                    @if($item->color)
                                        <div class="flex items-center gap-1.5">
                                            <span class="inline-flex h-5 w-5 items-center justify-center rounded-full border border-gray-200 dark:border-gray-700" style="background-color: {{ $item->color }}">
                                                @if($item->icon)
                                                    <i data-lucide="{{ $item->icon }}" class="w-3 h-3 text-white"></i>
                                                @endif
                                            </span>
                                            <span class="text-xs text-gray-600 dark:text-gray-400 font-mono">{{ $item->color }}</span>
                                        </div>
                                    @else
                                        <span class="text-xs text-gray-400">-</span>
                                    @endif
                                </td>
                                <td data-label="Sort">
                                    <span class="text-xs text-gray-600 dark:text-gray-400 font-medium">{{ $item->sort_order }}</span>
                                </td>
                                <td data-label="Active">
                                    <x-ui.badge :color="$item->is_active ? 'success' : 'secondary'" variant="light" size="sm">
                                        {{ $item->is_active ? 'Active' : 'Inactive' }}
                                    </x-ui.badge>
                                </td>
                                <td class="asset-wide ui-directory-actions text-end">
                                    <div class="flex items-center justify-end gap-2 text-gray-500">
                                        <a href="{{ route($viewName.'.show', $item) }}" class="hover:text-brand-600 transition" title="View Details">
                                            <i data-lucide="eye" class="w-4 h-4"></i>
                                        </a>
                                        <a href="{{ route($viewName.'.edit', $item) }}" class="hover:text-brand-600 transition" title="Edit">
                                            <i data-lucide="edit-3" class="w-4 h-4"></i>
                                        </a>
                                        <form action="{{ route($viewName.'.destroy', $item) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this {{ $title }}?')" class="inline-flex">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="hover:text-red-600 transition" title="Delete {{ $title }}">
                                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <x-empty-state columns="7" title="No {{ Str::plural($title) }} yet"
                                description="Add an entry to make it available in related forms."
                                action-label="Add {{ $title }}" :action-href="route($viewName.'.create')" />
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-common.table-pagination :paginator="$items" />
        </div>

        <!-- Bulk Edit Modal -->
        <div x-show="bulkEditModalOpen" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 backdrop-blur-sm p-4">
            <div @click.away="bulkEditModalOpen = false" class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6 shadow-xl dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between border-b border-gray-100 pb-4 dark:border-gray-800">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-500 dark:bg-brand-500/10">
                            <i data-lucide="edit-3" class="h-5 w-5"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">Bulk Edit {{ Str::plural($title) }}</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Update <strong x-text="selectedItems.length"></strong> selected items</p>
                        </div>
                    </div>
                    <button type="button" @click="bulkEditModalOpen = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <i data-lucide="x" class="h-5 w-5"></i>
                    </button>
                </div>

                <form action="{{ route($viewName.'.bulk-edit') }}" method="POST" class="mt-4 space-y-4">
                    @csrf
                    <template x-for="id in selectedItems" :key="id">
                        <input type="hidden" name="ids[]" :value="id">
                    </template>

                    <div>
                        <label for="is_active" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">
                            Active Status (Optional)
                        </label>
                        <select id="is_active" name="is_active"
                            class="asset-input">
                            <option value="">-- Keep Current Status --</option>
                            <option value="1">Set Active</option>
                            <option value="0">Set Inactive</option>
                        </select>
                    </div>

                    <div>
                        <label for="color" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">
                            Change Color / Hex (Optional)
                        </label>
                        <input id="color" type="text" name="color" placeholder="e.g. #10b981 or primary"
                            class="asset-input" />
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-gray-100 pt-4 dark:border-gray-800">
                        <button type="button" @click="bulkEditModalOpen = false" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-300 transition">
                            Cancel
                        </button>
                        <button type="submit" class="rounded-lg bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 transition">
                            Apply Bulk Update
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
