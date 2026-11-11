<x-crudPackage::layouts.guest
    title="Giriş"
    eyebrow="Giriş"
    heading="Hesabınıza giriş yapın."
>
    <form method="POST" action="{{ route('auth.login.store') }}" class="guest-form">
        @csrf

        <x-crudPackage::form.input
            name="email"
            type="email"
            label="E-posta"
            size="auth"
            placeholder="ad@firma.com"
            autocomplete="username"
            required
            autofocus
        />

        <x-crudPackage::form.password
            name="password"
            label="Şifre"
            size="auth"
            placeholder="••••••••"
            autocomplete="current-password"
            required
        />

        <div class="guest-row">
            <x-crudPackage::form.checkbox name="remember" label="Beni hatırla" />

            <a href="{{ route('auth.password.forgot') }}">Şifremi unuttum</a>
        </div>

        <button type="submit" class="button is-block">Giriş yap</button>
    </form>
</x-crudPackage::layouts.guest>
