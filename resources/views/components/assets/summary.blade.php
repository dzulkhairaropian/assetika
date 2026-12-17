@props(['asset'])
<section class="asset-panel">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="asset-heading">
            <i data-lucide="monitor" class="size-4" aria-hidden="true"></i>
            Asset details
        </h2>
        <x-ui.badge :color="$asset->status?->color" variant="light" size="sm">
            {{ $asset->status?->name ?? 'Unknown' }}
        </x-ui.badge>
    </div>
    <div class="space-y-1 wrap-anywhere">
        <a href="{{ route('assets.show', $asset) }}" class="asset-link font-mono">{{ $asset->asset_tag }}</a>
        <p class="text-sm font-medium">{{ $asset->product?->name ?? 'Unknown product' }}</p>
    </div>
    <dl class="asset-facts">
        @if($asset->device_name)
            <dt>Device name</dt>
            <dd>{{ $asset->device_name }}</dd>
        @endif
        <dt>Model</dt>
        <dd>{{ trim($asset->product?->brand?->name.' '.$asset->product?->model) ?: '—' }}</dd>
        <dt>Serial number</dt>
        <dd class="font-mono">{{ $asset->serial_number ?: '—' }}</dd>
        <dt>Company</dt>
        <dd>{{ $asset->department?->company?->name ?? '—' }}</dd>
        <dt>Department</dt>
        <dd>{{ $asset->department?->name ?? '—' }}</dd>
        <dt>Location</dt>
        <dd>{{ $asset->location?->name ?? '—' }}</dd>
    </dl>
    {{ $slot }}
</section>
