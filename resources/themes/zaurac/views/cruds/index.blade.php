@php
    use crudPackage\Models\Crud;
    use crudPackage\Support\Permissions;

    $canCreate = Permissions::allows('cruds.create');

    $columns = $scope === 'tables'
        ? [
            [
                'type'     => 'lead',
                'label'    => 'Tablo',
                'width'    => 'minmax(0, 2fr)',
                'sortable' => 'table_name',
                'plain'    => true,
                'class'    => 'is-table',
                'name'     => fn (Crud $crud) => $crud->table_name,
            ],
            [
                'label'    => 'Sütun',
                'width'    => 'minmax(0, 1fr)',
                'sortable' => 'columns_count',
                'value'    => fn (Crud $crud) => $crud->columns_count . ' sütun',
            ],
            [
                'width' => '220px',
                'class' => 'is-create',
                'value' => $canCreate ? 'Modül oluştur →' : null,
                'href'  => fn (Crud $crud) => $canCreate ? route('cruds.create.new', $crud->table_name) : null,
            ],
        ]
        : array_map(fn (array $column) => match (true)
        {
            ($column['type'] ?? null) === 'lead'              => ['width' => 'minmax(0, 2fr)', 'plain' => true, 'class' => 'is-module', 'sub' => fn (Crud $crud) => '/' . $crud->slug, 'tag' => fn (Crud $crud) => $crud->only_edit == 1 ? 'Tek kayıt' : null] + $column,
            ($column['sortable'] ?? null) === 'slug'          => ['label' => 'Tablo', 'width' => 'minmax(0, 1fr)', 'sortable' => 'table_name', 'class' => 'is-mono is-code', 'value' => fn (Crud $crud) => $crud->table_name] + $column,
            ($column['sortable'] ?? null) === 'items_count'   => ['width' => '80px', 'bold' => false, 'value' => fn (Crud $crud) => $crud->items_count . ' alan'] + $column,
            ($column['type'] ?? null) === 'status'            => ['width' => '110px'] + $column,
            default                                           => $column,
        }, $columns);
@endphp

<x-crudPackage::layouts.app
    title="Modüller"
    :breadcrumb="[['label' => 'Yönetim'], ['label' => 'Modüller']]"
    description="Veritabanındaki tablolar. Modülü olan tablo panelde menü olarak görünür; olmayan tablodan yeni modül oluşturulur."
>
    <x-crudPackage::ui.datatable
        heading="Modüller"
        :columns="$columns"
        :rows="$rows"
        :search="['name' => 'q', 'placeholder' => 'Modül veya tablo adı']"
        :filters="[
            ['name' => 'scope', 'label' => 'Tablo türü', 'options' => $scopes, 'display' => 'tabs', 'all' => false, 'current' => 'modules', 'counts' => $scopeCounts, 'sort' => false, 'context' => true],
        ]"
        record-label="modülü"
        :item-label="$scope === 'tables' ? 'tablo' : 'modül'"
        empty-title="Tablo bulunamadı"
        empty-message="Aramanızla eşleşen tablo yok."
    />

    <p class="note">
        @if ($scope === 'tables')
            Modül oluşturulunca tablonun sütunları alan olarak gelir; menüye eklenir ve bütün rollere tam izinle açılır.
        @else
            Pasif modül menüde görünmez; kayıtları silinmez. Kullanıcılar, Yetkiler ve Menü gibi sistem modülleri bu listede yer almaz.
        @endif
    </p>
</x-crudPackage::layouts.app>
