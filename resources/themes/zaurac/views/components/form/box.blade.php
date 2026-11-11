@props([
    'size'     => 'md',
    'error'    => null,
    'valid'    => false,
    'disabled' => false,
    'multi'    => false,
])

<div data-box {{ $attributes->class([
    'field-box',
    'is-' . $size,
    'is-multi'    => $multi,
    'is-invalid'  => (bool) $error,
    'is-disabled' => (bool) $disabled,
]) }}>
    {{ $slot }}
</div>
