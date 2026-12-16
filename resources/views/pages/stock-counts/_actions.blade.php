@php
    $detail = route('stock-counts.show', $stockCount);
    $actions = [
        ['eye', 'View Details', $detail],
    ];
    if (! $stockCount->isComplete()) {
        $actions[] = ['edit-3', 'Edit Audit', route('stock-counts.edit', $stockCount)];
        $actions[] = ['plus', 'Add Assets', route('stock-counts.add-assets', $stockCount)];
    }
@endphp
<div x-data>
    <button type="button" x-ref="trigger" popovertarget="audit-actions-{{ $stockCount->id }}"
        aria-label="Actions for {{ $stockCount->name }}"
        class="flex h-9 w-9 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-100 focus-visible:outline-brand-500 dark:text-gray-400 dark:hover:bg-gray-800">
        <i data-lucide="more-vertical" class="h-4 w-4"></i>
    </button>
    <div popover id="audit-actions-{{ $stockCount->id }}"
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
        <form method="POST" action="{{ route('stock-counts.destroy', $stockCount) }}" @submit="if (!confirm('Delete this audit and its verification records? Inventory records will be kept.')) $event.preventDefault()">
            @csrf
            @method('DELETE')
            <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-xs font-medium text-red-700 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-950">
                <i data-lucide="trash-2" class="size-3.5"></i>Delete
            </button>
        </form>
    </div>
</div>
