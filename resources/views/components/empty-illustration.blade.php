@props(['variant'])
@php $gradient = 'empty-'.Str::uuid(); @endphp
<svg viewBox="0 0 300 84" aria-hidden="true" class="h-20 w-full max-w-72 text-brand-500 dark:text-brand-400" fill="none">
    <defs>
        <linearGradient id="{{ $gradient }}" x2="0" y2="100%">
            <stop stop-color="var(--color-brand-200)" />
            <stop offset="1" stop-color="var(--color-brand-400)" />
        </linearGradient>
    </defs>
    <g stroke="currentColor" class="text-gray-200 dark:text-gray-700" stroke-dasharray="3 4">
        <path d="M12 18h276M12 72h276M94 2v80M206 2v80"/>
        <path d="M92 70h4v4h-4zM204 70h4v4h-4z" fill="currentColor" stroke="none"/>
    </g>
    <g fill="url(#{{ $gradient }})" stroke="currentColor" stroke-opacity=".25" stroke-linejoin="round">
        @switch($variant)
            @case('offline')
                <path d="M119 34Q129 22 141 22M159 22Q171 22 181 34M128 44Q135 37 141 37M159 37Q165 37 172 44M137 53l4-3M159 50l4 3M150 19v29" fill="none" stroke="url(#{{ $gradient }})" stroke-opacity="1" stroke-width="7" stroke-linecap="round"/>
                <circle cx="150" cy="60" r="4"/>
                @break
            @case('people')
                <circle cx="129" cy="34" r="8"/><circle cx="171" cy="34" r="8"/>
                <path d="M117 57q0-14 13-14l5 1q-7 7-7 16h-8q-3 0-3-3ZM183 57q0-14-13-14l-5 1q7 7 7 16h8q3 0 3-3Z"/>
                <circle cx="150" cy="26" r="11"/>
                <path d="M131 59a19 19 0 0 1 38 0q0 5-5 5h-28q-5 0-5-5Z"/>
                @break
            @case('activity')
                <path d="M143 62a7 7 0 0 0 14 0ZM160 35q-15 0-15-14l1-6q-16 2-16 23l-5 12q-2 8 7 8h36q9 0 7-8l-5-12-1-5Z"/>
                <path d="M153 16h11l-11 12h11M170 10h7l-7 8h7" stroke="url(#{{ $gradient }})" stroke-opacity="1" stroke-width="4" fill="none" stroke-linecap="round"/>
                @break
            @default
                <path d="M120 53V21q0-6 6-6h15l8 7h24q7 0 7 7v24Z" fill="currentColor" opacity=".8"/>
                @if($variant === 'records')
                    <path d="M129 44V15q0-6 6-6h24l12 12v23Z" fill="var(--color-gray-50)" stroke="var(--color-gray-400)"/>
                    <path d="M159 9v12h12M136 18h15m-15 6h19" stroke="var(--color-gray-500)" stroke-width="2" stroke-linecap="round"/>
                @endif
                <path d="M117 37q-1-7 7-7h52q8 0 7 7l-3 20q-1 8-9 8h-42q-8 0-9-8Z"/>
        @endswitch
    </g>
</svg>
