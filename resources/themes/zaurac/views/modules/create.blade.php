<x-crudPackage::layouts.app
    :title="'Yeni ' . trLower($crud->display_single ?: 'kayıt')"
    :heading="'Yeni ' . trLower($crud->display_single ?: 'kayıt') . '.'"
    :detail="true"
    :breadcrumb="[['label' => $crud->title, 'url' => route($crud->slug . '.index')], ['label' => 'Yeni']]"
>
    @include('crudPackage::modules.form')
</x-crudPackage::layouts.app>
