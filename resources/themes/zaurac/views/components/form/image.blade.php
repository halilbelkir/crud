@props([
    'name'      => null,
    'label'     => null,
    'value'     => null,
    'hint'      => null,
    'accept'    => 'image/jpeg,image/png,image/webp',
    'removable' => true,
    'empty'     => 'Görsel seçilmedi',
    'badge'     => null,
    'badgeWhen' => null,
    'fallback'  => null,
    'pick'      => 'Görsel seç',
])

@php
    $error = $name ? $errors->first(crudFieldKey($name)) : null;
    $path  = $value ? basename(parse_url($value, PHP_URL_PATH) ?: $value) : null;
    $note  = $path ?? ($fallback || isset($placeholder) ? $empty : '—');
@endphp

<x-crudPackage::form.field :label="$label" :name="$name" :hint="$hint" :badge="$badge" :badge-when="$badgeWhen" {{ $attributes->only(['x-show', 'x-cloak']) }}>
    <div x-data="{ current: @js($value), base: @js($fallback), preview: @js($value ?? $fallback), file: '', removed: false }" {{ $attributes->except(['x-show', 'x-cloak'])->class('upload') }}>
        <div @class(['preview', 'is-invalid' => (bool) $error])>
            <template x-if="preview">
                <img :src="preview" alt="">
            </template>

            <template x-if="! preview">
                @isset($placeholder)
                    {{ $placeholder }}
                @else
                    <span class="preview-empty">{{ $empty }}</span>
                @endisset
            </template>
        </div>

        <div class="file-row">
            <span class="file-name" x-text="file || (removed ? 'Görsel kaldırılacak' : @js($note))">{{ $note }}</span>

            <span class="file-actions">
                @if ($name && $removable)
                    <label x-show="current && ! file" class="text-button is-quiet">
                        <input
                            type="checkbox"
                            name="{{ crudFieldName($name, '_remove') }}"
                            value="1"
                            class="sr-only"
                            x-on:change="removed = $el.checked; preview = $el.checked ? base : current"
                        >
                        <span x-text="removed ? 'Geri al' : 'Kaldır'">Kaldır</span>
                    </label>
                @endif

                <label class="text-button">
                    <span x-text="(current && ! removed) || file ? 'Değiştir' : @js($pick)">{{ $value ? 'Değiştir' : $pick }}</span>

                    <input
                        type="file"
                        @if ($name) name="{{ $name }}" id="{{ $name }}" @endif
                        accept="{{ $accept }}"
                        class="sr-only"
                        @change="file = $el.files[0]?.name ?? ''; preview = $el.files[0] ? URL.createObjectURL($el.files[0]) : (current ?? base)"
                    >
                </label>
            </span>
        </div>
    </div>
</x-crudPackage::form.field>
