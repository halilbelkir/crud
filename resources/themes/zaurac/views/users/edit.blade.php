@php
    use crudPackage\Models\RoleGroup;
    use crudPackage\Support\Permissions;
    use Illuminate\Support\HtmlString;

    $editing  = $user->exists;
    $name     = $editing ? $user->name : 'Yeni kullanıcı';
    $segments = 20;
    $roleLink = Permissions::allows('role-groups.show');
    $invite   = $editing && $user->isInvitePending() && Permissions::allows('users.invite.update');

    $access = RoleGroup::with('roles')
        ->whereKey(array_keys($roles))
        ->get()
        ->mapWithKeys(function (RoleGroup $roleGroup) use ($segments, $roleLink)
        {
            $coverage = Permissions::coverage($roleGroup);

            return [
                $roleGroup->getKey() =>
                [
                    'filled' => $coverage['permissions'] > 0 ? (int) round($coverage['grantedPermissions'] / $coverage['permissions'] * $segments) : 0,
                    'hint'   => $roleGroup->title . ' rolünün erişimi: ' . $coverage['grantedModules'] . ' / ' . $coverage['modules'] . ' modül, ' . $coverage['grantedPermissions'] . ' / ' . $coverage['permissions'] . ' izin.',
                    'url'    => $roleLink ? route('role-groups.show', $roleGroup) : null,
                ],
            ];
        });

    $role  = (string) old('role_group_id', $user->role_group_id);
    $aside = $roleLink ? new HtmlString('<a href="#" class="field-label-link" x-show="access[role]?.url" :href="access[role]?.url">Rolün izinleri →</a>') : null;
@endphp

<x-crudPackage::layouts.app
    :title="$name"
    :heading="$name . '.'"
    :detail="true"
    :meta="$editing ? ($user->created_at ? 'Kayıt tarihi ' . $user->created_at->format('d.m.Y') : null) : 'Ad, e-posta ve rol yeterli; şifreyi kullanıcı kendisi belirler.'"
    :breadcrumb="[['label' => 'Kullanıcılar', 'url' => route('users.index')], ['label' => $name]]"
>
    <form
        method="POST"
        action="{{ $editing ? route('users.update', $user) : route('users.store') }}"
        class="module-form"
        x-data="{ dirty: false, role: @js($role), access: @js($access) }"
        @input="dirty = true"
        @change="dirty = true; $event.target.name === 'role_group_id' && (role = $event.target.value)"
    >
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div class="module-form-body">
            @if ($errors->any())
                <x-crudPackage::ui.alert tone="danger" icon="alert">Formda düzeltilmesi gereken alanlar var.</x-crudPackage::ui.alert>
            @endif

            <div class="fields">
                <x-crudPackage::form.input name="name" label="Ad & soyad" placeholder="Ad soyad" :value="old('name', $user->name)" autocomplete="name" required />

                <x-crudPackage::form.input name="email" type="email" label="E-posta" placeholder="ornek@alanadi.com" :value="old('email', $user->email)" autocomplete="email" required />

                <div class="field">
                    <x-crudPackage::form.select
                        name="role_group_id"
                        label="Rol"
                        :options="$roles"
                        :selected="$role"
                        placeholder="Rol seçin"
                        :aside="$aside"
                        required
                    />

                    <div class="coverage-bar is-field" aria-hidden="true" x-show="access[role]">
                        @for ($index = 0; $index < $segments; $index++)
                            <span :class="{{ $index }} >= (access[role]?.filled ?? 0) && 'is-off'"></span>
                        @endfor
                    </div>

                    <p class="field-hint" x-show="access[role]" x-text="access[role]?.hint">{{ $access[$role]['hint'] ?? '' }}</p>
                </div>

                <x-crudPackage::form.segmented
                    name="status"
                    label="Durum"
                    :options="['1' => 'Aktif', '0' => 'Pasif']"
                    :selected="(string) old('status', $user->status ?? 1)"
                    hint="Pasif kullanıcı panele giriş yapamaz; kayıtları ve geçmişi silinmez."
                />

                <x-crudPackage::form.field label="Şifre" class="is-wide">
                    <div class="notice is-panel">
                        <div>
                            <strong>Şifreyi kullanıcı belirler.</strong>

                            @if (! $editing)
                                <p>Kayıttan sonra kullanıcının e-posta adresine şifre belirleme bağlantısı gönderilir. Bağlantıyı kullanana kadar panele giriş yapamaz.</p>
                            @elseif ($invite)
                                <p>Kullanıcı henüz şifresini belirlemedi. Bağlantı gönderildiğinde kullanıcı e-posta adresine gelen bağlantıdan şifresini kendisi belirler. Şifre yöneticiye görünmez.</p>
                            @else
                                <p>Kullanıcı şifresini kendisi belirledi; şifre yöneticiye görünmez. Unutursa giriş ekranındaki "Şifremi unuttum" bağlantısını kullanır.</p>
                            @endif
                        </div>

                        @if ($invite)
                            <x-crudPackage::ui.button type="submit" form="user-invite" variant="outline" size="field">Şifre belirleme bağlantısı gönder</x-crudPackage::ui.button>
                        @endif
                    </div>
                </x-crudPackage::form.field>
            </div>
        </div>

        <div class="save-bar">
            <span class="save-state">
                <span aria-hidden="true" class="dirty-dot" :class="dirty && 'is-on'"></span>
                <span x-text="dirty ? 'Kaydedilmemiş değişiklik var' : 'Değişiklik yok'">Değişiklik yok</span>
            </span>

            <div class="save-actions">
                <x-crudPackage::ui.cancel-button :href="route('users.index')" size="field" />

                <x-crudPackage::ui.button type="submit" size="field">{{ $editing ? 'Kaydet' : 'Kaydet ve bağlantı gönder' }}</x-crudPackage::ui.button>
            </div>
        </div>
    </form>

    @if ($invite)
        <form id="user-invite" method="POST" action="{{ route('users.invite.update', $user) }}" hidden>
            @csrf
        </form>
    @endif
</x-crudPackage::layouts.app>
