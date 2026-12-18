@php
    [$icon, $label, $href] = match (true) {
        $canAssign => ['log-out', 'Check Out', $detail.'#assign-seat'],
        $used > 0 => ['log-in', 'Check In', $detail.'#active-seats'],
        default => ['eye', 'View Details', $detail],
    };
@endphp
<div class="flex items-center justify-end gap-2 lg:flex-nowrap!">
    <a class="asset-action whitespace-nowrap max-lg:grow lg:min-w-28" href="{{ $href }}" aria-label="{{ $label }} {{ $license->license_tag }}">
        <i data-lucide="{{ $icon }}" class="size-4" aria-hidden="true"></i> {{ $label }}
    </a>
    <x-assets.row-actions :tag="$license->license_tag">
        @php $menuItem = 'flex items-center gap-2 rounded-lg px-2.5 py-1.5 text-theme-sm font-medium hover:bg-gray-50 dark:hover:bg-white/5'; @endphp
        @if($href !== $detail)
            <a href="{{ $detail }}" class="{{ $menuItem }}">
                <i data-lucide="eye" class="size-4" aria-hidden="true"></i> View Details
            </a>
        @endif
        @if($canAssign && $used > 0)
            <a href="{{ $detail }}#active-seats" class="{{ $menuItem }}">
                <i data-lucide="log-in" class="size-4" aria-hidden="true"></i> Check In
            </a>
        @endif
        <a href="{{ route('licenses.edit', $license) }}" class="{{ $menuItem }}">
            <i data-lucide="pencil" class="size-4" aria-hidden="true"></i> Edit
        </a>
        <a href="{{ $detail }}#history" class="{{ $menuItem }}">
            <i data-lucide="history" class="size-4" aria-hidden="true"></i> History
        </a>
    </x-assets.row-actions>
</div>
