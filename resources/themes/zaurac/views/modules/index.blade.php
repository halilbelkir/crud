@php
    $plural      = $crud->display_plural ?: $crud->title;
    $description = trim(html_entity_decode(strip_tags((string) $crud->content)));
@endphp

<x-crudPackage::layouts.app
    :title="$plural"
    :breadcrumb="[['label' => $crud->title]]"
    :description="$description !== '' ? $description : null"
>
    <x-crudPackage::ui.datatable
        :heading="$plural"
        :subheading="$total . ' kayıt'"
        :columns="$columns"
        :rows="$rows"
        :total="$total"
        :search="$search->isNotEmpty() ? ['name' => 'q', 'placeholder' => $search->pluck('title')->take(2)->implode(' veya ') . ' ara'] : null"
        :create="\crudPackage\Support\Permissions::allows($crud->slug . '.create') ? ['label' => trUcfirst(trLower($crud->display_single ?: 'kayıt')) . ' ekle', 'href' => route($crud->slug . '.create')] : null"
        :record-label="'bu ' . trLower($crud->display_single ?: 'kaydı')"
        :item-label="trLower($crud->display_single ?: 'kayıt')"
        :empty-title="$plural . ' boş'"
        empty-message="Aramanıza uyan kayıt yok veya henüz kayıt eklenmemiş."
    />
</x-crudPackage::layouts.app>
