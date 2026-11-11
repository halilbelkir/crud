@props([
    'label'     => null,
    'name'      => null,
    'required'  => false,
    'hint'      => null,
    'badge'     => null,
    'badgeWhen' => null,
    'aside'     => null,
])

@php
    $error = $name ? $errors->first(crudFieldKey($name)) : null;
@endphp

<div data-field data-form-cell {{ $attributes->class('field') }}>
    @if ($label)
        <label @if ($name) for="{{ $name }}" @endif class="field-label">
            <span>{{ $label }}@if ($required) <em>*</em>@endif</span>

            @if ($badge)
                <span class="theme-label" @if ($badgeWhen) x-show="{{ $badgeWhen }}" @endif>{{ $badge }}</span>
            @endif

            {{ $aside }}
        </label>
    @endif

    {{ $slot }}

    @if ($error)
        <p class="field-error">{{ $error }}</p>
    @elseif ($hint)
        <p class="field-hint">{{ $hint }}</p>
    @endif
</div>
