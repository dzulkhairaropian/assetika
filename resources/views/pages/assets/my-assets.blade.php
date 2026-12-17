@extends('layouts.app', ['title' => 'My Assigned Assets'])

@section('content')
    <div class="space-y-4">
        <x-assets.page-header heading="My Assigned Assets"
            :description="!$canDownloadHandover && $summary['bast_count']
                ? 'Review your equipment and report hardware issues. Need a handover PDF? Contact IT for a copy.'
                : 'Check the equipment assigned to you, view handover records and report hardware issues.'" />

        <section class="asset-surface overflow-hidden" aria-label="Assigned equipment">
            @php
                $tabs = [
                    ['key' => null, 'label' => 'All My Assets', 'count' => $summary['total'], 'badge' => 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300'],
                    ['key' => 'laptops', 'label' => 'Computers', 'count' => $summary['laptops'], 'badge' => 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300'],
                    ['key' => 'other', 'label' => 'Peripherals', 'count' => $summary['other'], 'badge' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300'],
                    ['key' => 'bast', 'label' => 'Handovers', 'count' => $summary['bast_count'], 'badge' => 'bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300'],
                ];
            @endphp
            <x-assets.list-toolbar :tabs="$tabs" :current="$tab" placeholder="Tag, serial or name">
                <x-slot:headerActions>
                    <a href="{{ route('tickets.create') }}" class="asset-primary">
                        <i data-lucide="plus" class="size-4" aria-hidden="true"></i>
                        Report Hardware Issue
                    </a>
                </x-slot:headerActions>
                @if($assets->isNotEmpty())
                    <x-slot:summary>
                        <span class="hidden tabular-nums sm:inline">Showing {{ number_format($assets->firstItem()) }}–{{ number_format($assets->lastItem()) }} of {{ number_format($assets->total()) }} {{ Str::plural('asset', $assets->total()) }}</span>
                    </x-slot:summary>
                @endif
            </x-assets.list-toolbar>

            <table class="asset-grid lg:table-fixed lg:[&_th]:px-3 lg:[&_td]:px-3 lg:[&_th:first-child]:pl-4 lg:[&_td:first-child]:pl-4 lg:[&_th:last-child]:pr-4 lg:[&_td:last-child]:pr-4 lg:[&_td]:py-3">
                <caption class="sr-only">Your devices, specifications, assignments and handover documents</caption>
                <thead>
                    <tr>
                        <th scope="col" class="w-[16%]">Asset / Status</th>
                        <th scope="col" class="w-[16%]">Hardware</th>
                        <th scope="col" class="w-[20%]">Serial / Specifications</th>
                        <th scope="col" class="w-[13%]">Assignment</th>
                        <th scope="col">Handover</th>
                        <th scope="col" class="w-36 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($assets as $asset)
                        @php
                            $checkout = $asset->currentCheckout;
                            $assigned = $checkout?->checked_out_at ?? $asset->release_date;
                            $model = trim($asset->product?->brand?->name.' '.$asset->product?->name);
                            $specification = trim((string) $asset->specification);
                        @endphp
                        <tr class="wrap-anywhere transition-colors lg:align-middle">
                            <td class="asset-identity">
                                <div class="flex flex-wrap items-start justify-between gap-2 lg:flex-col lg:gap-1">
                                    <div>
                                        <a class="asset-link" href="{{ route('assets.show', $asset) }}">{{ $asset->asset_tag }}</a>
                                        <p class="mt-1 text-gray-600 dark:text-gray-400">{{ $asset->device_name ?: 'Unnamed device' }}</p>
                                    </div>
                                    <x-ui.badge :color="$asset->status?->color ?? 'primary'" variant="light" size="md">
                                        {{ $asset->status?->name ?? 'Deployed' }}
                                    </x-ui.badge>
                                </div>
                            </td>
                            <td data-label="Hardware">
                                <p class="font-medium text-gray-900 dark:text-white">{{ $model ?: 'Unknown model' }}</p>
                                <p class="mt-1 text-gray-600 dark:text-gray-400">{{ $asset->product?->category?->name ?? 'Hardware' }}</p>
                            </td>
                            <td class="asset-wide max-lg:row-start-3" data-label="Serial and specifications">
                                <p class="font-medium text-gray-900 dark:text-white">
                                    <span class="sr-only">Serial number</span>{{ $asset->serial_number ?: 'No serial number' }}
                                </p>
                                @if(Str::length($specification) > 42 || Str::contains($specification, "\n"))
                                    <details class="group mt-1 text-gray-600 dark:text-gray-400">
                                        <summary class="flex cursor-pointer list-none items-start gap-1 rounded-sm hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-brand-500 dark:hover:text-brand-300">
                                            <span class="group-open:hidden">{{ Str::limit(Str::squish($specification), 42, '…') }}<span class="sr-only"> Show full specifications</span></span>
                                            <span class="hidden font-medium group-open:inline">Hide specifications</span>
                                            <i data-lucide="chevron-down" aria-hidden="true" class="size-4 shrink-0 group-open:rotate-180"></i>
                                        </summary>
                                        <p class="mt-1 whitespace-pre-line">{{ $specification }}</p>
                                    </details>
                                @elseif($specification !== '')
                                    <p class="mt-1 text-gray-600 dark:text-gray-400">{{ $specification }}</p>
                                @endif
                            </td>
                            <td data-label="Assignment">
                                @if($assigned)
                                    <time datetime="{{ $assigned->toDateString() }}" class="tabular-nums">
                                        <span class="sr-only">{{ $checkout?->checked_out_at ? 'Assigned on' : 'Released on' }}</span>
                                        {{ $assigned->format('d M Y') }}
                                    </time>
                                @else
                                    <span>No date recorded</span>
                                @endif
                                <p class="mt-1 text-gray-600 dark:text-gray-400">
                                    <span class="sr-only">Location</span>
                                    {{ $asset->location?->name ?? $checkout?->location?->name ?? 'No location' }}
                                </p>
                            </td>
                            <td class="asset-wide" data-label="Handover">
                                @if($checkout && $canDownloadHandover)
                                    @php($filename = \App\Services\BastService::bastUrlSlug($asset, $checkout))
                                    <a class="asset-link inline-flex min-h-10 items-center gap-1.5"
                                       href="{{ route('assets.bast', [$asset, $checkout, $filename]) }}" download="{{ $filename }}"
                                       aria-label="Download handover PDF for {{ $asset->asset_tag }}">
                                        <i data-lucide="download" class="size-4 shrink-0" aria-hidden="true"></i>
                                        Handover PDF
                                    </a>
                                    @if($checkout->handover_number)
                                        <p class="text-gray-600 dark:text-gray-400">{{ $checkout->handover_number }}</p>
                                    @endif
                                @elseif($checkout)
                                    <p class="font-medium">{{ $checkout->handover_number ?: 'Handover recorded' }}</p>
                                @else
                                    <span class="text-gray-600 dark:text-gray-400">No handover</span>
                                @endif
                            </td>
                            <td class="asset-wide text-right">
                                <div class="flex flex-wrap items-center justify-end gap-3 max-lg:border-t max-lg:border-gray-100 max-lg:pt-2 lg:gap-2 dark:max-lg:border-gray-800">
                                    <a href="{{ route('tickets.create', ['asset_id' => $asset->id]) }}" class="asset-action whitespace-nowrap lg:w-10 lg:px-0" title="Report issue"
                                       aria-label="Report issue for {{ $asset->asset_tag }}">
                                        <i data-lucide="alert-circle" class="size-4" aria-hidden="true"></i><span class="lg:hidden">Report issue</span>
                                    </a>
                                    <a href="{{ route('assets.show', $asset) }}" class="asset-link inline-flex min-h-10 items-center gap-1"
                                       aria-label="Details for {{ $asset->asset_tag }}">
                                        Details <i data-lucide="chevron-right" class="size-4" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <x-empty-state columns="6" variant="activity" title="No assigned assets"
                            description="Equipment checked out to you will appear here."
                            action-label="Request an Item" :action-href="route('requestable-assets.catalog')" />
                    @endforelse
                </tbody>
            </table>

            <x-common.table-pagination :paginator="$assets" />
        </section>
    </div>
@endsection
