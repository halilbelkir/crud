@props([
    'name'     => null,
    'label'    => null,
    'options'  => [],
    'selected' => null,
    'required' => false,
    'hint'     => null,
    'columns'  => null,
])

@php
    $current = $selected ?? ($name ? old($name) : null) ?? (string) array_key_first($options);
@endphp

<x-crudPackage::form.field :label="$label" :name="$name" :required="$required" :hint="$hint">
    <div
        x-data="{ choice: @js((string) $current) }"
        role="radiogroup"
        style="grid-template-columns: repeat({{ $columns ?? max(1, count($options)) }}, minmax(0, 1fr))"
        {{ $attributes->class('segment') }}
    >
        @foreach ($options as $value => $text)
            <label class="segment-option" :class="choice === @js((string) $value) && 'is-on'">
                <input
                    type="radio"
                    @if ($name) name="{{ $name }}" @endif
                    value="{{ $value }}"
                    x-model="choice"
                    class="sr-only"
                >

                {{ $text }}
            </label>
        @endforeach
    </div>
</x-crudPackage::form.field>
