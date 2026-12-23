@extends('layouts.app', ['title' => 'GA Asset Subcategories'])

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="GA Asset Subcategories" />

        <p class="-mt-3 ui-muted">
            Manage General Affairs asset subcategories.
        </p>

        @if(session('success'))
            <x-ui.alert variant="success" message="{{ session('success') }}" />
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" message="{{ session('error') }}" />
        @endif

        <div class="asset-surface">
            <x-assets.list-toolbar placeholder="Search subcategories"
                :filter-keys="['category_id']">
                <x-slot:actions>
                    <a href="{{ route('ga-subcategories.create') }}" class="asset-primary"><i data-lucide="plus" class="size-4" aria-hidden="true"></i>Add Subcategory</a>
                </x-slot:actions>
                <x-slot:summary><span class="ui-meta tabular-nums max-sm:hidden">{{ number_format($subcategories->total()) }} {{ Str::plural('record', $subcategories->total()) }}</span></x-slot:summary>
                <label class="asset-field">Category
                    <select name="category_id" class="asset-input">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </label>
            </x-assets.list-toolbar>

            <div class="min-w-0 lg:overflow-x-auto">
                <table class="asset-grid ui-table ui-directory">
                    <thead>
                        <tr>
                            <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Subcategory Name</th>
                            <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Parent Category</th>
                            <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Assets Count</th>
                            <th class="text-end font-medium text-gray-500 dark:text-gray-400" scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($subcategories as $sub)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition">
                                <td class="asset-identity font-medium text-gray-900 dark:text-white/90 dark:text-white">
                                    {{ $sub->name }}
                                </td>
                                <td class="text-gray-600 dark:text-gray-400" data-label="Parent Category">
                                    <span class="inline-flex items-center rounded-md bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
                                        {{ $sub->category->name ?? '-' }}
                                    </span>
                                </td>
                                <td class="text-gray-600 dark:text-gray-400" data-label="Assets Count">
                                    {{ $sub->assets()->count() }} items
                                </td>
                                <td class="asset-row-menu text-end">
                                    <x-assets.row-actions :tag="$sub->name ?? $sub->id">
                                        <a href="{{ route('ga-subcategories.edit', $sub) }}" class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-theme-sm font-medium text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-white/[0.03] transition-colors">
                                            <i data-lucide="edit-3" class="w-3.5 h-3.5 text-gray-400"></i>
                                            Edit
                                        </a>

                                        <div class="my-1 border-t border-gray-100 dark:border-gray-800"></div>

                                        <form action="{{ route('ga-subcategories.destroy', $sub) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this subcategory?')">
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
                            <x-empty-state columns="4" title="No GA subcategories yet"
                                description="Group similar assets within a GA category."
                                action-label="Add Subcategory" :action-href="route('ga-subcategories.create')" />
                        @endforelse
                    </tbody>
                </table>
            </div>

            <x-common.table-pagination :paginator="$subcategories" :sizes="[10, 25, 50, 100]" />
        </div>
    </div>
@endsection
