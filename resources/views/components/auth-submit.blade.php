@props(['label', 'pending'])

<button type="submit" :disabled="submitting"
    class="flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-brand-500 px-4 py-3 text-sm font-medium text-white shadow-theme-xs transition-colors hover:bg-brand-600 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-500 disabled:cursor-wait disabled:opacity-70">
    <span x-show="submitting" x-cloak aria-hidden="true" class="size-4 animate-spin rounded-full border-2 border-white/30 border-t-white motion-reduce:animate-none"></span>
    <span x-text="submitting ? @js($pending) : @js($label)">{{ $label }}</span>
</button>
