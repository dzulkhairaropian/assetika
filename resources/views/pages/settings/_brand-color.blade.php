@php
    $default = config('app.brand_color');
    $initial = old('brand_color', $settings['brand_color']);
    $initial = is_string($initial) ? strtoupper($initial) : strtoupper($settings['brand_color']);
    $presets = [
        $default => 'TailAdmin Indigo (default)',
        '#f96300' => 'Assetika Orange',
        '#2563eb' => 'Royal Blue',
        '#0f766e' => 'Deep Teal',
        '#059669' => 'Emerald',
        '#7c3aed' => 'Violet',
        '#334155' => 'Graphite',
    ];
@endphp
<div class="min-w-0 space-y-2 border-t border-gray-100 pt-4 lg:col-span-2 dark:border-gray-800"
     x-data="{
         hex: @js($initial),
         thresholds: @js(\App\Support\BrandPalette::labelThresholds()),
         get valid() { return /^#[0-9a-f]{6}$/i.test(this.hex) },
         get color() { return this.valid ? this.hex.toLowerCase() : @js($settings['brand_color']) },
         get labelColor() {
             const [r, g, b] = this.color.slice(1).match(/../g).map(pair => {
                 const c = parseInt(pair, 16) / 255;
                 return c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
             });
             const light = 0.2126 * r + 0.7152 * g + 0.0722 * b;
             if (light >= this.thresholds.ink) return '#101828';
             return light <= this.thresholds.white ? '#ffffff' : '#000000';
         }
     }">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <label for="brand-color" class="text-xs font-medium text-gray-700 dark:text-gray-300">Primary Color <span class="text-error-500">*</span></label>
        <button type="button" @click="hex = @js(strtoupper($default))" class="text-xs font-semibold text-brand-600 hover:underline dark:text-brand-400">
            Reset to default
        </button>
    </div>
    <div class="flex flex-wrap items-center gap-3">
        <div class="flex h-10 items-center gap-2 rounded-lg border border-gray-200 bg-gray-50 px-2 focus-within:border-brand-500 dark:border-gray-700 dark:bg-gray-950">
            <input type="color" aria-label="Choose primary color" value="{{ $settings['brand_color'] }}"
                   :value="color" @input="hex = $event.target.value.toUpperCase()"
                   class="size-8 cursor-pointer rounded-md border-0 bg-transparent p-0">
            <input type="text" id="brand-color" name="brand_color" value="{{ $initial }}" :value="hex"
                   @input="hex = $event.target.value.trim().replace(/^([0-9a-f]{6})$/i, '#$1').toUpperCase()"
                   aria-describedby="brand-help brand-error" :aria-invalid="!valid" required pattern="#[0-9a-fA-F]{6}"
                   title="Use # followed by six hexadecimal digits." placeholder="{{ strtoupper($default) }}" spellcheck="false" autocomplete="off"
                   class="w-24 border-0 bg-transparent p-0 font-mono text-sm uppercase text-gray-900 focus:outline-none focus:ring-0 dark:text-white">
        </div>
        <div role="group" aria-label="Color presets" class="flex flex-wrap items-center gap-1">
            @foreach($presets as $value => $name)
                <button type="button" title="{{ $name }} · {{ strtoupper($value) }}" aria-label="{{ $name }}"
                        :aria-pressed="valid && color === '{{ $value }}'" @click="hex = '{{ strtoupper($value) }}'"
                        class="grid size-8 place-items-center rounded-full border-2 border-transparent aria-pressed:border-gray-800 dark:aria-pressed:border-white">
                    <span class="size-5 rounded-full" style="background-color: {{ $value }}"></span>
                </button>
            @endforeach
        </div>
        <span x-cloak :style="{ backgroundColor: color, color: labelColor }"
              class="inline-flex h-9 items-center rounded-lg px-4 text-xs font-semibold ring-1 ring-black/10 ring-inset sm:ml-auto dark:ring-white/20">
            Button Preview
        </span>
    </div>
    <p id="brand-help" class="text-xs leading-5 text-gray-500 dark:text-gray-400">
        Pick a color or enter a HEX code. Save to update buttons, navigation and charts for all users.
    </p>
    <p id="brand-error" role="alert" x-show="!valid" x-cloak class="text-xs text-red-700 dark:text-red-400">
        {{ $errors->first('brand_color') ?: 'Enter a six-digit HEX color such as '.strtoupper($default).'.' }}
    </p>
</div>
