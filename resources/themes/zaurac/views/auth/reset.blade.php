@php
    $done    = session('password_done');
    $expired = ($expired ?? false) && ! $done;
    $locked  = request()->filled('email');
    $email   = $locked ? request()->string('email')->toString() : old('email');
    $expire  = config('auth.passwords.' . config('auth.defaults.passwords') . '.expire', 60);
@endphp

<x-crudPackage::layouts.guest
    title="Şifre sıfırlama"
    eyebrow="Şifre sıfırlama"
    :error="$expired"
    :heading="$done ? 'Şifreniz değişti.' : ($expired ? 'Bu bağlantı artık geçerli değil.' : 'Yeni şifrenizi belirleyin.')"
>
    @if ($done)
        <div class="sent" role="status">
            <strong>{{ $done }}</strong>
            <span>Yeni şifrenizle giriş yapabilirsiniz.</span>
        </div>

        <a href="{{ route('login') }}" class="button is-block">Giriş yap</a>
    @elseif ($expired)
        <div class="sent is-error" role="alert">
            <strong>Bağlantının süresi dolmuş ya da daha önce kullanılmış.</strong>
            <span>Sıfırlama bağlantıları {{ $expire }} dakika geçerlidir ve bir kez kullanılabilir. Yeni bir bağlantı isteyin.</span>
        </div>

        <a href="{{ route('auth.password.forgot') }}" class="button is-block">Yeni bağlantı iste</a>

        <a href="{{ route('login') }}" class="guest-back is-after">← Girişe dön</a>
    @else
        <form
            method="POST"
            action="{{ route('auth.password.reset.update') }}"
            class="guest-form"
            x-data="{
                next: '',
                repeat: '',
                get long() { return this.next.length >= 8 },
                get same() { return this.next !== '' && this.next === this.repeat },
            }"
        >
            @csrf

            <input type="hidden" name="token" value="{{ old('token', request()->string('token')->toString()) }}">

            <x-crudPackage::form.input
                name="email"
                type="email"
                label="E-posta"
                size="auth"
                placeholder="ad@firma.com"
                autocomplete="username"
                :value="$email"
                :readonly="$locked"
                required
            />

            <x-crudPackage::form.password
                name="password"
                label="Yeni şifre"
                size="auth"
                placeholder=""
                autocomplete="new-password"
                x-on:input="next = $event.target.value"
                required
                autofocus
            />

            <x-crudPackage::form.password
                name="password_confirmation"
                label="Yeni şifre (tekrar)"
                size="auth"
                placeholder=""
                autocomplete="new-password"
                x-on:input="repeat = $event.target.value"
                required
            />

            <ul class="checks" aria-live="polite">
                <li :class="long && 'is-ok'">En az 8 karakter</li>
                <li :class="same && 'is-ok'">İki şifre aynı</li>
            </ul>

            <button type="submit" class="button is-block" :disabled="! (long && same)">Şifreyi kaydet</button>

            <a href="{{ route('login') }}" class="guest-back is-after">← Girişe dön</a>
        </form>
    @endif
</x-crudPackage::layouts.guest>
