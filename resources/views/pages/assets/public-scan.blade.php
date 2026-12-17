@extends('layouts.fullscreen-layout')

@section('content')
    @php
        $statusName = $asset->status->name ?? 'Unknown';
        $color = $asset->status->color ?? 'gray';
        $rawHolderName = $asset->currentCheckout->checkedOutToUser->name ?? '-';
        $rawHolderEmail = $asset->currentCheckout->checkedOutToUser->email ?? '-';
        $holderName = auth()->check() ? $rawHolderName : ($rawHolderName !== '-' ? Str::mask($rawHolderName, '*', 2, -1) : '-');
        $holderEmail = auth()->check() ? $rawHolderEmail : ($rawHolderEmail !== '-' ? Str::mask($rawHolderEmail, '*', 2, 4) : '-');
        $holderInitial = strtoupper(substr($rawHolderName !== '-' ? $rawHolderName : 'N', 0, 1));
        $activeRepair = $asset->status && $asset->status->name === 'In Repair' ? $asset->maintenances->where('completion_date', null)->first() : null;
    $scanTarget = route('assets.public-view', $asset);
    @endphp

    <div class="min-h-screen bg-gray-50 p-4 dark:bg-gray-950">
        <div class="mx-auto w-full max-w-2xl space-y-4 wrap-anywhere">
            <header class="flex flex-wrap items-center justify-between gap-2">
                <h1 class="text-base font-semibold text-gray-900 dark:text-white">{{ config('app.name') }}</h1>
                <p class="text-xs text-gray-600 dark:text-gray-400">Public asset details</p>
            </header>

            <section class="asset-panel">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1 basis-48 space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-mono text-base font-semibold text-brand-700 dark:text-brand-300">{{ $asset->asset_tag }}</h2>
                            <x-ui.badge :color="$color" variant="light" size="sm" :featherIcon="optional($asset->status)->icon">{{ $statusName }}</x-ui.badge>
                        </div>
                        <p class="text-lg font-semibold">{{ $asset->device_name ?: 'Unnamed device' }}</p>
                        <p class="text-xs text-gray-600 dark:text-gray-400">{{ $asset->product?->brand?->name }} {{ $asset->product?->model }}</p>
                    </div>
                    <div id="public-qr-box" role="img" aria-label="QR code for public asset details" data-url="{{ $scanTarget }}"
                         class="flex size-24 items-center justify-center rounded-lg border border-gray-200 bg-white p-2 [&_canvas]:size-full [&_img]:size-full"></div>
                </div>
                <dl class="asset-facts">
                    <dt>Category</dt><dd>{{ $asset->product?->category?->name ?? '—' }}</dd>
                    <dt>OS</dt><dd>{{ $asset->operatingSystem?->name ?? '—' }}</dd>
                    <dt>Brand</dt><dd>{{ $asset->product?->brand?->name ?? '—' }}</dd>
                    <dt>Vendor</dt><dd>{{ $asset->vendor?->name ?? '—' }}</dd>
                </dl>
            </section>

            <div class="asset-surface p-4 text-sm divide-y divide-gray-100 dark:divide-gray-800">
                <div class="space-y-4 pb-4">
                    <h2 class="asset-heading">
                        <i data-lucide="info" class="h-4 w-4 text-brand-500"></i>
                        Asset Identity
                    </h2>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="space-y-0.5">
                            <span class="block text-xs text-gray-600 dark:text-gray-400">Serial Number</span>
                            <span class="select-all font-semibold text-gray-800 dark:text-white/90">{{ $asset->serial_number ?? '-' }}</span>
                        </div>
                        <div class="space-y-0.5">
                            <span class="block text-xs text-gray-600 dark:text-gray-400">Purchase Date</span>
                            <span class="font-semibold text-gray-800 dark:text-white/90">{{ $asset->purchase_date ? \Carbon\Carbon::parse($asset->purchase_date)->format('d M Y') : '-' }}</span>
                        </div>
                        <div class="space-y-0.5">
                            <span class="block text-xs text-gray-600 dark:text-gray-400">Release Date</span>
                            <span class="font-semibold text-gray-800 dark:text-white/90">{{ $asset->release_date ? \Carbon\Carbon::parse($asset->release_date)->format('d M Y') : '-' }}</span>
                        </div>
                        <div class="space-y-0.5">
                            <span class="block text-xs text-gray-600 dark:text-gray-400">Location</span>
                            <span class="font-semibold text-gray-800 dark:text-white/90">{{ $asset->currentCheckout->location->name ?? ($asset->location->name ?? '-') }}</span>
                        </div>
                    </div>
                </div>

                <div class="space-y-4 py-4 last:pb-0">
                    <h2 class="asset-heading">
                        <i data-lucide="user" class="h-4 w-4 text-brand-500"></i>
                        Current Holder
                    </h2>
                    @if($asset->isCurrentlyCheckedOut())
                        <div class="rounded-xl border border-gray-100 bg-gray-50 p-4 dark:border-gray-800 dark:bg-white/[0.01]">
                            <div class="flex items-start gap-4">
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-brand-50 font-semibold text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">{{ $holderInitial }}</div>
                                <div class="min-w-0 space-y-1">
                                    <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $holderName }}</p>
                                    <p class="text-xs text-gray-500">{{ $holderEmail }}</p>
                                    <div class="flex flex-wrap gap-x-3 gap-y-1 pt-1.5 text-xs text-gray-600 dark:text-gray-400">
                                        <span>Dept: <strong class="text-gray-700 dark:text-gray-300">{{ $asset->currentCheckout->department->name ?? '-' }}</strong></span>
                                        <span>•</span>
                                        <span>Checked out by: <strong class="text-gray-700 dark:text-gray-300">{{ auth()->check() ? ($asset->currentCheckout->checkedOutByUser->name ?? '-') : 'Authorized Staff' }}</strong></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="flex items-center gap-2.5 rounded-xl border border-gray-100 bg-gray-50 p-4 text-xs italic text-gray-500 dark:border-gray-800 dark:bg-white/[0.01]">
                            <i data-lucide="info" class="h-4 w-4 text-gray-400"></i>
                            This asset is currently in stock.
                        </div>
                    @endif
                </div>

                        <div class="space-y-4 py-4 last:pb-0">
                            <h2 class="asset-heading">
                                <i data-lucide="sliders" class="h-4 w-4 text-brand-500"></i>
                                Hardware Specifications
                            </h2>
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                @if($asset->processor)
                                    <div class="space-y-0.5">
                                        <span class="block text-xs text-gray-600 dark:text-gray-400">Processor</span>
                                        <span class="font-semibold text-gray-800 dark:text-white/90">{{ $asset->processor }}</span>
                                    </div>
                                @endif
                                @if($asset->ram)
                                    <div class="space-y-0.5">
                                        <span class="block text-xs text-gray-600 dark:text-gray-400">RAM / Memory</span>
                                        <span class="font-semibold text-gray-800 dark:text-white/90">{{ $asset->ram }} GB</span>
                                    </div>
                                @endif
                                @if($asset->storage)
                                    <div class="space-y-0.5">
                                        <span class="block text-xs text-gray-600 dark:text-gray-400">Storage</span>
                                        <span class="font-semibold text-gray-800 dark:text-white/90">{{ $asset->storage }}</span>
                                    </div>
                                @endif
                                @if($asset->specification)
                                    <div class="space-y-0.5 sm:col-span-2">
                                        <span class="block text-xs text-gray-600 dark:text-gray-400">Other Specifications</span>
                                        <p class="whitespace-pre-line text-sm text-gray-600 dark:text-gray-400">{{ $asset->specification }}</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                        @if($activeRepair)
                            <div class="space-y-4 py-4 last:pb-0">
                                <h2 class="asset-heading">
                                    <i data-lucide="wrench" class="h-4 w-4"></i>
                                    Maintenance Information
                                </h2>
                                <div class="space-y-3 rounded-xl border border-red-100 bg-red-50/30 p-4 text-sm dark:border-red-950/20 dark:bg-red-950/5">
                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <div>
                                            <span class="block text-[11px] uppercase text-gray-400">Service Provider</span>
                                            <strong class="text-gray-700 dark:text-gray-300">{{ $activeRepair->service_provider ?? '-' }}</strong>
                                        </div>
                                        <div>
                                            <span class="block text-[11px] uppercase text-gray-400">Start Date</span>
                                            <strong class="text-gray-700 dark:text-gray-300">{{ $activeRepair->start_date?->format('d M Y') ?? '-' }}</strong>
                                        </div>
                                    </div>
                                    @if($activeRepair->description)
                                        <div class="border-t border-gray-100 pt-2 dark:border-gray-800">
                                            <span class="mb-0.5 block text-[11px] font-semibold uppercase tracking-wider text-gray-400">Issue Details</span>
                                            <p class="text-xs leading-relaxed text-gray-700 dark:text-gray-450">{{ $activeRepair->description }}</p>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endif
                </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="{{ asset('js/qrcode.min.js') }}"></script>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const qrBox = document.getElementById('public-qr-box');
        if (qrBox && typeof QRCode !== 'undefined') {
            new QRCode(qrBox, {
                text: qrBox.getAttribute('data-url'),
                width: 160,
                height: 160,
                colorDark: "#000000",
                colorLight: "#ffffff",
                correctLevel: QRCode.CorrectLevel.M
            });
        }
    });
</script>
@endpush
