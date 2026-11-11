@props([
    'name'        => null,
    'label'       => null,
    'size'        => 'md',
    'required'    => false,
    'hint'        => null,
    'placeholder' => null,
    'strength'    => false,
])

@php
    $error = $name ? $errors->first(crudFieldKey($name)) : null;

    $rules =
        [
            'hasLength' => 'En az 8 karakter',
            'hasDigit'  => 'Rakam',
            'hasSymbol' => 'Özel karakter',
        ];
@endphp

<div
    x-data="{
        visible: false,
        value: '',
        get hasLength() { return this.value.length >= 8 },
        get hasDigit() { return /[0-9]/.test(this.value) },
        get hasSymbol() { return /[^A-Za-z0-9]/.test(this.value) },
    }"
    class="password-field"
>
    <x-crudPackage::form.field :label="$label" :name="$name" :required="$required" :hint="$hint">
        <x-crudPackage::form.box :size="$size" :error="$error" class="has-reveal">
            <input
                :type="visible ? 'text' : 'password'"
                x-model="value"
                @if ($name) name="{{ $name }}" id="{{ $name }}" @endif
                placeholder="{{ $placeholder ?? $label }}"
                @if ($required) required @endif
                {{ $attributes }}
            >

            <button type="button" class="reveal" :aria-pressed="visible" @click="visible = ! visible" x-text="visible ? 'Gizle' : 'Göster'">Göster</button>
        </x-crudPackage::form.box>
    </x-crudPackage::form.field>

    @if ($strength)
        <ul class="checks">
            @foreach ($rules as $rule => $text)
                <li :class="{{ $rule }} && 'is-ok'">{{ $text }}</li>
            @endforeach
        </ul>
    @endif
</div>
