@props([
    'columns' => null,
    'variant' => 'records',
    'title',
    'description',
    'actionLabel' => null,
    'actionHref' => null,
    'secondaryLabel' => null,
    'secondaryHref' => null,
    'filterable' => true,
])
@php
    $query = collect(request()->query())->except(['per_page', 'sort_by', 'sort_dir', 'sort', 'direction', 'date_type']);
    $filtered = $filterable && $query->contains(fn ($value, $key) => filled($value)
        && ! ($key === 'page' && in_array($value, [1, '1'], true))
        && ! (in_array($key, ['tab', 'filter', 'status', 'type']) && $value === 'all'));
    $display = $filtered && $variant !== 'activity' ? 'search' : $variant;
@endphp
@if($columns)
    <tr class="empty-row"><td colspan="{{ $columns }}" class="p-0!">
@endif
<div class="flex flex-col items-center px-4 py-7 text-center whitespace-normal sm:py-9"
     x-data="{ offline: !navigator.onLine }" @offline.window="offline = true" @online.window="offline = false" role="status">
    <div x-show="!offline" class="flex w-full flex-col items-center" data-empty-state="{{ $display }}">
        <x-empty-illustration :variant="$display" />
        <h3 class="mt-3 text-base font-semibold text-gray-900 dark:text-white">{{ $filtered ? 'No matching results' : $title }}</h3>
        <p class="mt-1 max-w-sm text-xs leading-5 text-gray-600 dark:text-gray-400">{{ $filtered ? 'Try another search or clear the filters to see all records.' : $description }}</p>
        @if($filtered)
            <a class="empty-secondary" href="{{ url()->query(request()->url(), request()->only('per_page')) }}">
                <i aria-hidden="true" data-lucide="search" class="size-4"></i>Clear Filters
            </a>
        @elseif($actionHref || $slot->isNotEmpty())
            <div class="flex flex-wrap justify-center gap-2">
                @if($secondaryHref)
                    <a class="empty-secondary" href="{{ $secondaryHref }}"><i aria-hidden="true" data-lucide="upload" class="size-4"></i>{{ $secondaryLabel }}</a>
                @endif
                @if($actionHref)
                    <a class="empty-primary" href="{{ $actionHref }}"><i aria-hidden="true" data-lucide="plus" class="size-4"></i>{{ $actionLabel }}</a>
                @endif
                {{ $slot }}
            </div>
        @endif
    </div>
    <template x-if="offline">
        <div class="flex w-full flex-col items-center" data-empty-state="offline">
            <x-empty-illustration variant="offline" />
            <h3 class="mt-3 text-base font-semibold text-gray-900 dark:text-white">Connection lost</h3>
            <p class="mt-1 max-w-sm text-xs leading-5 text-gray-600 dark:text-gray-400">Check your internet connection and try again.</p>
            <button type="button" class="empty-secondary" @click="offline = !navigator.onLine; if (offline) $refs.notice.hidden = false">Reconnect</button>
            <p hidden x-ref="notice" class="mt-2 text-xs text-gray-600 dark:text-gray-400">You are still offline.</p>
        </div>
    </template>
</div>
@if($columns)
    </td></tr>
@endif
