@php
    $label    = $attributes->get('caption') ?? $attributes->get('label');
    $required = (bool) $attributes->get('required');
    $info     = $attributes->get('info');
    $hidden   = (bool) $attributes->get('hidden');
    $wide     = (bool) $attributes->get('wide');
    $span     = $attributes->get('span');
@endphp

<div data-form-cell @class(['field', 'is-wide' => $wide, 'is-hidden' => $hidden]) @if ($span) style="--span: {{ (int) $span }}" @endif>
    @if ($label && ! $hidden)
        <label class="field-label" @if ($for = $attributes->get('for')) for="{{ $for }}" @endif>
            <span>{{ $label }}@if ($required) <em>*</em>@endif</span>
        </label>
    @endif

    {{ $slot }}

    @if ($info && ! $hidden)
        <span class="field-hint">{!! $info !!}</span>
    @endif
</div>
