@props([
    'source' => null, 'value' => null, 'editable' => false, 'name' => 'product_key',
    'label' => 'product key', 'placeholder' => 'XXXXX-XXXXX-XXXXX-XXXXX-XXXXX',
    'inputClass' => 'h-9 w-full rounded-lg border border-gray-200 bg-gray-50 pl-3 font-mono text-xs text-gray-800 placeholder:font-sans focus:border-brand-500 focus:bg-white dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200',
])
<div class="flex min-w-0 items-center gap-1 {{ $editable ? 'relative' : 'max-w-72' }}"
     x-data="{
        visible: false, busy: false, cancelled: false, failed: false, key: '',
        hide() { this.visible = false; this.cancelled = true; this.key = '' },
        async toggle(url) {
            if (this.busy) return
            if (this.visible) return this.hide()
            if (!url) { this.visible = true; return }
            this.busy = true
            this.cancelled = false
            this.failed = false
            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' })
                if (!response.ok) throw new Error()
                const data = await response.json()
                if (!this.cancelled && !document.hidden) {
                    this.key = data.product_key
                    this.visible = true
                }
            } catch {
                this.failed = !this.cancelled
            } finally {
                this.busy = false
            }
        }
     }"
     @keydown.escape.window="if (visible || busy) hide()" @visibilitychange.document="if (document.hidden) hide()" @pagehide.window="hide()">
    @if($editable)
        <input id="{{ $name }}" type="password" :type="visible ? 'text' : 'password'" name="{{ $name }}"
               value="{{ $value }}" placeholder="{{ $placeholder }}" autocomplete="new-password" spellcheck="false" maxlength="255"
               class="{{ $inputClass }} pr-10">
    @else
        <span x-show="!visible" aria-label="Hidden {{ $label }}" class="font-mono text-xs tracking-wider text-gray-500 dark:text-gray-400">••••••••••</span>
        <span x-cloak x-show="visible" @if($source) x-text="key" @endif class="select-all font-mono text-xs break-all whitespace-normal text-gray-800 dark:text-gray-200 print:hidden">{{ $value }}</span>
    @endif
    <button type="button" data-source="{{ $source }}" @click="toggle($el.dataset.source)" :aria-disabled="busy" :aria-busy="busy" :aria-pressed="visible"
            aria-label="Show {{ $label }}" :aria-label="(visible ? 'Hide ' : 'Show ') + @js($label)"
            :title="(visible ? 'Hide ' : 'Show ') + @js($label)"
            class="{{ $editable ? 'absolute right-1' : '' }} grid size-8 shrink-0 place-items-center rounded-lg text-gray-600 hover:bg-gray-100 hover:text-brand-600 aria-disabled:opacity-50 dark:text-gray-400 dark:hover:bg-gray-800 print:hidden">
        <span x-show="!visible" aria-hidden="true"><i data-lucide="eye" class="size-4"></i></span>
        <span x-show="visible" x-cloak aria-hidden="true"><i data-lucide="eye-off" class="size-4"></i></span>
    </button>
    <span x-show="failed" x-cloak role="alert" class="text-xs whitespace-normal text-error-600 dark:text-error-400">Could not load key. Try again.</span>
</div>
