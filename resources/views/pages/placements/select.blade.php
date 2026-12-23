@extends('layouts.app', ['title' => 'New Placement'])

@section('content')
<div class="space-y-4">
    <x-common.page-breadcrumb pageTitle="New Placement" :items="[['label' => 'Customer Placements', 'url' => route('placements.index')]]" />
    <div class="-mt-3 flex flex-wrap items-center justify-between gap-2">
        <p class="text-xs text-gray-600 dark:text-gray-400">Select an available asset, enter the site contact, then choose the requester and logistics handover participants.</p>
        <a class="placement-link inline-flex items-center gap-1.5" href="{{ route('placements.index') }}">
            <i data-lucide="arrow-left" class="size-3.5"></i>Back to Placements
        </a>
    </div>
    @include('pages.placements.feedback')
    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        <div class="space-y-3 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Available IT assets</h2>
                    <x-ui.badge color="success" size="sm">{{ number_format($assets->total()) }} available</x-ui.badge>
                </div>
                <a class="placement-link inline-flex items-center gap-1" href="{{ route('assets.index') }}">View inventory <i data-lucide="arrow-up-right" class="size-3.5"></i></a>
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400">Only ready units without an assignment, open repair, pending transfer or manual replacement request are shown.</p>
            <form class="flex flex-wrap items-center gap-2" method="GET" action="{{ route('placements.create') }}" role="search">
                <label class="relative min-w-0 grow basis-full lg:basis-64">
                    <span class="sr-only">Search available assets</span>
                    <i data-lucide="search" class="pointer-events-none absolute top-3 left-3 size-4 text-gray-400"></i>
                    <input name="search" type="search" value="{{ request('search') }}" class="placement-input pl-9" placeholder="Asset tag, device, serial number or model">
                </label>
                @if($companies->count() > 1 || request()->filled('company_id'))
                    <select class="placement-input w-auto min-w-0 max-w-full flex-1 lg:max-w-56" name="company_id" aria-label="Operating company">
                        <option value="">All companies</option>
                        @foreach($companies as $company)
                            <option value="{{ $company->id }}" @selected(request('company_id') == $company->id)>{{ $company->name }}</option>
                        @endforeach
                    </select>
                @endif
                <select class="placement-input w-auto min-w-0 max-w-full flex-1 sm:max-w-52" name="category_id" aria-label="Asset category">
                    <option value="">All categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                <input type="hidden" name="per_page" value="{{ $assets->perPage() }}">
                <button class="placement-action">Search</button>
                @if(request()->anyFilled(['search','category_id','company_id']))
                    <a class="placement-link px-1" href="{{ route('placements.create') }}">Reset</a>
                @endif
            </form>
        </div>
        <table class="block w-full text-left text-xs text-gray-700 lg:table dark:text-gray-300">
            <thead class="hidden border-y border-gray-200 bg-gray-50 lg:table-header-group dark:border-gray-800 dark:bg-gray-950">
                <tr>
                    @foreach(['Asset / Device', 'Model / Serial', 'Company / Department', 'Location', 'Age / Lifecycle', 'Action'] as $heading)
                        <th scope="col" class="px-4 py-3 font-semibold {{ $loop->last ? 'text-right' : '' }}">{{ $heading }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="block divide-y divide-gray-100 border-t border-gray-100 lg:table-row-group lg:border-0 dark:divide-gray-800 dark:border-gray-800">
                @forelse($assets as $unit)
                    @php
                        $selectUrl = route('placements.create', ['asset_id' => $unit->id] + request()->only(['search','category_id','company_id','page','per_page']));
                    @endphp
                    <tr class="grid grid-cols-2 items-center gap-3 p-4 wrap-anywhere hover:bg-gray-50 lg:table-row dark:hover:bg-white/5">
                        <td class="lg:px-4 lg:py-3">
                            <a href="{{ $selectUrl }}" class="placement-link">{{ $unit->asset_tag }}</a>
                            <p class="mt-1 text-gray-500 dark:text-gray-400">{{ $unit->device_name ?: $unit->product?->category?->name }}</p>
                        </td>
                        <td class="lg:px-4 lg:py-3">
                            <p class="font-medium">{{ $unit->product?->brand?->name }} {{ $unit->product?->model ?: $unit->product?->name }}</p>
                            <p class="mt-1 text-gray-500 dark:text-gray-400">{{ $unit->serial_number ?: 'No serial number' }}</p>
                        </td>
                        <td class="lg:px-4 lg:py-3">
                            {{ $unit->department->company->name }}
                            <p class="mt-1 text-gray-500 dark:text-gray-400">{{ $unit->department->name }}</p>
                        </td>
                        <td class="lg:px-4 lg:py-3">
                            <span class="flex items-center gap-1.5"><i data-lucide="map-pin" class="size-3.5 shrink-0 text-gray-400"></i>{{ $unit->location?->name ?: 'No location' }}</span>
                        </td>
                        <td class="lg:px-4 lg:py-3">
                            <div class="tabular-nums">{{ $unit->age_years }} yr / {{ $unit->useful_life_years }} yr</div>
                            <div class="mt-1">
                                @if($unit->isDueForReplacement())
                                    <x-ui.badge color="warning" size="sm">Replacement due</x-ui.badge>
                                @else
                                    <span class="text-gray-500 dark:text-gray-400">{{ $unit->product?->category?->name }}</span>
                                @endif
                            </div>
                        </td>
                        <td class="text-right lg:px-4 lg:py-3">
                            <a class="placement-link inline-flex min-h-9 items-center justify-center gap-1 rounded-lg border border-brand-200 px-3 hover:bg-brand-50 dark:border-brand-800 dark:hover:bg-brand-500/10"
                               href="{{ $selectUrl }}" aria-label="Select {{ $unit->asset_tag }}">Select <i data-lucide="arrow-right" class="size-3.5"></i></a>
                        </td>
                    </tr>
                @empty
                    <x-empty-state columns="6" variant="records" title="No assets available" description="Choose a ready unit with no active assignment, service, transfer or replacement request." actionLabel="View Inventory" :actionHref="route('assets.index')" />
                @endforelse
            </tbody>
        </table>
        @if($assets->total())<x-common.table-pagination :paginator="$assets" :sizes="[10, 25, 50, 100]" />@endif
    </section>
</div>
@endsection
