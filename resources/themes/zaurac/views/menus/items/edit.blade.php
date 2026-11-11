<x-crudPackage::layouts.app
    :title="$item->exists ? $item->title : 'Bağlantı ekle'"
    :heading="($item->exists ? $item->title : 'Bağlantı ekle') . '.'"
    :description="$menu->title . ' menüsünün bağlantısı. Grup ve sıra menünün detayında da değiştirilebilir.'"
    :breadcrumb="[['label' => 'Menüler', 'url' => route('menus.index')], ['label' => $menu->title, 'url' => route('menus.show', $menu)], ['label' => $item->exists ? 'Düzenle' : 'Bağlantı ekle']]"
>
    <div class="sheet-page">
        @include('crudPackage::menus.items.form')
    </div>
</x-crudPackage::layouts.app>
