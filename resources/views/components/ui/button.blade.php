@props([
    'size' => 'md',
    'variant' => 'primary',
    'startIcon' => null,
    'endIcon' => null,
    'className' => '',
    'disabled' => false,
    'href' => null,
])

@php
    $variants = [
        'primary' => 'ui-button-primary',
        'outline' => 'ui-button-outline',
        'secondary' => 'ui-button-secondary',
        'danger' => 'ui-button-danger',
    ];
    $classes = ['ui-button', $variants[$variant] ?? $variants['primary'], $className,
        'px-3 py-2 text-theme-xs sm:min-h-9' => $size === 'sm',
        'px-5 py-3.5' => $size === 'lg',
    ];
@endphp

@if($href !== null)
    <a {{ $attributes->class($classes) }} @if($disabled) aria-disabled="true" role="link" @else href="{{ $href }}" @endif>
@else
    <button {{ $attributes->class($classes)->merge(['type' => 'button']) }} @disabled($disabled)>
@endif
    @hasSection('startIcon')
        @yield('startIcon')
    @elseif($startIcon)
        <span class="flex shrink-0" aria-hidden="true">{!! $startIcon !!}</span>
    @endif
    {{ $slot }}
    @hasSection('endIcon')
        @yield('endIcon')
    @elseif($endIcon)
        <span class="flex shrink-0" aria-hidden="true">{!! $endIcon !!}</span>
    @endif
@if($href !== null)
    </a>
@else
    </button>
@endif
