@php
    use crudPackage\Models\Menu;
    use crudPackage\Models\MenuItem;
    use crudPackage\Support\Permissions;

    $previews = MenuItem::query()
        ->whereIn('menu_id', $menus->pluck('id'))
        ->where('parent_id', 0)
        ->orderBy('order')
        ->get(['menu_id', 'title'])
        ->groupBy('menu_id')
        ->map(fn ($items) => $items->pluck('title')->filter()->take(5)->implode(', '));

    $actions = function (array $items)
    {
        $edit = collect($items)->filter(fn ($item) => is_array($item) && isset($item['drawer']))->map(fn ($item) => ['drawer' => false] + $item);
        $show = collect($items)->filter(fn ($item) => is_array($item) && ! isset($item['drawer']) && ! ($item['danger'] ?? false))->map(fn ($item) => ['label' => 'Detay · sıralama'] + $item);
        $rest = collect($items)->filter(fn ($item) => ! is_array($item) || ($item['danger'] ?? false));

        return $edit->merge($show)->merge($rest)->values()->all();
    };

    $columns = array_map(fn (array $column) => match ($column['type'] ?? null)
    {
        'lead'    => ['width' => 'minmax(0, 2fr)', 'plain' => true, 'class' => 'is-module', 'sub' => null, 'tag' => fn (Menu $menu) => (int) $menu->getKey() === 1 ? 'Sistem' : null] + $column,
        'status'  => ['width' => '110px'] + $column,
        'actions' => ['menu' => fn (Menu $menu) => $actions($column['menu']($menu))] + $column,
        default   => ($column['sortable'] ?? null) === 'items_count'
            ? ['label' => 'Bağlantı', 'width' => '100px', 'bold' => false, 'value' => fn (Menu $menu) => $menu->items_count . ' bağlantı'] + $column
            : $column,
    }, $columns);

    array_splice($columns, 1, 0, [[
        'label' => 'İlk bağlantılar',
        'width' => 'minmax(0, 2fr)',
        'value' => fn (Menu $menu) => $previews[$menu->getKey()] ?? '—',
    ]]);
@endphp

<x-crudPackage::layouts.app
    title="Menüler"
    :breadcrumb="[['label' => 'Yönetim'], ['label' => 'Menüler']]"
    description="Panelin ve sitenin menüleri. Menü bağlantılarını ve sırasını menünün detayında değiştirin."
>
    <x-crudPackage::ui.datatable
        heading="Menüler"
        :columns="$columns"
        :rows="$menus"
        :search="['name' => 'q', 'placeholder' => 'Menü adı']"
        :create="Permissions::allows('menus.create') ? ['label' => 'Menü ekle', 'href' => route('menus.create'), 'drawer' => false] : null"
        record-label="menüyü"
        item-label="menü"
        empty-title="Menü bulunamadı"
        empty-message="Aramanızla eşleşen menü yok."
    />

    <p class="note">Panel menüsü sistemindir: kapatılamaz ve silinemez. Yeni modül oluşturulduğunda bağlantısı bu menüye kendiliğinden eklenir.</p>
</x-crudPackage::layouts.app>
