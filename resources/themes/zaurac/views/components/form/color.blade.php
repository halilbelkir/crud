@props([
    'name'     => null,
    'label'    => null,
    'value'    => null,
    'required' => false,
    'hint'     => null,
    'fallback' => '#1C1A1B',
])

@php
    $error   = $name ? $errors->first(crudFieldKey($name)) : null;
    $current = $value ?? ($name ? old($name) : null);
@endphp

<x-crudPackage::form.field :label="$label" :name="$name" :required="$required" :hint="$hint">
    <span
        x-data="{ color: @js(strtoupper($current ?: $fallback)) }"
        x-effect="$dispatch('color-change', { name: @js($name), color })"
        @class(['color', 'is-invalid' => (bool) $error])
    >
        <input
            type="color"
            @if ($name) name="{{ $name }}" id="{{ $name }}" @endif
            :value="color"
            @input="color = $event.target.value.toUpperCase()"
            aria-label="{{ $label }} seçici"
        >

        <input
            type="text"
            :value="color"
            maxlength="7"
            spellcheck="false"
            autocomplete="off"
            aria-label="{{ $label }} kodu"
            @input="/^#[0-9a-f]{6}$/i.test($event.target.value) && (color = $event.target.value.toUpperCase())"
            @blur="$event.target.value = color"
        >
    </span>
</x-crudPackage::form.field>
