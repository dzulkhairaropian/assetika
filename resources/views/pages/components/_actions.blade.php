@php
    $detail = route('components.show', $component);
    $actions = [
        ['eye', 'View Details', $detail],
        ['edit-3', 'Edit', route('components.edit', $component)],
        ['history', 'Custody History', $detail.'#custody'],
        ['wrench', 'Maintenance Log', $detail.'#tickets'],
    ];
@endphp
<div x-data>
    <button type="button" x-ref="trigger" popovertarget="component-actions-{{ $component->id }}"
        aria-label="Actions for {{ $component->component_tag ?? $component->name }}"
        class="flex h-9 w-9 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-100 focus-visible:outline-brand-500 dark:text-gray-400 dark:hover:bg-gray-800">
        <i data-lucide="more-vertical" class="h-4 w-4"></i>
    </button>
    <div popover id="component-actions-{{ $component->id }}"
        @toggle="if ($event.newState === 'open') {
            const rect = $refs.trigger.getBoundingClientRect();
            $el.style.left = Math.max(4, rect.right - $el.offsetWidth) + 'px';
            $el.style.top = (rect.bottom + $el.offsetHeight + 4 > innerHeight ? Math.max(4, rect.top - $el.offsetHeight - 4) : rect.bottom + 4) + 'px';
        }"
        @resize.window="$el.hidePopover()" @scroll.window="$el.hidePopover()"
        class="fixed inset-auto m-0 w-44 rounded-xl border border-gray-200 bg-white p-1 text-left shadow-xl dark:border-gray-800 dark:bg-gray-900">
        @foreach($actions as [$icon, $label, $href])
            <a href="{{ $href }}" class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800">
                <i data-lucide="{{ $icon }}" class="h-3.5 w-3.5"></i>
                {{ $label }}
            </a>
        @endforeach
    </div>
</div>
