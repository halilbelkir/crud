@php
    $columns = array_map(fn (array $column) => match ($column['type'] ?? null)
    {
        'badge'   => ['label' => 'Rol'] + $column,
        'actions' => ['menu' => fn ($user) => array_map(fn ($item) => is_array($item) && isset($item['drawer']) ? ['drawer' => false] + $item : $item, $column['menu']($user))] + $column,
        default   => $column,
    }, $columns);
@endphp

<x-crudPackage::layouts.app
    title="Kullanıcılar"
    :breadcrumb="[['label' => 'Yönetim'], ['label' => 'Kullanıcılar']]"
    description="Panele giriş yapabilen kişiler. Her kullanıcının neyi görüp değiştirebileceğini rolü belirler."
>
    <x-crudPackage::ui.datatable
        heading="Kullanıcılar"
        :columns="$columns"
        :rows="$users"
        :search="['name' => 'q', 'placeholder' => 'Ad veya e-posta']"
        :filters="[
            ['name' => 'role', 'label' => 'Rol', 'options' => $roles, 'display' => 'tabs', 'counts' => $roleCounts],
        ]"
        :create="\crudPackage\Support\Permissions::allows('users.create') ? ['label' => 'Kullanıcı ekle', 'href' => route('users.create'), 'drawer' => false] : null"
        record-label="kullanıcıyı"
        item-label="kullanıcı"
        empty-title="Kullanıcı bulunamadı"
        empty-message="Aramanıza uyan kullanıcı yok. Filtreleri temizleyip tekrar deneyin."
    />

    <p class="note">Kendi hesabınız bu listede görünmez; <a href="{{ route('profile.edit') }}">Profilim</a> sayfasından düzenlenir.</p>
</x-crudPackage::layouts.app>
