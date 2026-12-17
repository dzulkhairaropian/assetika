@props(['name', 'label', 'required' => false])
<div {{ $attributes->class(['asset-field']) }}>
    <label for="{{ $name }}">{{ $label }}@if($required) *@endif</label>
    {{ $slot }}
    @error($name)
        <p class="text-xs text-error-700 dark:text-error-400" role="alert">{{ $message }}</p>
    @enderror
</div>
