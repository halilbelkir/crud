@props([
    'name'     => null,
    'label'    => null,
    'value'    => 1,
    'checked'  => false,
    'hint'     => null,
    'size'     => 'md',
    'wrapper'  => '',
    'required' => false,
])

<label data-check @class(['check', 'is-sm' => $size === 'sm', $wrapper => $wrapper !== ''])>
    <input
        type="checkbox"
        @if ($name) name="{{ $name }}" id="{{ $name }}" @endif
        value="{{ $value }}"
        @checked($checked)
        @if ($required) required @endif
        {{ $attributes->class('check-input') }}
    >

    <span data-check-box class="check-box" aria-hidden="true"></span>

    <span class="check-text">
        @if ($label)
            <span class="check-label">{{ $label }}</span>
        @endif

        @if ($hint)
            <span class="check-hint">{{ $hint }}</span>
        @endif

        {{ $slot }}
    </span>
</label>
