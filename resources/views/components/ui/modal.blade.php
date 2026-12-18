@props(['isOpen' => false, 'showCloseButton' => true, 'label' => 'Dialog'])

<dialog
    x-data="{ open: @js($isOpen) }"
    x-effect="open ? $el.showModal() : $el.close()"
    @close="open = false"
    @click.self="open = false"
    aria-label="{{ $label }}"
    {{ $attributes->class(['m-auto max-h-[90dvh] w-[calc(100%-2rem)] overflow-auto rounded-3xl bg-white text-gray-800 shadow-theme-xl backdrop:bg-gray-950/50 dark:bg-gray-900 dark:text-white']) }}>
    <div class="relative">
        @if($showCloseButton)
            <button type="button" @click="open = false" aria-label="Close dialog"
                class="absolute top-3 right-3 grid size-11 place-items-center rounded-full bg-gray-100 text-gray-600 transition-colors hover:bg-gray-200 sm:top-5 sm:right-5 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">
                <i data-lucide="x" class="size-5" aria-hidden="true"></i>
            </button>
        @endif
        {{ $slot }}
    </div>
</dialog>
