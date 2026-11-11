<x-crudPackage::layouts.app
    :title="$crud->display_single . ' düzenle'"
    :heading="$title ?? $crud->display_single"
    :meta="$value->updated_at ? 'Son güncelleme ' . $value->updated_at->format('d.m.Y H:i') : null"
    :detail="true"
    :breadcrumb="$crud->only_edit == 1
        ? [['label' => $crud->title]]
        : [['label' => $crud->title, 'url' => route($crud->slug . '.index')], ['label' => 'Düzenle']]"
>
    @include('crudPackage::modules.form')
</x-crudPackage::layouts.app>
