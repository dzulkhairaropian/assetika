@props([
    'variant' => 'light',
    'size' => 'md',
    'color' => 'primary',
    'startIcon' => null,
    'endIcon' => null,
    'featherIcon' => null,
    'lucideIcon' => null,
])

@php
    $color = $color === 'brand' ? 'primary' : $color;
    $iconName = $lucideIcon ?? $featherIcon;
    $baseStyles = 'inline-flex items-center w-fit max-w-full justify-center gap-1 rounded-full font-medium capitalize';

    $sizeStyles = [
        'xs' => 'text-theme-xs px-1.5',
        'sm' => 'text-theme-xs px-2 py-0.5',
        'md' => 'text-theme-xs px-2.5 py-0.5',
    ];

    $variants = [
        'light' => [
            'primary'   => 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400',
            'secondary' => 'bg-gray-100 text-gray-700 dark:bg-gray-500/15 dark:text-gray-400',
            'success'   => 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-300',
            'danger'    => 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-300',
            'error'     => 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-300',
            'warning'   => 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300',
            'info'      => 'bg-blue-light-50 text-blue-light-700 dark:bg-blue-light-500/15 dark:text-blue-light-300',
            'light'     => 'bg-gray-100 text-gray-700 dark:bg-white/5 dark:text-white/80',
            'dark'      => 'bg-gray-500 text-white dark:bg-white/5 dark:text-white',
        ],
        'solid' => [
            'primary'   => 'bg-brand-500 text-on-brand',
            'secondary' => 'bg-gray-500 text-white dark:bg-white/15 dark:text-white',
            'success'   => 'bg-success-700 text-white',
            'danger'    => 'bg-error-700 text-white',
            'error'     => 'bg-error-700 text-white',
            'warning'   => 'bg-warning-700 text-white',
            'info'      => 'bg-blue-light-700 text-white',
            'light'     => 'bg-gray-200 dark:bg-white/5 text-gray-800 dark:text-white/80',
            'dark'      => 'bg-gray-800 text-white dark:bg-white/15 dark:text-white',
        ],
    ];

    $sizeClass = $sizeStyles[$size] ?? $sizeStyles['md'];

    $styles = $variants[$variant][$color] ?? $variants['light']['primary'];
    $custom = [];
    if (preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/D', $color)) {
        if (strlen($color) === 4) {
            $color = '#'.implode('', array_map(fn ($digit) => $digit.$digit, str_split(substr($color, 1))));
        }
        $palette = \App\Support\BrandPalette::variables($color);
        $styles = $variant === 'solid' ? $variants['solid']['primary'] : $variants['light']['primary'];
        foreach (['brand-50', 'brand-400', 'brand-500', 'brand-600', 'on-brand'] as $token) {
            $custom[] = '--color-'.$token.': '.$palette[$token];
        }
    }
@endphp

<span {{ $attributes->class([$baseStyles, $sizeClass, $styles])->style($custom) }}>
    @if($iconName)
        @if(in_array($iconName, ['circle-check', 'check']))
            <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>
            </svg>
        @elseif(in_array($iconName, ['user-check']))
            <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="16 11 18 13 22 9"/>
            </svg>
        @elseif(in_array($iconName, ['wrench', 'tool']))
            <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
            </svg>
        @elseif(in_array($iconName, ['circle-x', 'x-circle']))
            <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/>
            </svg>
        @elseif(in_array($iconName, ['archive']))
            <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <rect width="20" height="5" x="2" y="3" rx="1"/><path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8"/><path d="M10 12h4"/>
            </svg>
        @elseif(in_array($iconName, ['alert-triangle', 'triangle-alert']))
            <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" x2="12" y1="9" y2="13"/><line x1="12" x2="12.01" y1="17" y2="17"/>
            </svg>
        @elseif(in_array($iconName, ['alert-circle', 'circle-alert']))
            <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/>
            </svg>
        @else
            <span class="flex shrink-0">
                <i data-lucide="{{ $iconName }}" class="w-3 h-3 shrink-0"></i>
            </span>
        @endif
    @endif

    @if($startIcon)
        <span class="flex shrink-0">
            {!! $startIcon !!}
        </span>
    @endif

    <span class="min-w-0 wrap-anywhere">
        {{ $slot }}
    </span>

    @if($endIcon)
        <span class="flex shrink-0">
            {!! $endIcon !!}
        </span>
    @endif
</span>
