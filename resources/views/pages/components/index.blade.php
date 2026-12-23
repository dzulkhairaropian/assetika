@extends('layouts.app', ['title' => 'Hardware Components'])

@section('content')
    @php
        $selectable = $components->getCollection()->whereNull('assigned_asset_id')->values()->modelKeys();
        $filters = [
            'status_id' => ['Status', $statuses],
            'category_id' => ['Category', $categories],
            'product_id' => ['Product', $products],
            'location_id' => ['Location', $locations],
        ];

    @endphp
    <div class="space-y-4" x-data="{ selected: [], ids: @js($selectable) }">
        <x-common.page-breadcrumb pageTitle="Hardware Components" />
        <p class="-mt-3 ui-muted">Track tagged components, their storage locations and the assets they are installed in.</p>
        @include('pages.components._feedback')

        <form action="{{ route('components.bulk-delete') }}" method="POST" x-show="selected.length" x-cloak
              @submit="if (!confirm('Permanently delete ' + selected.length + ' selected components and their custody history?')) $event.preventDefault()"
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
                    ['key' => null, 'label' => 'All Components', 'count' => $summary['total'], 'badge' => 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300'],
                    ['key' => 'today', 'label' => 'Added Today', 'count' => $summary['today'] ?? 0, 'badge' => 'bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400'],
                    ['key' => 'ready', 'label' => 'Ready','count' => $summary['ready'], 'badge' => 'bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-500'],
                    ['key' => 'installed', 'label' => 'Installed', 'count' => $summary['installed'], 'badge' => 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400'],
                    ['key' => 'service', 'label' => 'In Repair', 'count' => $summary['service'], 'badge' => 'bg-warning-50 text-warning-600 dark:bg-warning-500/15 dark:text-warning-500'],
                    ['key' => 'scrapped', 'label' => 'Scrapped / Broken','count' => $summary['scrapped'], 'badge' => 'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-500'],
                ];
            @endphp
            <x-assets.list-toolbar placeholder="Search tag, part, serial or host"
                :tabs="$tabs" :current="request('tab')" :sorts="['component_tag' => 'Tag & Component', 'category' => 'Category & Model', 'status' => 'Status']" :filter-keys="[...array_keys($filters), 'created_from', 'created_to']">
                <x-slot:actions>
                    <a href="{{ route('components.create') }}" class="asset-primary"><i data-lucide="plus" class="size-4" aria-hidden="true"></i>Add Component</a>
                </x-slot:actions>
                @foreach($filters as $name => [$caption, $options])
                    <x-form.searchable-select :name="$name" :label="$caption" :options="$options->map(fn($o) => ['id' => $o->id, 'text' => $o->name])->all()" :multiple="true" :selected="request($name)" :placeholder="'Select '.strtolower($caption)" input-class="asset-input" />
                @endforeach
                <label class="asset-field">Added from
                    <input type="date" name="created_from" value="{{ request('created_from') }}" class="asset-input">
                </label>
                <label class="asset-field">Added to
                    <input type="date" name="created_to" value="{{ request('created_to') }}" class="asset-input">
                </label>
            </x-assets.list-toolbar>

            <div class="overflow-x-auto">
                <label x-show="ids.length" x-cloak class="flex min-h-11 items-center gap-3 px-4 text-theme-sm font-medium text-gray-700 lg:hidden dark:text-gray-300">
                    <input type="checkbox" aria-label="Select all unassigned components on this page" class="size-4 cursor-pointer rounded accent-brand-600"
                                    :disabled="!ids.length" :checked="ids.length > 0 && selected.length === ids.length"
                                    x-effect="$el.indeterminate = selected.length > 0 && selected.length < ids.length"
                                    @change="selected = $el.checked ? ids.map(String) : []">
                    Select page
                </label>
                <table class="asset-grid ui-table ui-directory">
                    <thead>
                        <tr>
                            <th class="w-12 text-center" scope="col">
                                <input type="checkbox" aria-label="Select all unassigned components on this page" class="size-4 cursor-pointer rounded accent-brand-600"
                                    :disabled="!ids.length" :checked="ids.length > 0 && selected.length === ids.length"
                                    x-effect="$el.indeterminate = selected.length > 0 && selected.length < ids.length"
                                    @change="selected = $el.checked ? ids.map(String) : []">
                            </th>
                            <th scope="col"><x-common.sortable-header column="component_tag" label="Tag & Component" /></th>
                            <th scope="col"><x-common.sortable-header column="category" label="Category & Model" /></th>
                            <th scope="col"><x-common.sortable-header column="status" label="Status" /></th>
                            <th scope="col">Host Asset</th>
                            <th scope="col">Storage</th>
                            <th class="text-right" scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($components as $component)
                            @php $host = $component->assignedAsset; @endphp
                            <tr :aria-selected="selected.includes('{{ $component->id }}')">
                                <td class="asset-pick text-center">
                                    <input type="checkbox" x-model="selected" value="{{ $component->id }}" @disabled($component->assigned_asset_id)
                                           aria-label="Select {{ $component->component_tag }}" @if($component->assigned_asset_id) title="Detach before deleting" @endif
                                           class="size-4 cursor-pointer rounded accent-brand-600 disabled:cursor-not-allowed disabled:opacity-40">
                                </td>
                                <td class="asset-identity font-medium text-gray-900 dark:text-white/90">
                                    <a href="{{ route('components.show', $component) }}" class="font-mono font-semibold text-brand-600 hover:underline dark:text-brand-400">{{ $component->component_tag ?: $component->name }}</a>
                                    <p class="max-w-64 truncate font-medium" title="{{ $component->name }}">{{ $component->name }}</p>
                                    @if($component->serial)<p class="font-mono text-theme-xs text-gray-500 dark:text-gray-400">SN {{ $component->serial }}</p>@endif
                                </td>
                                <td data-label="Category & Model">
                                    {{ $component->category?->name ?? '—' }}
                                    <p class="max-w-52 truncate text-theme-xs text-gray-500 dark:text-gray-400" title="{{ $component->model_number }}">{{ $component->model_number ?: $component->manufacturer }}</p>
                                </td>
                                <td data-label="Status">@include('pages.components._badge')</td>
                                <td data-label="Host Asset">
                                    @if($host)
                                        <a href="{{ route('assets.show', $host) }}" class="font-mono font-semibold text-brand-600 hover:underline dark:text-brand-400">{{ $host->asset_tag }}</a>
                                        <p class="text-theme-xs text-gray-500 dark:text-gray-400">{{ $host->assignedToUser?->name ?? $host->device_name ?? $host->product?->name }}</p>
                                    @else
                                        {{ $component->assigned_asset_id ? 'Host unavailable' : '—' }}
                                    @endif
                                </td>
                                <td data-label="Storage">{{ $component->location?->name ?? '—' }}</td>
                                <td class="asset-wide ui-directory-actions">
                                    <div class="flex items-center justify-end gap-1">
                                        @if($host || $component->canInstall())
                                            <a href="{{ route('components.show', $component) }}#assignment"
                                               class="rounded-lg px-2.5 py-1.5 font-semibold {{ $host ? 'border border-gray-200 text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800' : 'bg-brand-600 text-white hover:bg-brand-700' }}">
                                                {{ $host ? 'Detach' : 'Install' }}
                                            </a>
                                        @endif
                                        @include('pages.components._actions')
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <x-empty-state columns="7" title="No components yet"
                                description="Track individual parts and the assets where they are installed."
                                action-label="Add Component" :action-href="route('components.create')"
                                secondary-label="Import CSV" :secondary-href="route('import.index')" />
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-common.table-pagination :paginator="$components" />
        </div>
    </div>
@endsection
