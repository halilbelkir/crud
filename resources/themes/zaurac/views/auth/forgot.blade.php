@php
    $sent   = session('password_sent');
    $expire = config('auth.passwords.' . config('auth.defaults.passwords') . '.expire', 60);
@endphp

<x-crudPackage::layouts.guest
    title="Şifremi unuttum"
    eyebrow="Şifremi unuttum"
    :heading="$sent ? 'E-postanızı kontrol edin.' : 'Şifrenizi sıfırlayalım.'"
    :subtitle="$sent ? null : 'Panele giriş yaptığınız e-posta adresini yazın; şifrenizi yenilemeniz için bir bağlantı gönderelim.'"
>
    @if ($sent)
        <div class="sent" role="status">
            <strong>{{ $sent }}</strong>
            <span>Bu adres panelde kayıtlıysa şifre sıfırlama bağlantısı gönderildi. Bağlantı {{ $expire }} dakika geçerlidir.</span>
        </div>

        <p class="guest-text">Birkaç dakika içinde gelmezse gereksiz (spam) klasörüne bakın.</p>

        @if (session('password_throttled'))
            <x-crudPackage::ui.alert>Az önce bir bağlantı gönderildi. Yeni bağlantı için bir dakika bekleyin.</x-crudPackage::ui.alert>
        @endif

        <form method="POST" action="{{ route('auth.password.forgot.send') }}" class="guest-actions">
            @csrf

            <input type="hidden" name="email" value="{{ $sent }}">

            <a href="{{ route('login') }}" class="guest-back">← Girişe dön</a>

            <button type="submit" class="text-button">Tekrar gönder</button>
        </form>
    @else
        <form method="POST" action="{{ route('auth.password.forgot.send') }}" class="guest-form" novalidate>
            @csrf

            <x-crudPackage::form.input
                name="email"
                type="email"
                label="E-posta"
                size="auth"
                placeholder="ad@firma.com"
                autocomplete="username"
                :value="old('email')"
                required
                autofocus
            />

            <button type="submit" class="button is-block">Bağlantı gönder</button>

            <a href="{{ route('login') }}" class="guest-back is-after">← Girişe dön</a>
        </form>
    @endif
</x-crudPackage::layouts.guest>
