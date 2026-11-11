@php
    use crudPackage\Models\Crud;

    $slugs   = Crud::whereIn('id', array_keys($cruds))->pluck('slug', 'id')->all();
    $dynamic = (bool) old('dynamic_route', $item->exists ? $item->dynamic_route : 1);
@endphp

<form
    method="POST"
    action="{{ $item->exists ? route('menus.items.update', $item) : route('menus.items.store', $menu) }}"
    class="sheet-form"
    x-data="{
        dynamic: @js($dynamic),
        slugs: @js($slugs),
        screens: @js($cruds),

        useScreen(event)
        {
            const id = event.target.value;

            if (! this.slugs[id])
            {
                return;
            }

            const form = event.target.form;

            form.elements.title.value = this.screens[id];
            form.elements.route.value = this.slugs[id] + '.index';
            form.elements.dynamic_route.checked = true;
            this.dynamic = true;
        },
    }"
>
    @csrf
    @if ($item->exists)
        @method('PUT')
    @endif

    <input type="hidden" name="icon" value="{{ old('icon', $item->icon) }}">

    <x-crudPackage::form.select
        name="crud_id"
        label="Ekran"
        :options="$cruds"
        :selected="old('crud_id', $crudId ?? null)"
        placeholder="Seçilmedi"
        hint="Paneldeki bir ekranı seçerseniz başlık ve adres kendiliğinden dolar."
        @change="useScreen($event)"
    />

    <div class="fields is-pair">
        <x-crudPackage::form.input name="title" label="Başlık" placeholder="Başlık" :value="old('title', $item->title)" />

        <x-crudPackage::form.input
            name="route"
            label="Adres"
            class="is-code"
            :value="old('route', $item->route)"
            ::placeholder="dynamic ? 'projects.index' : '/hakkimizda'"
            placeholder="projects.index"
        />
    </div>

    <x-crudPackage::form.select
        name="parent_id"
        label="Grup"
        :options="$parents"
        :selected="old('parent_id', $item->parent_id ?: null)"
        placeholder="Grupsuz · üst seviye"
        hint="Grup ve sıra menünün detayında da değiştirilebilir."
    />

    <div class="sheet-checks">
        <x-crudPackage::form.checkbox
            name="dynamic_route"
            label="Route adı"
            :checked="$dynamic"
            hint="Adres bir route adıdır (projects.index). Kapalıysa adres olduğu gibi kullanılır (/hakkimizda, https://…)."
            @change="dynamic = $event.target.checked"
        />

        <x-crudPackage::form.checkbox
            name="target"
            label="Yeni sekme"
            :checked="(bool) old('target', $item->target ?? 0)"
            hint="Bağlantı yeni sekmede açılır. Site dışı adresler için."
        />

        <x-crudPackage::form.checkbox
            name="special"
            label="Özel menü"
            :checked="(bool) old('special', $item->special ?? 0)"
            hint="Bağlantı Yetkiler ekranında “Özel menüler” altında satır olur; yalnızca izin verilen roller görür."
        />
    </div>

    <div class="sheet-foot">
        <button type="button" class="sheet-button is-ghost" @click="$dispatch('form-drawer-close')">Vazgeç</button>
        <button type="submit" class="sheet-button">{{ $item->exists ? 'Kaydet' : 'Bağlantıyı ekle' }}</button>
    </div>
</form>
