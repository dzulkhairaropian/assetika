@extends('layouts.app')

@section('content')
    @php
        $selectable = $components->getCollection()->whereNull('assigned_asset_id')->values()->modelKeys();
        $filters = [
            'status_id' => ['Status', $statuses],
            'category_id' => ['Category', $categories],
            'product_id' => ['Product', $products],
            'location_id' => ['Location', $locations],
        ];
        $filterCount = count(array_filter(request()->only([...array_keys($filters), 'created_from', 'created_to'])));
    @endphp
    <div class="space-y-4" x-data="{ selected: [], ids: @js($selectable) }">
        <x-common.page-breadcrumb pageTitle="Hardware Components" />
        <p class="-mt-3 text-xs text-gray-500 dark:text-gray-400">Track tagged components, their storage locations and the assets they are installed in.</p>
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

        <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="space-y-3 p-4">
                @php
                    $currentTab = request('tab');
                    $tabFilters = request()->except(['page', 'tab']);
                    $tabs = [
                        ['key' => null,        'label' => 'All Components',  'count' => $summary['total'],     'icon' => 'layers',       'badge' => 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300'],
                        ['key' => 'today',     'label' => 'Added Today',     'count' => $summary['today'] ?? 0,'icon' => 'calendar',     'badge' => 'bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400'],
                        ['key' => 'ready',     'label' => 'Ready','count' => $summary['ready'],     'icon' => 'circle-check', 'badge' => 'bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-500'],
                        ['key' => 'installed', 'label' => 'Installed',       'count' => $summary['installed'], 'icon' => 'cpu',          'badge' => 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400'],
                        ['key' => 'service',   'label' => 'In Repair',       'count' => $summary['service'],   'icon' => 'wrench',       'badge' => 'bg-warning-50 text-warning-600 dark:bg-warning-500/15 dark:text-warning-500'],
                        ['key' => 'scrapped',  'label' => 'Scrapped / Broken','count' => $summary['scrapped'],  'icon' => 'trash-2',      'badge' => 'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-500'],
                    ];
                @endphp
                <nav aria-label="Component filters" class="inline-flex max-w-full overflow-x-auto rounded-lg bg-gray-100 p-1 dark:bg-gray-950 [&::-webkit-scrollbar]:h-1.5 [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-gray-200 dark:[&::-webkit-scrollbar-thumb]:bg-gray-700 [&::-webkit-scrollbar-track]:bg-transparent">
                    @foreach($tabs as $tab)
                        @php
                            $isActive = $currentTab === $tab['key'];
                            $tabUrl = route('components.index', $tab['key'] ? array_merge($tabFilters, ['tab' => $tab['key']]) : $tabFilters);
                        @endphp
                        <a href="{{ $tabUrl }}" @if($isActive) aria-current="page" @endif
                           class="inline-flex shrink-0 items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium transition-all duration-150 {{ $isActive ? 'bg-white text-gray-900 shadow-sm dark:bg-gray-800 dark:text-white font-semibold' : 'bg-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200' }}">
                            <i data-lucide="{{ $tab['icon'] }}" class="w-3.5 h-3.5"></i>
                            {{ $tab['label'] }}
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $tab['badge'] }}">{{ number_format($tab['count']) }}</span>
                        </a>
                    @endforeach
                </nav>
                <form action="{{ route('components.index') }}" method="GET" class="space-y-3" x-data="{ open: false }"
                      @keydown.escape="if (open) { open = false; $refs.toggle.focus() }">
                    @foreach(['tab', 'sort_by', 'sort_dir', 'per_page'] as $param)
                        @if(request()->filled($param))<input type="hidden" name="{{ $param }}" value="{{ request($param) }}">@endif
                    @endforeach
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="relative min-w-44 flex-1 sm:max-w-72">
                            <input type="search" name="search" value="{{ request('search') }}" aria-label="Search components" placeholder="Search tag, part, serial or host" class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 pl-8 pr-2 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">
                            <button type="submit" aria-label="Search" class="absolute inset-y-0 left-0 grid w-8 place-items-center text-gray-500"><i data-lucide="search" class="size-3.5"></i></button>
                        </div>
                        <button type="button" x-ref="toggle" @click="open = !open" :aria-expanded="open" aria-controls="component-filters" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">
                            <i data-lucide="sliders-horizontal" class="size-3.5"></i>Filters @if($filterCount)({{ $filterCount }})@endif
                        </button>
                        @if($filterCount || request()->filled('search'))
                            <a href="{{ route('components.index', request()->only('tab', 'per_page', 'sort_by', 'sort_dir')) }}" class="text-xs font-medium text-brand-600 dark:text-brand-400">Clear</a>
                        @endif
                        <a href="{{ route('components.create') }}" class="sm:ml-auto inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50"><i data-lucide="plus" class="size-3.5"></i>Add Component</a>
                    </div>
                    <div id="component-filters" x-show="open" x-cloak class="grid items-end gap-3 border-t border-gray-100 pt-3 sm:grid-cols-2 xl:grid-cols-4 dark:border-gray-800">
                        @foreach($filters as $name => [$caption, $options])
                            <x-form.searchable-select :name="$name" :label="$caption" :options="$options->map(fn($o) => ['id' => $o->id, 'text' => $o->name])->all()" :multiple="true" :selected="request($name)" :placeholder="'Select '.strtolower($caption)" />
                        @endforeach
                        <label class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">Created From
                            <input type="date" name="created_from" value="{{ request('created_from') }}" class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">
                        </label>
                        <label class="block space-y-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">Created To
                            <input type="date" name="created_to" value="{{ request('created_to') }}" class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">
                        </label>
                        <button type="submit" class="justify-self-start inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50">Apply Filters</button>
                    </div>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full whitespace-nowrap text-left text-xs text-gray-800 dark:text-gray-200">
                    <thead class="border-y border-gray-100 bg-gray-50 text-left text-xs font-medium text-gray-600 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-300">
                        <tr class="[&>th]:px-4 [&>th]:py-3 [&>th]:font-medium">
                            <th class="w-10">
                                <input type="checkbox" aria-label="Select all unassigned components on this page" class="size-4 cursor-pointer rounded accent-brand-600"
                                    :disabled="!ids.length" :checked="ids.length > 0 && selected.length === ids.length"
                                    x-effect="$el.indeterminate = selected.length > 0 && selected.length < ids.length"
                                    @change="selected = $el.checked ? ids.map(String) : []">
                            </th>
                            <th><x-common.sortable-header column="component_tag" label="Tag & Component" /></th>
                            <th><x-common.sortable-header column="category" label="Category & Model" /></th>
                            <th><x-common.sortable-header column="status" label="Status" /></th>
                            <th>Host Asset</th>
                            <th>Storage</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($components as $component)
                            @php $host = $component->assignedAsset; @endphp
                            <tr class="hover:bg-gray-50 dark:hover:bg-white/[0.03] [&>td]:px-4 [&>td]:py-2.5">
                                <td>
                                    <input type="checkbox" x-model="selected" value="{{ $component->id }}" @disabled($component->assigned_asset_id)
                                           aria-label="Select {{ $component->component_tag }}" @if($component->assigned_asset_id) title="Detach before deleting" @endif
                                           class="size-4 cursor-pointer rounded accent-brand-600 disabled:cursor-not-allowed disabled:opacity-40">
                                </td>
                                <td>
                                    <a href="{{ route('components.show', $component) }}" class="font-mono font-semibold text-brand-600 hover:underline dark:text-brand-400">{{ $component->component_tag ?: $component->name }}</a>
                                    <p class="max-w-64 truncate font-medium" title="{{ $component->name }}">{{ $component->name }}</p>
                                    @if($component->serial)<p class="font-mono text-[11px] text-gray-500 dark:text-gray-400">SN {{ $component->serial }}</p>@endif
                                </td>
                                <td>
                                    {{ $component->category?->name ?? '—' }}
                                    <p class="max-w-52 truncate text-[11px] text-gray-500 dark:text-gray-400" title="{{ $component->model_number }}">{{ $component->model_number ?: $component->manufacturer }}</p>
                                </td>
                                <td>@include('pages.components._badge')</td>
                                <td>
                                    @if($host)
                                        <a href="{{ route('assets.show', $host) }}" class="font-mono font-semibold text-brand-600 hover:underline dark:text-brand-400">{{ $host->asset_tag }}</a>
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400">{{ $host->assignedToUser?->name ?? $host->device_name ?? $host->product?->name }}</p>
                                    @else
                                        {{ $component->assigned_asset_id ? 'Host unavailable' : '—' }}
                                    @endif
                                </td>
                                <td>{{ $component->location?->name ?? '—' }}</td>
                                <td>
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
