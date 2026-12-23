@extends('layouts.app', ['title' => 'GA Asset Categories'])

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="GA Asset Categories" />

        <p class="-mt-3 ui-muted">
            Manage General Affairs physical asset categories, depreciation methods, and useful lifecycles.
        </p>

        @if(session('success'))
            <x-ui.alert variant="success" message="{{ session('success') }}" />
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" message="{{ session('error') }}" />
        @endif

        {{-- Main Table Container (Exact Asset Index Layout) --}}
        <div class="asset-surface">
            <x-assets.list-toolbar placeholder="Search categories, prefix">
                <x-slot:actions>
                    <a href="{{ route('ga-categories.create') }}" class="asset-primary"><i data-lucide="plus" class="size-4" aria-hidden="true"></i>Add Category</a>
                </x-slot:actions>
                <x-slot:summary><span class="ui-meta tabular-nums max-sm:hidden">{{ number_format($categories->total()) }} {{ Str::plural('record', $categories->total()) }}</span></x-slot:summary>
            </x-assets.list-toolbar>

            <div class="min-w-0 lg:overflow-x-auto">
                <table class="asset-grid ui-table ui-directory">
                    <thead>
                        <tr>
                            <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Category Name</th>
                            <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Prefix Code</th>
                            <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Depreciation Method</th>
                            <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Useful Life</th>
                            <th class="text-end font-medium text-gray-500 dark:text-gray-400" scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($categories as $category)
                            <tr class="hover:bg-gray-50/80 dark:hover:bg-white/[0.02] transition-colors duration-150">
                                <td class="asset-identity font-medium text-gray-900 dark:text-white/90 dark:text-white">
                                    {{ $category->name }}
                                </td>
                                <td data-label="Prefix Code">
                                    <span class="rounded-md bg-gray-100 px-2 py-0.5 font-mono text-theme-xs font-semibold uppercase text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                        {{ $category->code_prefix }}
                                    </span>
                                </td>
                                <td data-label="Depreciation Method">
                                    <span class="inline-flex items-center rounded-full bg-brand-50 px-2.5 py-0.5 text-theme-xs font-semibold text-brand-700 dark:bg-brand-500/10 dark:text-brand-400">
                                        {{ match ($category->depreciation_method) {
                                            'straight_line' => 'Straight Line',
                                            'double_declining' => 'Double Declining Balance',
                                            'sum_of_years_digits' => 'Sum of Years Digits',
                                            default => $category->depreciation_method
                                        } }}
                                    </span>
                                </td>
                                <td class="font-mono text-gray-700 dark:text-gray-300" data-label="Useful Life">
                                    {{ $category->useful_life_years }} Years
                                </td>
                                <td class="asset-wide ui-directory-actions text-end">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('ga-categories.edit', $category) }}"
                                           class="inline-flex items-center justify-center h-7 w-7 rounded-lg border border-gray-200 bg-white text-gray-500 shadow-xs hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-400 transition"
                                           title="Edit Category">
                                            <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <x-empty-state columns="5" title="No GA categories yet"
                                description="Create a category to organize General Affairs assets."
                                action-label="Add Category" :action-href="route('ga-categories.create')" />
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination Footer --}}
            <x-common.table-pagination :paginator="$categories" :sizes="[10, 25, 50, 100]" />
        </div>
    </div>
@endsection
