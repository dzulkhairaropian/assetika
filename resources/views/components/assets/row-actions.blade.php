@props(['tag'])
<div class="inline-block text-left" x-data="{
        open: false,
        position() {
            const rect = this.$refs.trigger.getBoundingClientRect();
            const menu = this.$refs.menu;
            const height = menu.offsetHeight;
            const left = Math.min(rect.right - menu.offsetWidth, innerWidth - menu.offsetWidth - 8);
            const top = rect.bottom + height + 8 > innerHeight ? rect.top - height - 4 : rect.bottom + 4;
            menu.style.left = Math.max(8, left) + 'px';
            menu.style.top = Math.max(8, top) + 'px';
        }
    }" @click.outside="open = false" @keydown.escape.stop="open = false; $refs.trigger.focus()"
    @scroll.window="open = false" @resize.window="open = false" @focusout="if ($event.relatedTarget && !$el.contains($event.relatedTarget)) open = false">
    <button type="button" x-ref="trigger" @click="open = !open; if (open) $nextTick(() => position())"
            :aria-expanded="open" aria-label="Actions for {{ $tag }}"
            class="inline-flex size-10 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">
        <i data-lucide="ellipsis" class="size-5" aria-hidden="true"></i>
    </button>
    <div x-show="open" x-cloak x-ref="menu" @click="open = false"
         class="fixed z-[9999] max-h-[calc(100dvh_-_1rem)] w-48 overflow-y-auto rounded-xl border border-gray-200 bg-white p-1 shadow-xl dark:border-gray-700 dark:bg-gray-900 [&_a]:min-h-9 [&_button]:min-h-9">
        {{ $slot }}
    </div>
</div>
