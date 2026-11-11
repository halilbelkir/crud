@props([
    'percent'  => 0,
    'value'    => null,
    'compact'  => false,
    'segments' => 20,
])

@php
    $filled = (int) round(max(0, min(100, (float) $percent)) / 100 * $segments);
@endphp

<span {{ $attributes->class(['coverage', 'is-compact' => $compact]) }}>
    <span class="coverage-bar" aria-hidden="true">
        @for ($index = 0; $index < $segments; $index++)
            <span @class(['is-off' => $index >= $filled])></span>
        @endfor
    </span>

    <span class="coverage-text">{{ $value }}</span>
</span>
