@extends('layouts.app')

@section('content')
<div class="space-y-4">
    <x-common.page-breadcrumb pageTitle="Customer Placements" :items="[['label' => 'IT Assets', 'url' => route('assets.index')], ['label' => 'Customer Placements']]" />
    @include('pages.assets.partials.section-nav')
    @include('pages.placements.feedback')
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        <div class="flex flex-wrap items-center justify-between gap-3 p-4">
            <nav aria-label="Placement status" class="flex max-w-full gap-1 overflow-x-auto rounded-lg bg-gray-100 p-1 dark:bg-gray-950">
                @foreach($tabs as $key => $label)
                    <a href="{{ route('placements.index', ['tab' => $key] + request()->except(['tab','page'])) }}"
                        @if($tab === $key) aria-current="page" @endif
                        class="flex shrink-0 items-center gap-2 rounded-md px-3 py-2 text-xs font-semibold {{ $tab === $key ? 'bg-white text-gray-900 shadow-xs dark:bg-gray-800 dark:text-white' : 'text-gray-600 hover:text-brand-600 dark:text-gray-400' }}">
                        {{ $label }} <span class="tabular-nums {{ $key === 'overdue' && $counts[$key] ? 'text-error-600 dark:text-error-400' : '' }}">{{ $counts[$key] }}</span>
                    </a>
                @endforeach
            </nav>
            <div class="flex flex-wrap gap-2">
                <a class="placement-action" href="{{ route('customers.index') }}">Customers &amp; Sites</a>
                <a class="placement-primary" href="{{ route('placements.create') }}"><i data-lucide="plus" class="size-4"></i>New Placement</a>
            </div>
            <form class="flex w-full flex-wrap items-center gap-2" method="GET">
                @foreach(request()->only(['tab', 'per_page', 'asset_id', 'site_id']) as $name => $value)
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endforeach
                <input type="search" name="search" value="{{ request('search') }}" aria-label="Search placements" placeholder="Asset, customer, site, PIC or document" class="placement-input max-w-sm">
                <button class="placement-action">Search</button>
                @if(request()->hasAny(['search','site_id','asset_id']))
                    <a class="placement-link" href="{{ route('placements.index') }}">Clear filters</a>
                @endif
                <span class="text-xs text-gray-500 sm:ml-auto dark:text-gray-400">Due Soon includes the next {{ App\Models\AssetPlacement::DUE_DAYS }} days.</span>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs whitespace-nowrap text-gray-700 dark:text-gray-300">
                <thead class="border-y border-gray-200 bg-gray-50 dark:border-gray-800 dark:bg-gray-950">
                    <tr>
                        @foreach(['Asset / Handover', 'Customer / Site', 'Internal PIC', 'Placed', 'Expected Return', 'Status', 'Documents'] as $heading)
                            <th scope="col" class="px-4 py-3 font-semibold">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($placements as $p)
                        <tr class="hover:bg-gray-50 dark:hover:bg-white/5">
                            <td class="px-4 py-3">
                                <a class="placement-link" href="{{ route('placements.show', $p) }}">{{ $p->handover_snapshot['tag'] }}</a>
                                <div class="mt-1 text-[11px]">{{ $p->handover_number }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <strong>{{ $p->site->customer->name }}</strong>
                                <div class="mt-1">{{ $p->site->name }} &middot; {{ App\Models\AssetPlacement::PURPOSES[$p->purpose] }}</div>
                            </td>
                            <td class="px-4 py-3">{{ $p->internalPic->name }}</td>
                            <td class="px-4 py-3">{{ $p->placed_at->format('d M Y') }}</td>
                            <td class="px-4 py-3">{{ $p->expected_return_date?->format('d M Y') ?? 'Open-ended' }}</td>
                            <td class="px-4 py-3">
                                <x-ui.badge size="sm" :color="match($p->state) { 'Overdue' => 'error', 'Due Soon' => 'warning', 'Active' => 'success', default => 'gray' }">{{ $p->state }}</x-ui.badge>
                                @if($p->returned_at)<div class="mt-1">{{ $p->returned_at->format('d M Y') }}</div>@endif
                            </td>
                            <td class="px-4 py-3">
                                <a class="placement-link" href="{{ route('placements.document', [$p, 'handover']) }}">HANDOVER</a>
                                <a class="placement-link ml-3" href="{{ route('placements.show', $p) }}">Details &rarr;</a>
                                <div class="mt-1 text-[11px]">{{ $p->signed_path ? 'Signed copy on file' : 'Awaiting signature' }}</div>
                            </td>
                        </tr>
                    @empty
                        <x-empty-state columns="7" variant="activity" title="No matching placements" description="Check your filters or place a ready asset at a customer site." />
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-common.table-pagination :paginator="$placements" :sizes="[10,25,50,100]" />
    </div>
</div>
@endsection
