@props(['href', 'label', 'preview' => false])
@php($menuId = 'pdf-language-'.Illuminate\Support\Str::uuid())
<button type="button" popovertarget="{{ $menuId }}"
        {{ $attributes->class(['inline-flex max-w-full items-center gap-1 rounded-md text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500']) }}>
    <i data-lucide="file-text" class="size-3.5 shrink-0" aria-hidden="true"></i>
    <span class="min-w-0 wrap-anywhere">{{ $label }}</span>
    <i data-lucide="chevron-down" class="size-3.5 shrink-0" aria-hidden="true"></i>
</button>
<div id="{{ $menuId }}" popover="auto" role="group" aria-label="PDF language for {{ $label }}"
     class="fixed inset-auto m-0 w-48 max-w-[calc(100vw-1rem)] rounded-xl border border-gray-200 bg-white p-1 text-left shadow-lg dark:border-gray-700 dark:bg-gray-900"
     data-pdf-languages>
    <p class="px-2.5 py-1.5 text-theme-xs font-medium text-gray-500 dark:text-gray-400">PDF language</p>
    @foreach(App\Support\HandoverLanguage::cases() as $language)
        <a href="{{ url()->query($href, ['lang' => $language->value]) }}" hreflang="{{ $language->value }}"
           @if($preview) target="_blank" rel="noopener" @else download @endif
           class="flex min-h-11 items-center justify-between gap-2 rounded-lg px-2.5 text-theme-sm font-medium text-gray-700 hover:bg-gray-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 dark:text-gray-200 dark:hover:bg-white/5">
            <span lang="{{ $language->value }}">{{ $language->label() }}</span>
            <i data-lucide="{{ $preview ? 'external-link' : 'download' }}" class="size-4 shrink-0 text-gray-500 dark:text-gray-400" aria-hidden="true"></i>
        </a>
    @endforeach
</div>

@pushOnce('scripts', 'handover-languages')
    <script>
        // Native popovers escape scrollable table cells and handle Escape and outside clicks.
        document.addEventListener('toggle', (event) => {
            const menu = event.target;
            if (event.newState !== 'open' || !menu.matches('[data-pdf-languages]')) return;

            const trigger = menu.previousElementSibling;
            const place = () => {
                const rect = trigger.getBoundingClientRect();
                const left = Math.min(rect.left, innerWidth - menu.offsetWidth - 8);
                const top = rect.bottom + menu.offsetHeight + 12 > innerHeight
                    ? rect.top - menu.offsetHeight - 4 : rect.bottom + 4;
                menu.style.left = Math.max(8, left) + 'px';
                menu.style.top = Math.max(8, top) + 'px';
            };
            place();
            const listeners = new AbortController();
            const options = { capture: true, signal: listeners.signal };
            window.addEventListener('resize', place, options);
            window.addEventListener('scroll', place, options);
            menu.addEventListener('click', (event) => {
                if (event.target.closest('a')) menu.hidePopover();
            }, options);
            menu.addEventListener('beforetoggle', () => listeners.abort(), { once: true });
        }, true);
    </script>
@endPushOnce
