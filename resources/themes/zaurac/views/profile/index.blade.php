@php
    $role     = $user->roleGroup?->title;
    $complete = $coverage['grantedPermissions'] === $coverage['permissions'];
    $segments = 20;
    $filled   = $coverage['permissions'] > 0 ? (int) round($coverage['grantedPermissions'] / $coverage['permissions'] * $segments) : 0;

    $summary = $complete
        ? 'bütün modüllerde bütün izinler'
        : $coverage['grantedModules'] . ' modülde ' . $coverage['grantedPermissions'] . ' izin';
@endphp

<x-crudPackage::layouts.app
    title="Profilim"
    :breadcrumb="[['label' => 'Profilim']]"
    :heading="$user->name . '.'"
    :description="$user->email"
    :portrait="initials($user->name)"
    detail
>
    <x-slot:facts>
        <div><dt>Rol</dt><dd>{{ $role ?? 'Rol atanmamış' }}</dd></div>

        @if ($user->created_at)
            <div><dt>Kayıt tarihi</dt><dd>{{ $user->created_at->format('d.m.Y') }} <span>{{ $user->created_at->format('H:i') }}</span></dd></div>
        @endif
    </x-slot:facts>
    <form
        method="POST"
        action="{{ route('profile.update') }}"
        class="settings-form"
        x-data="{ dirty: false, current: '', next: '', repeat: '' }"
        @input="dirty = true; $event.target.name === 'current_password' && (current = $event.target.value); $event.target.name === 'password' && (next = $event.target.value); $event.target.name === 'password_confirmation' && (repeat = $event.target.value)"
    >
        @csrf
        @method('PUT')

        <section class="group">
            <div class="group-head">
                <span class="group-number">01</span>
                <h2 class="group-title">Bilgilerim</h2>
                <p class="group-text">Adınız panelin üst çubuğunda ve geçmişte işlemi yapan olarak görünür.</p>
            </div>

            <div class="fields is-pair">
                <x-crudPackage::form.input
                    name="name"
                    label="Ad & soyad"
                    :value="old('name', $user->name)"
                    autocomplete="name"
                    required
                />

                <x-crudPackage::form.field label="E-posta" hint="Giriş adresinizdir; yalnızca yönetici değiştirebilir.">
                    <x-crudPackage::form.box disabled>
                        <span class="box-text">{{ $user->email }}</span>
                    </x-crudPackage::form.box>
                </x-crudPackage::form.field>
            </div>
        </section>

        <section class="group">
            <div class="group-head">
                <span class="group-number">02</span>
                <h2 class="group-title">Şifre</h2>
                <p class="group-text">Değiştirmek istemiyorsanız bu alanları boş bırakın.</p>
            </div>

            <div class="fields is-pair">
                <div class="is-solo">
                    <x-crudPackage::form.password name="current_password" label="Mevcut şifre" placeholder="" autocomplete="current-password" />
                </div>

                <x-crudPackage::form.password name="password" label="Yeni şifre" placeholder="" autocomplete="new-password" />
                <x-crudPackage::form.password name="password_confirmation" label="Yeni şifre (tekrar)" placeholder="" autocomplete="new-password" />

                <ul class="checks is-wide" aria-live="polite">
                    <li :class="next.length >= 8 && 'is-ok'">En az 8 karakter</li>
                    <li :class="next !== '' && next === repeat && 'is-ok'">İki yeni şifre aynı</li>
                    <li :class="current !== '' && 'is-ok'">Mevcut şifre girildi</li>
                </ul>
            </div>
        </section>

        <section class="group">
            <div class="group-head">
                <span class="group-number">03</span>
                <h2 class="group-title">Erişimim</h2>
                <p class="group-text">Rolünüzü ve izinlerinizi yalnızca yönetici değiştirebilir.</p>
            </div>

            <div class="access">
                <p class="access-title">{{ $role ? $role . ' rolü' : 'Rol atanmamış' }} · {{ $summary }}</p>

                <div class="coverage-bar" aria-hidden="true">
                    @for ($index = 0; $index < $segments; $index++)
                        <span @class(['is-off' => $index >= $filled])></span>
                    @endfor
                </div>

                <p class="access-text">{{ $coverage['grantedModules'] }} / {{ $coverage['modules'] }} modül · {{ $coverage['grantedPermissions'] }} / {{ $coverage['permissions'] }} izin</p>
            </div>
        </section>

        <div class="save-bar">
            <span class="save-state">
                <span aria-hidden="true" class="dirty-dot" :class="dirty && 'is-on'"></span>
                <span x-text="dirty ? 'Kaydedilmemiş değişiklik var' : 'Değişiklik yok'">Değişiklik yok</span>
            </span>

            <div class="save-actions">
                <x-crudPackage::ui.button type="submit" size="field">Kaydet</x-crudPackage::ui.button>
            </div>
        </div>
    </form>
</x-crudPackage::layouts.app>
