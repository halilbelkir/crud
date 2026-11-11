@props([
    'name'     => null,
    'image'    => false,
    'multiple' => false,
    'required' => false,
    'stored'   => null,
    'count'    => 0,
    'refresh'  => false,
])

@php
    $key    = $name ? crudFieldKey($name) : null;
    $error  = $key ? ($errors->first($key) ?: $errors->first($key . '.*')) : null;
    $noun   = $image ? 'görsel' : 'dosya';
    $action = $multiple ? ($image ? 'Görselleri seç' : 'Dosyaları seç') : ($image ? 'Görsel seç' : 'Dosya seç');
    $empty  = match (true)
    {
        $multiple && $count > 0 => 'Seçilenler mevcut ' . ($image ? 'görsellere' : 'dosyalara') . ' eklenir',
        ! $multiple && filled($stored) => 'Yüklü ' . $noun . ' korunur',
        default => ucfirst($noun) . ' seçilmedi',
    };
@endphp

<div
    data-file-picker
    x-data="{
        files: [],
        pick(input)
        {
            this.files.forEach((file) => file.url && URL.revokeObjectURL(file.url));
            this.files = Array.from(input.files).map((file) => ({ name: file.name, url: file.type.startsWith('image/') ? URL.createObjectURL(file) : null }));
        },
        clear()
        {
            this.$refs.input.value = '';
            this.pick(this.$refs.input);
        },
    }"
    class="upload"
>
    <div @class(['file-box', 'is-invalid' => (bool) $error])>
        <span
            @if ($refresh && $key) data-refresh="picker-{{ $key }}" @endif
            class="file-name"
            x-text="files.length === 0 ? {{ \Illuminate\Support\Js::from($empty) }} : (files.length === 1 ? files[0].name : files.length + ' {{ $noun }} seçildi')"
        >{{ $empty }}</span>

        <span class="file-actions">
            <button type="button" x-show="files.length" x-cloak @click="clear()" class="text-button is-quiet">Temizle</button>

            <label class="text-button">
                {{ $action }}

                <input
                    x-ref="input"
                    type="file"
                    @if ($name) name="{{ $multiple ? $name . '[]' : $name }}" id="{{ $name }}" @endif
                    @if ($multiple) multiple @endif
                    accept="{{ uploadAccept($image ? 'image' : null) }}"
                    @if ($required) required @endif
                    class="sr-only"
                    @change="pick($el)"
                >
            </label>
        </span>
    </div>

    <div x-show="files.some((file) => file.url)" x-cloak class="file-thumbs">
        <template x-for="file in files" :key="file.name">
            <span :title="file.name" class="file-thumb">
                <template x-if="file.url">
                    <img :src="file.url" alt="">
                </template>

                <template x-if="! file.url">
                    <span x-text="file.name.split('.').pop()"></span>
                </template>
            </span>
        </template>
    </div>

    @if ($error)
        <p class="field-error">{{ $error }}</p>
    @endif
</div>
