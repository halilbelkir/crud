@php
    $editing = $menu->exists;
    $heading = $editing ? $menu->title . '.' : 'Yeni menü.';
@endphp

<x-crudPackage::layouts.app
    :title="$editing ? $menu->title . ' düzenle' : 'Yeni menü'"
    :heading="$heading"
    :description="$editing ? 'Menünün adı. Bağlantıları ve sırasını menünün detayında değiştirin.' : 'Menüye bir ad verin. Kaydedince detayına geçilir; bağlantılar orada eklenir.'"
    :breadcrumb="[['label' => 'Menüler', 'url' => route('menus.index')], ['label' => $editing ? $menu->title : 'Yeni menü']]"
>
    <form
        method="POST"
        action="{{ $editing ? route('menus.update', $menu) : route('menus.store') }}"
        class="settings-form"
        x-data="{ dirty: false }"
        @input="dirty = true"
        @change="dirty = true"
    >
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <section class="group">
            <div class="group-head">
                <span class="group-number">01</span>
                <h2 class="group-title">Menü</h2>
                <p class="group-text">Menü listesinde ve detayında görünen ad.</p>
            </div>

            <div class="fields is-pair">
                <x-crudPackage::form.input name="title" label="Başlık" placeholder="Örn. Üst menü" :value="old('title', $menu->title)" required />

                <div class="field is-wide">
                    <div class="notice">
                        @if ($editing)
                            <p>Bağlantıları <a href="{{ route('menus.show', $menu) }}">menünün detayında</a> ekleyin, düzenleyin ve sıralayın.</p>
                        @else
                            <p>Bağlantılar menü kaydedildikten sonra detayında eklenir ve sıralanır.</p>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <div class="save-bar">
            <span class="save-state">
                <span aria-hidden="true" class="dirty-dot" :class="dirty && 'is-on'"></span>
                <span x-text="dirty ? 'Kaydedilmemiş değişiklik var' : 'Değişiklik yok'">Değişiklik yok</span>
            </span>

            <div class="save-actions">
                <x-crudPackage::ui.cancel-button :href="$editing ? route('menus.show', $menu) : route('menus.index')" size="field" />

                <x-crudPackage::ui.button type="submit" size="field">{{ $editing ? 'Kaydet' : 'Menüyü oluştur' }}</x-crudPackage::ui.button>
            </div>
        </div>
    </form>
</x-crudPackage::layouts.app>
