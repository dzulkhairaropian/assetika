@extends('layouts.app', ['title' => 'My Assigned Assets'])

@section('content')
    <div class="space-y-4">
        <x-assets.page-header heading="My Assigned Assets"
            description="View your assigned devices, check specifications and download handover documents." />

        <div class="asset-surface">
            @php
                $tabs = [
                    ['key' => null,      'label' => 'All My Assets',   'count' => $summary['total'] ?? 0,      'badge' => 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300'],
                    ['key' => 'laptops', 'label' => 'Computers & PC',  'count' => $summary['laptops'] ?? 0,    'badge' => 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400'],
                    ['key' => 'other',   'label' => 'Peripherals',     'count' => $summary['other'] ?? 0,      'badge' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400'],
                    ['key' => 'bast',    'label' => 'Handover Documents',  'count' => $summary['bast_count'] ?? 0, 'badge' => 'bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400'],
                ];
            @endphp
            <x-assets.list-toolbar :tabs="$tabs" :current="request('tab')"
                placeholder="Search tag, serial, product...">
                <x-slot:actions>
                    <a href="{{ route('tickets.create') }}"
                       class="asset-primary">
                        <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                        Report Hardware Issue
                    </a>
                </x-slot:actions>
                <x-slot:summary>Showing <strong class="text-gray-900 dark:text-white">{{ $assets->firstItem() ?? 0 }}-{{ $assets->lastItem() ?? 0 }}</strong> of <strong class="text-gray-900 dark:text-white">{{ $assets->total() }}</strong> units</x-slot:summary>
            </x-assets.list-toolbar>
            <div class="lg:overflow-x-auto">
                <table class="asset-grid">
                    <thead>
                        <tr>
                            <th scope="col">Asset Tag & Device</th>
                            <th scope="col">Hardware & Model</th>
                            <th scope="col">Serial & Specifications</th>
                            <th scope="col">Status</th>
                            <th scope="col">Assigned Date</th>
                            <th scope="col">Location</th>
                            <th scope="col" class="asset-controls">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($assets as $asset)
                            @php
                                $statusName = optional($asset->status)->name ?? 'Deployed';
                                $color = optional($asset->status)->color ?? 'brand';
                                $icon = optional($asset->status)->icon ?? 'monitor';
                            @endphp
                            <tr class="hover:bg-gray-50/80 dark:hover:bg-white/[0.02] transition-colors duration-150">
                                {{-- Asset Tag & Device --}}
                                <td class="asset-identity lg:whitespace-nowrap">
                                    <div class="flex flex-col">
                                        <a href="{{ route('assets.show', $asset) }}" class="font-bold font-mono text-brand-600 hover:text-brand-700 hover:underline dark:text-brand-400">
                                            {{ $asset->asset_tag }}
                                        </a>
                                        <span class="text-[11px] font-medium text-gray-800 dark:text-gray-200">
                                            {{ $asset->device_name ?: 'Unnamed Device' }}
                                        </span>
                                    </div>
                                </td>

                                {{-- Hardware Model --}}
                                <td class="lg:whitespace-nowrap" data-label="Hardware &amp; model">
                                    <div class="flex flex-col">
                                        <span class="font-medium text-gray-900 dark:text-white">
                                            {{ optional($asset->product->brand)->name ?? '' }} {{ optional($asset->product)->model ?? $asset->product?->name ?? 'Unknown Model' }}
                                        </span>
                                        <span class="text-[11px] text-gray-400 uppercase tracking-wider">
                                            {{ optional(optional($asset->product)->category)->name ?? 'Hardware' }}
                                        </span>
                                    </div>
                                </td>

                                {{-- Serial & Spec --}}
                                <td class="lg:max-w-xs" data-label="Serial &amp; specifications">
                                    <div class="flex flex-col font-mono text-xs">
                                        <span class="font-medium text-gray-800 dark:text-gray-200">
                                            S/N: {{ $asset->serial_number ?? '—' }}
                                        </span>
                                        @if($asset->specification)
                                            <span class="text-[11px] text-gray-400 font-sans truncate" title="{{ $asset->specification }}">
                                                {{ $asset->specification }}
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Status Badge --}}
                                <td class="lg:whitespace-nowrap" data-label="Status">
                                    <x-ui.badge :color="$color" variant="light" size="sm" :featherIcon="$icon">{{ $statusName }}</x-ui.badge>
                                </td>

                                {{-- Assigned Date --}}
                                <td class="lg:whitespace-nowrap" data-label="Assigned date">
                                    @if($asset->currentCheckout?->checked_out_at)
                                        {{ $asset->currentCheckout->checked_out_at->format('d/m/Y') }}
                                    @elseif($asset->release_date)
                                        {{ $asset->release_date->format('d/m/Y') }}
                                    @else
                                        —
                                    @endif
                                </td>

                                {{-- Location --}}
                                <td class="lg:whitespace-nowrap" data-label="Location">
                                    {{ optional($asset->location)->name ?? optional(optional($asset->currentCheckout)->location)->name ?? '—' }}
                                </td>

                                {{-- Actions --}}
                                <td class="asset-controls lg:whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-1.5">
                                        @if($asset->currentCheckout)
                                            <a href="{{ route('assets.bast', [$asset->id, $asset->currentCheckout->id, \App\Services\BastService::bastUrlSlug($asset, $asset->currentCheckout)]) }}" download="{{ \App\Services\BastService::bastUrlSlug($asset, $asset->currentCheckout) }}"
                                               class="asset-action px-2.5"
                                               title="Download Handover PDF">
                                                <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                                                <span>Handover</span>
                                            </a>
                                        @endif
                                        <a href="{{ route('tickets.create', ['asset_id' => $asset->id]) }}"
                                           class="asset-action px-2.5"
                                           title="Report Hardware Issue for this Device">
                                            <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                                            <span>Report Issue</span>
                                        </a>
                                        <a href="{{ route('assets.show', $asset) }}"
                                           class="inline-flex items-center justify-center h-7 w-7 rounded-lg border border-gray-200 bg-white text-gray-500 shadow-xs hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-400 transition"
                                           title="View Details">
                                            <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <x-empty-state columns="7" variant="activity" title="No assigned assets"
                                description="Equipment checked out to you will appear here."
                                action-label="Request an Item" :action-href="route('requestable-assets.catalog')" />
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination Footer --}}
            <x-common.table-pagination :paginator="$assets" />
        </div>
    </div>
@endsection
