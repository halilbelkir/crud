@props([
    'name'      => null,
    'label'     => null,
    'options'   => [],
    'selected'  => null,
    'size'      => 'md',
    'required'  => false,
    'hint'      => null,
    'placeholder' => null,
    'searchable'  => null,
    'sort'        => true,
    'multiple'    => false,
    'icons'       => false,
    'aside'       => null,
])

@php
    $error   = $name ? $errors->first(crudFieldKey($name)) : null;
    $current = $selected ?? ($name ? old($name) : null);

    $items = [];

    foreach ($sort ? \crudPackage\Support\Sort::options($options) : $options as $key => $option)
    {
        $items[] = [
            'value' => (string) $key,
            'label' => (string) $option,
            'icon'  => $icons ? \Illuminate\Support\Facades\Blade::render('<x-crudPackage::ui.icon :name="$icon" :size="17" />', ['icon' => (string) $key]) : null,
        ];
    }

    $prompt   = $placeholder ?? ($label ? $label . ' seçin' : 'Seçin');
    $withText = $searchable ?? count($items) > 10;
    $locked   = $attributes->has('disabled') || $attributes->has('readonly');
    $finder   = trim(preg_replace('/\s*seçin$/u', '', $prompt)) . ' ara';
@endphp

<x-crudPackage::form.field :label="$label" :name="$name" :required="$required" :hint="$hint" :aside="$aside">
    <div
        x-data="searchSelect({
            items: @js($items),
            value: @js($multiple ? array_map('strval', (array) $current) : (string) $current),
            multiple: @js((bool) $multiple),
            placeholder: @js($prompt),
            searchable: @js($withText),
            locked: @js($locked),
        })"
        @if ($name) data-select="{{ $name }}" @endif
        x-on:options-set="load($event.detail)"
        x-on:option-pick="commit($event.detail)"
        @keydown.escape.stop="hide()"
        @click.away="hide()"
        {{ $attributes->class('relative') }}
    >
        @if ($multiple)
            @if ($name)
                <input type="hidden" name="{{ $name }}" value="" :disabled="value.length > 0">
            @endif

            <template x-for="item in value" :key="item">
                <input type="hidden" @if ($name) name="{{ $name }}[]" @endif :value="item">
            </template>

            <div
                @class(['chips', 'is-invalid' => (bool) $error, 'is-disabled' => $locked])
                :class="open && 'is-open'"
                @click="locked || ($refs.search.focus(), show())"
            >
                <template x-for="item in items.filter((option) => chosen(option.value))" :key="item.value">
                    <span class="chip">
                        <span x-text="item.label"></span>

                        <button
                            type="button"
                            x-show="! locked"
                            :aria-label="item.label + ' seçimini kaldır'"
                            @click.stop="choose(item)"
                        >×</button>
                    </span>
                </template>

                <input
                    type="text"
                    x-ref="search"
                    @if ($name) id="{{ $name }}" @endif
                    autocomplete="off"
                    placeholder="{{ $finder }}"
                    aria-label="{{ $finder }}"
                    class="chips-input"
                    :value="query"
                    x-show="! locked"
                    @input="open || $el.closest('.chips').click(); search($event.target.value)"
                    @keydown.down.prevent="open ? move(1) : $el.closest('.chips').click()"
                    @keydown.up.prevent="open && move(-1)"
                    @keydown.enter.prevent="pick()"
                    @keydown.tab="hide()"
                >
            </div>
        @else
            <input type="hidden" x-ref="input" @if ($name) name="{{ $name }}" @endif :value="value">

            <x-crudPackage::form.box
                :size="$size"
                :error="$error"
                :disabled="$attributes->has('disabled')"
                ::class="[locked ? '' : 'cursor-pointer', open && 'is-open']"
                @click="toggle()"
            >
                @if ($icons)
                    <span x-show="current?.icon" class="shrink-0 flex text-ink" x-html="current?.icon"></span>
                @endif

                <span
                    @if ($name) id="{{ $name }}" @endif
                    class="flex-1 min-w-0 truncate text-[15px]"
                    :class="label ? 'text-ink' : 'text-faint'"
                    x-text="label || placeholder"
                ></span>

                <x-crudPackage::ui.icon name="chevron-down" :size="16" class="shrink-0 text-muted transition-transform" ::class="open && 'rotate-180 text-primary'" x-show="! locked" />
            </x-crudPackage::form.box>
        @endif

        <div
            x-show="open"
            x-cloak
            x-ref="panel"
            :style="anchored"
            class="z-50 select-menu"
        >
            <x-crudPackage::ui.select-panel :with-text="$withText && ! $multiple" :empty-label="$required || $multiple ? null : $prompt" />
        </div>
    </div>
</x-crudPackage::form.field>
