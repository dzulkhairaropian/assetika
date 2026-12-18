@props(['label' => null, 'hint' => null, 'error' => null, 'type' => 'text', 'id' => null])

@php
    $id ??= $attributes->get('name') ?: 'field-'.Str::uuid();
    $description = $error ?: $hint;
    $field = $attributes->class(['ui-input'])->merge([
        'id' => $id,
        'aria-describedby' => $description ? $id.'-help' : null,
        'aria-invalid' => $error ? 'true' : null,
    ]);
@endphp

@if($label)
    <label class="ui-label" for="{{ $id }}">{{ $label }}</label>
@endif
@if($type === 'select')
    <select {{ $field }}>{{ $slot }}</select>
@else
    <input type="{{ $type }}" {{ $field }}>
@endif
@if($description)
    <p id="{{ $id }}-help" @class(['mt-1.5 text-theme-xs', $error ? 'text-error-700 dark:text-error-300' : 'text-gray-600 dark:text-gray-400'])>
        {{ $description }}
    </p>
@endif
