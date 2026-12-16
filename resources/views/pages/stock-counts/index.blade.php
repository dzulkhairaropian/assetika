@extends('layouts.app')

@section('content')
    @php
        $selectable = $stockCounts->getCollection()->modelKeys();
    @endphp
    <div class="space-y-4" x-data="{ selected: [], ids: @js($selectable) }">
        <x-common.page-breadcrumb pageTitle="Stock Audit" />
        <p class="-mt-3 text-xs text-gray-500 dark:text-gray-400">Track physical inventory checks. Flagged totals include missing, damaged and transferred assets.</p>
        @include('pages.stock-counts._feedback')

        <form action="{{ route('stock-counts.bulk-delete') }}" method="POST" x-show="selected.length" x-cloak
              @submit="if (!confirm('Permanently delete ' + selected.length + ' selected audits and their verification records?')) $event.preventDefault()"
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
                        ['key' => null,        'label' => 'All Audits',  'count' => $summary['total'],     'icon' => 'layers',       'badge' => 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300'],
                        ['key' => 'today',     'label' => 'Added Today',     'count' => $summary['today'] ?? 0,'icon' => 'calendar',     'badge' => 'bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400'],
                    ];
                    foreach (\App\Models\StockCount::STATUSES as $key => $label) {
                        $tabs[] = ['key' => $key, 'label' => $label, 'count' => $summary[$key] ?? 0,
                            'icon' => ['draft' => 'file', 'in_progress' => 'clock', 'completed' => 'circle-check'][$key],
                            'badge' => 'bg-white text-gray-700 dark:bg-gray-800 dark:text-gray-300'];
                    }
                @endphp
                <nav aria-label="Audit filters" class="inline-flex max-w-full overflow-x-auto rounded-lg bg-gray-100 p-1 dark:bg-gray-950 [&::-webkit-scrollbar]:h-1.5 [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-gray-200 dark:[&::-webkit-scrollbar-thumb]:bg-gray-700 [&::-webkit-scrollbar-track]:bg-transparent">
                    @foreach($tabs as $tab)
                        @php
                            $isActive = $currentTab === $tab['key'];
                            $tabUrl = route('stock-counts.index', $tab['key'] ? array_merge($tabFilters, ['tab' => $tab['key']]) : $tabFilters);
                        @endphp
                        <a href="{{ $tabUrl }}" @if($isActive) aria-current="page" @endif
                           class="inline-flex shrink-0 items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium transition-all duration-150 {{ $isActive ? 'bg-white text-gray-900 shadow-sm dark:bg-gray-800 dark:text-white font-semibold' : 'bg-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200' }}">
                            <i data-lucide="{{ $tab['icon'] }}" class="w-3.5 h-3.5"></i>
                            {{ $tab['label'] }}
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $tab['badge'] }}">{{ number_format($tab['count']) }}</span>
                        </a>
                    @endforeach
                </nav>
                <form action="{{ route('stock-counts.index') }}" method="GET">
                    @foreach(['tab', 'sort_by', 'sort_dir', 'per_page'] as $param)
                        @if(request()->filled($param))<input type="hidden" name="{{ $param }}" value="{{ request($param) }}">@endif
                    @endforeach
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="relative min-w-44 flex-1 sm:max-w-72">
                            <input type="search" name="search" value="{{ request('search') }}" aria-label="Search audits" placeholder="Audit, location or owner" class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 pl-8 pr-2 text-xs text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/15 dark:border-gray-700 dark:bg-gray-950 dark:text-white">
                            <button type="submit" aria-label="Search" class="absolute inset-y-0 left-0 grid w-8 place-items-center text-gray-500"><i data-lucide="search" class="size-3.5"></i></button>
                        </div>
                        @if(request()->filled('search'))
                            <a href="{{ route('stock-counts.index', request()->only('tab', 'per_page', 'sort_by', 'sort_dir')) }}" class="text-xs font-medium text-brand-600 dark:text-brand-400">Clear</a>
                        @endif
                        <a href="{{ route('stock-counts.create') }}" class="sm:ml-auto inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50"><i data-lucide="plus" class="size-3.5"></i>Create Audit</a>
                    </div>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full whitespace-nowrap text-left text-xs text-gray-800 dark:text-gray-200">
                    <thead class="border-y border-gray-100 bg-gray-50 text-left text-xs font-medium text-gray-600 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-300">
                        <tr class="[&>th]:px-4 [&>th]:py-3 [&>th]:font-medium">
                            <th class="w-10">
                                <input type="checkbox" aria-label="Select all audits on this page" class="size-4 cursor-pointer rounded accent-brand-600"
                                    :disabled="!ids.length" :checked="ids.length > 0 && selected.length === ids.length"
                                    x-effect="$el.indeterminate = selected.length > 0 && selected.length < ids.length"
                                    @change="selected = $el.checked ? ids.map(String) : []">
                            </th>
                            <th><x-common.sortable-header column="name" label="Audit Name" /></th>
                            <th>Location</th>
                            <th><x-common.sortable-header column="start_date" label="Start Date" /></th>
                            <th><x-common.sortable-header column="status" label="Status" /></th>
                            <th>Verified</th>
                            <th class="text-center">Flagged</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($stockCounts as $stockCount)
                            <tr class="hover:bg-gray-50 dark:hover:bg-white/[0.03] [&>td]:px-4 [&>td]:py-2.5">
                                <td><input type="checkbox" x-model="selected" value="{{ $stockCount->id }}" aria-label="Select {{ $stockCount->name }}" class="size-4 cursor-pointer rounded accent-brand-600"></td>
                                <td class="min-w-44 max-w-xs whitespace-normal">
                                    <a href="{{ route('stock-counts.show', $stockCount) }}" class="font-semibold break-words text-brand-600 hover:underline dark:text-brand-400">{{ $stockCount->name }}</a>
                                    <p class="mt-0.5 truncate text-gray-500 dark:text-gray-400">{{ $stockCount->createdBy?->name }}</p>
                                </td>
                                <td>{{ $stockCount->location?->name ?? 'All Locations' }}</td>
                                <td>{{ $stockCount->start_date->format('d M Y') }}</td>
                                <td>@include('pages.stock-counts._status')</td>
                                <td>@include('pages.stock-counts._progress')</td>
                                <td class="text-center tabular-nums">
                                    <span @class(['font-semibold text-amber-800 dark:text-amber-300' => $stockCount->flagged_count])>{{ $stockCount->flagged_count }}</span>
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        @if(! $stockCount->isComplete() && ! $stockCount->items_count)
                                            <a href="{{ route('stock-counts.add-assets', $stockCount) }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">Add Assets</a>
                                        @else
                                            <a href="{{ route('stock-counts.show', $stockCount) }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">{{ $stockCount->isComplete() ? 'Results' : 'Review' }}</a>
                                        @endif
                                        @include('pages.stock-counts._actions')
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <x-empty-state columns="8" title="No audits yet"
                                description="Create an audit to compare inventory with physical stock."
                                action-label="Create Audit" :action-href="route('stock-counts.create')" />
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-common.table-pagination :paginator="$stockCounts" />
        </div>
    </div>
@endsection
