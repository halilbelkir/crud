@php
    use crudPackage\Models\RoleGroup;
    use crudPackage\Support\Actions;
    use crudPackage\Support\Permissions;

    $roleGroups->load('roles');

    $access = $roleGroups->getCollection()->mapWithKeys(function (RoleGroup $roleGroup)
    {
        $coverage = Permissions::coverage($roleGroup);
        $complete = $coverage['grantedPermissions'] === $coverage['permissions'];

        return [
            $roleGroup->getKey() =>
                [
                    'percent' => $coverage['permissions'] > 0 ? $coverage['grantedPermissions'] / $coverage['permissions'] * 100 : 0,
                    'text'    => $complete ? 'Tüm izinler' : $coverage['grantedPermissions'] . ' / ' . $coverage['permissions'] . ' izin',
                ],
        ];
    });

    $admin = fn (RoleGroup $roleGroup) => (int) $roleGroup->getKey() === 1;

    $columns =
        [
            [
                'type'     => 'lead',
                'label'    => 'Rol',
                'width'    => 'minmax(0, 1.6fr)',
                'sortable' => 'title',
                'noAvatar' => true,
                'plain'    => true,
                'name'     => fn (RoleGroup $roleGroup) => $roleGroup->title,
            ],
            [
                'label'    => 'Kullanıcı',
                'width'    => '160px',
                'sortable' => 'users_count',
                'class'    => 'is-mono',
                'mobile'   => true,
                'value'    => fn (RoleGroup $roleGroup) => $roleGroup->users_count > 0 ? $roleGroup->users_count . ' kişi' : 'Yok',
            ],
            [
                'type'    => 'progress',
                'label'   => 'İzinler',
                'width'   => 'minmax(0, 1.4fr)',
                'percent' => fn (RoleGroup $roleGroup) => $access[$roleGroup->getKey()]['percent'],
                'value'   => fn (RoleGroup $roleGroup) => $access[$roleGroup->getKey()]['text'],
            ],
            [
                'type'  => 'actions',
                'width' => '150px',
                'menu'  => fn (RoleGroup $roleGroup) => Actions::menu('role-groups', $roleGroup,
                [
                    'drawer' => false,
                    'except' => $admin($roleGroup) ? ['delete'] : [],
                ]),
            ],
        ];
@endphp

<x-crudPackage::layouts.app
    title="Yetkiler"
    :breadcrumb="[['label' => 'Yönetim'], ['label' => 'Yetkiler']]"
    description="Her rol, o roldeki kullanıcıların hangi modülde neyi görüp değiştirebileceğini belirler."
>
    <x-crudPackage::ui.datatable
        heading="Yetkiler"
        :subheading="$total . ' rol'"
        :columns="$columns"
        :rows="$roleGroups"
        :search="['name' => 'q', 'placeholder' => 'Ara']"
        :create="Permissions::allows('role-groups.create') ? ['label' => 'Rol ekle', 'href' => route('role-groups.create')] : null"
        :total="$total"
        item-label="rol"
        unit="rolden"
        record-label="rolü"
        empty-title="Rol bulunamadı"
        empty-message="Aramanızla eşleşen rol yok."
    />
</x-crudPackage::layouts.app>
