@props(['rate', 'label'])

<div {{ $attributes->class(['relative mx-auto w-full']) }}>
    <svg viewBox="0 0 220 116" aria-hidden="true" class="w-full fill-none stroke-15">
        <path d="M10 108a100 100 0 0 1 200 0" stroke-linecap="round" class="stroke-gray-100 dark:stroke-gray-800" />
        @if($rate > 0)
            <path d="M10 108a100 100 0 0 1 200 0" pathLength="100" stroke-linecap="round"
                stroke-dasharray="{{ min(100, $rate) }} 100" class="stroke-brand-500" />
        @endif
    </svg>
    <div class="absolute inset-x-0 bottom-0 text-center">
        <p class="ui-metric">{{ $rate === null ? '—' : $rate.'%' }}</p>
        <p class="ui-muted">{{ $label }}</p>
    </div>
</div>
