@props([
    'percent' => 0,
    'value'   => null,
    'compact' => false,
])

@php
    $percent = (int) $percent;
@endphp

<span {{ $attributes->class(['flex items-center gap-2', 'ml-auto shrink-0' => $compact]) }}>
    <span @class(['font-label font-semibold', 'text-ink' => $compact])>{{ $value }}</span>

    <span @class(['h-1.5 rounded-[3px] bg-line-soft overflow-hidden', 'w-[46px]' => $compact, 'w-14' => ! $compact])>
        <span @class(['block h-full rounded-[3px]', 'bg-primary' => $compact || $percent > 0, 'bg-line-soft' => ! $compact && $percent === 0]) style="width: {{ $percent }}%"></span>
    </span>
</span>
