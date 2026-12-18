<section class="ui-panel ui-panel-body" x-data="{
    message: '',
    hex(token) {
        const color = getComputedStyle(document.documentElement).getPropertyValue('--color-' + token).trim();
        return (color.length === 4 ? '#' + [...color.slice(1)].map(c => c + c).join('') : color).toUpperCase();
    },
    async copy(token) {
        const color = this.hex(token);
        try {
            await navigator.clipboard.writeText(color);
            this.message = color + ' copied';
        } catch {
            this.message = 'Select and copy ' + color;
        }
    }
}">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
        <h2 class="ui-title">Color palette</h2>
        <p class="ui-muted select-text" role="status" x-text="message || 'Select a swatch to copy its hex code.'"></p>
    </div>
    <div class="grid grid-cols-4 gap-x-2 gap-y-4 sm:grid-cols-6 lg:grid-cols-12">
        @foreach([25, 50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950] as $shade)
            <button type="button" class="group min-w-0 cursor-pointer rounded-lg text-left"
                aria-label="Copy brand {{ $shade }} color" @click="copy('brand-{{ $shade }}')">
                <span class="mb-2 block h-16 rounded-lg ring-1 ring-black/5 ring-inset group-hover:ring-2 group-hover:ring-gray-400 sm:h-20 dark:ring-white/10"
                    style="background-color: var(--color-brand-{{ $shade }})"></span>
                <span class="flex items-center gap-1 font-medium">{{ $shade }}
                    @if($shade === 500)
                        <i data-lucide="check-circle" class="size-3.5 text-brand-600 dark:text-brand-400" aria-hidden="true"></i>
                    @endif
                </span>
                <span class="ui-meta block tabular-nums" x-text="hex('brand-{{ $shade }}')"></span>
            </button>
        @endforeach
    </div>
    <div class="mt-5 grid grid-cols-2 gap-4 border-t border-gray-100 pt-5 sm:grid-cols-3 lg:grid-cols-6 dark:border-gray-800">
        @foreach(['brand-500' => 'Primary', 'success-500' => 'Success', 'warning-500' => 'Warning', 'error-500' => 'Error', 'blue-light-500' => 'Info', 'gray-500' => 'Neutral'] as $token => $label)
            <button type="button" class="group flex min-h-11 items-center gap-2.5 rounded-lg text-left" @click="copy('{{ $token }}')" aria-label="Copy {{ $label }} color">
                <span class="size-9 shrink-0 rounded-lg ring-1 ring-black/5 ring-inset group-hover:ring-2 group-hover:ring-gray-400 dark:ring-white/10" style="background-color: var(--color-{{ $token }})"></span>
                <span class="font-medium">{{ $label }}<span class="ui-meta block font-normal tabular-nums" x-text="hex('{{ $token }}')"></span></span>
            </button>
        @endforeach
    </div>
</section>

<div class="grid gap-5 md:gap-6 lg:grid-cols-5">
    <section class="ui-panel ui-panel-body lg:col-span-3">
        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
            <h2 class="ui-title">Typography</h2>
            <span class="ui-muted">Outfit &amp; JetBrains Mono</span>
        </div>
        <dl class="divide-y divide-gray-100 dark:divide-gray-800">
            @foreach([
                ['Metric', 'ui-metric', '1,284'],
                ['Page title', 'ui-page-title', 'IT Fleet Operations'],
                ['Section title', 'ui-title', 'Asset Distribution'],
                ['Body', 'text-theme-sm', 'Equipment assigned to your department'],
                ['Label', 'text-theme-sm font-medium', 'Operating Company'],
                ['Secondary', 'ui-meta', 'Last updated 5 minutes ago'],
                ['Identifier', 'font-mono text-theme-xs font-medium', 'DB/NB/261215/001'],
            ] as [$name, $class, $example])
                <div class="grid grid-cols-[1fr_auto] items-center gap-x-3 gap-y-1 py-3 sm:grid-cols-[6rem_1fr_auto]" x-data>
                    <dt class="ui-muted">{{ $name }}</dt>
                    <dd class="max-sm:order-last max-sm:col-span-2 {{ $class }}">{{ $example }}</dd>
                    <dd class="ui-meta tabular-nums" x-data="{
                        measure() {
                            const style = getComputedStyle(this.$el.previousElementSibling);
                            this.$el.textContent = style.fontSize + ' / ' + style.lineHeight + ' · ' + style.fontWeight;
                        }
                    }" x-init="measure()" @resize.window.debounce="measure()"></dd>
                </div>
            @endforeach
        </dl>
    </section>

    <section class="ui-panel ui-panel-body lg:col-span-2">
        <h2 class="ui-title">Spacing</h2>
        <div class="mt-4 space-y-3">
            @foreach([4, 8, 12, 16, 20, 24, 32] as $size)
                <div class="flex items-center gap-3">
                    <span class="ui-muted w-11 tabular-nums">{{ $size }} px</span>
                    <span class="h-2.5 rounded-sm bg-brand-500" style="width: calc(var(--spacing) * {{ $size / 4 }})"></span>
                    <code class="ui-meta ml-auto">gap-{{ $size / 4 }}</code>
                </div>
            @endforeach
        </div>
        <h3 class="mt-5 border-t border-gray-100 pt-5 font-semibold dark:border-gray-800">Corners and shadows</h3>
        <div class="mt-4 grid grid-cols-3 gap-3">
            @foreach(['rounded-control shadow-theme-xs' => 'Control', 'rounded-panel shadow-theme-sm' => 'Panel', 'rounded-3xl shadow-theme-lg' => 'Dialog'] as $style => $label)
                <div class="text-center">
                    <div class="grid h-14 place-items-center border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800 {{ $style }}" x-data x-init="$el.textContent = getComputedStyle($el).borderTopLeftRadius"></div>
                    <p class="ui-meta mt-2">{{ $label }}</p>
                </div>
            @endforeach
        </div>
    </section>
</div>
