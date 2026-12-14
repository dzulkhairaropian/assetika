@props(['name', 'label', 'type' => 'text', 'value' => null, 'autocomplete' => null, 'placeholder' => null, 'hint' => null])

<div @if ($type === 'password') x-data="{ showPassword: false }" @endif>
    <label for="{{ $name }}" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
        {{ $label }} <span aria-hidden="true" class="text-error-600 dark:text-error-400">*</span>
    </label>
    <div class="relative">
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
            @if ($type === 'password') :type="showPassword ? 'text' : 'password'" @else value="{{ $value }}" @endif
            autocomplete="{{ $autocomplete }}" placeholder="{{ $placeholder }}" required
            aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
            @if ($hint || $errors->has($name)) aria-describedby="{{ $hint ? $name.'-hint' : '' }} {{ $errors->has($name) ? $name.'-error' : '' }}" @endif
            {{ $attributes->class(['h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-base text-gray-900 shadow-theme-xs placeholder:text-gray-500 transition-colors focus:ring-4 focus:outline-none dark:text-white/90 dark:placeholder:text-gray-400 sm:text-sm', 'pr-12' => $type === 'password', 'border-error-500 focus:border-error-500 focus:ring-error-500/15 dark:border-error-400' => $errors->has($name), 'border-gray-300 focus:border-brand-500 focus:ring-brand-500/15 dark:border-gray-600' => ! $errors->has($name)]) }} />
        @if ($type === 'password')
            <button type="button" @click="showPassword = !showPassword" aria-label="Show password"
                :aria-label="showPassword ? 'Hide password' : 'Show password'" :aria-pressed="showPassword"
                aria-controls="{{ $name }}"
                class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-lg text-gray-500 hover:text-gray-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500 dark:text-gray-400 dark:hover:text-white">
                <i data-lucide="eye" x-show="!showPassword" aria-hidden="true" class="size-5"></i>
                <i data-lucide="eye-off" x-show="showPassword" x-cloak aria-hidden="true" class="size-5"></i>
            </button>
        @endif
    </div>
    @if ($hint)
        <p id="{{ $name }}-hint" class="mt-2 text-sm text-gray-500 dark:text-gray-400">{{ $hint }}</p>
    @endif
    @error($name)
        <p id="{{ $name }}-error" class="mt-2 text-sm text-error-600 dark:text-error-400">{{ $message }}</p>
    @enderror
</div>
