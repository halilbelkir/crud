@props([
    'name'     => null,
    'label'    => null,
    'value'    => 1,
    'checked'  => false,
    'hint'     => null,
    'onLabel'  => null,
    'offLabel' => null,
    'compact'  => false,
])

@php
    $choices =
        [
            'on'  => $onLabel ?? 'Açık',
            'off' => $offLabel ?? 'Kapalı',
        ];

    $caption = $onLabel && $offLabel ? null : $label;
@endphp

<div
    x-data="{
        on: {{ $checked ? 'true' : 'false' }},

        pick(state)
        {
            if (this.on === state)
            {
                return;
            }

            this.on = state;
            this.$nextTick(() => this.$refs.box.dispatchEvent(new Event('change', { bubbles: true })));
        },
    }"
    {{ $attributes->class('field') }}
>
    @if ($name)
        <input type="hidden" name="{{ $name }}" value="0">
    @endif

    <input
        type="checkbox"
        x-ref="box"
        @if ($name) name="{{ $name }}" id="{{ $name }}" @endif
        value="{{ $value }}"
        @checked($checked)
        x-model="on"
        class="sr-only"
        tabindex="-1"
        aria-hidden="true"
    >

    @if ($caption)
        <span class="field-label"><span>{{ $caption }}</span></span>
    @endif

    @if ($compact)
        <button
            type="button"
            role="switch"
            class="state"
            :class="on && 'is-on'"
            :aria-checked="on ? 'true' : 'false'"
            x-text="on ? @js($choices['on']) : @js($choices['off'])"
            @click="pick(! on)"
        >{{ $checked ? $choices['on'] : $choices['off'] }}</button>
    @else
        <div class="segment" role="radiogroup" @if ($caption) aria-label="{{ $caption }}" @endif>
            <button type="button" role="radio" :aria-checked="on ? 'true' : 'false'" :class="on && 'is-on'" @click="pick(true)">{{ $choices['on'] }}</button>
            <button type="button" role="radio" :aria-checked="on ? 'false' : 'true'" :class="on || 'is-on'" @click="pick(false)">{{ $choices['off'] }}</button>
        </div>
    @endif

    @if ($hint)
        <p class="field-hint">{{ $hint }}</p>
    @endif
</div>
