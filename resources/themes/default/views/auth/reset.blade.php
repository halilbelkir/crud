@php
    $locked  = request()->filled('email');
    $email   = $locked ? request()->string('email')->toString() : old('email');
    $done    = session('password_done');
    $invalid = ! $done && $expired && ! $errors->any();
    $expire  = config('auth.passwords.' . config('auth.defaults.passwords') . '.expire', 60);
@endphp

<x-crudPackage::layouts.guest
    title="Yeni şifre belirle"
    :eyebrow="$done ? 'Şifre güncellendi' : ($invalid ? 'Bağlantı geçersiz' : 'Bağlantı doğrulandı')"
    :heading="$done ? 'Şifreniz değişti' : ($invalid ? 'Bu bağlantı artık geçerli değil' : 'Yeni şifre belirle')"
    :subtitle="$done ? null : ($invalid ? 'Sıfırlama bağlantıları ' . $expire . ' dakika geçerlidir ve bir kez kullanılabilir.' : ($email ? $email . ' için yeni bir şifre oluşturun.' : 'Hesabınız için yeni bir şifre oluşturun.'))"
    :back="route('login')"
>
    @if ($done)
        <div class="flex flex-col gap-4">
            <x-crudPackage::ui.alert tone="success">Şifreniz güncellendi, yeni şifrenizle giriş yapabilirsiniz.</x-crudPackage::ui.alert>

            <x-crudPackage::ui.button :href="route('login')" size="lg" class="w-full mt-2" trailing="arrow">Giriş yap</x-crudPackage::ui.button>
        </div>
    @elseif ($invalid)
        <div class="flex flex-col gap-4">
            <x-crudPackage::ui.alert tone="danger">Bu bağlantının süresi dolmuş ya da daha önce kullanılmış. Lütfen yeni bağlantı isteyin.</x-crudPackage::ui.alert>

            <x-crudPackage::ui.button :href="route('auth.password.forgot')" size="lg" class="w-full mt-2" trailing="arrow">Yeni bağlantı iste</x-crudPackage::ui.button>
        </div>
    @else
    <form method="POST" action="{{ route('auth.password.reset.update') }}" class="flex flex-col gap-4">
        @csrf

        <input type="hidden" name="token" value="{{ old('token', request()->string('token')->toString()) }}">

        <x-crudPackage::form.input
            name="email"
            type="email"
            label="E-posta"
            size="auth"
            placeholder="ornek@firma.com"
            :value="$email"
            :readonly="$locked"
            required
        />

        <x-crudPackage::form.password
            name="password"
            label="Yeni şifre"
            size="auth"
            placeholder="Yeni şifre"
            required
            strength
            autofocus
        />

        <x-crudPackage::form.password
            name="password_confirmation"
            label="Yeni şifre tekrar"
            size="auth"
            placeholder="Yeni şifre tekrar"
            required
        />

        <x-crudPackage::ui.button type="submit" size="lg" class="w-full mt-2">Şifreyi güncelle</x-crudPackage::ui.button>
    </form>
    @endif
</x-crudPackage::layouts.guest>
