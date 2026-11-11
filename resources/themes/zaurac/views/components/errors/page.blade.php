@props([
    'code' => 500,
])

@php
    use crudPackage\Support\Menu;
    use crudPackage\Support\Permissions;

    $fallback  = config('crudPanel.errors.default');
    $preset    = config('crudPanel.errors.codes', [])[(int) $code] ?? [];
    $forbidden = in_array((int) $code, [401, 403], true);
    $missing   = (int) $code === 404;

    $heading = match (true)
    {
        $forbidden => 'Bu sayfaya erişiminiz yok.',
        $missing   => 'Bu sayfa yok.',
        default    => $preset['title'] ?? $fallback['title'],
    };

    $intro = match (true)
    {
        $forbidden => 'Rolünüz bu işleme izin vermiyor. İzin gerekiyorsa panel yöneticinize yazın.',
        $missing   => 'Adres yanlış yazılmış ya da sayfa kaldırılmış olabilir.',
        default    => $preset['message'] ?? $fallback['message'],
    };
@endphp

@auth
    @php
        $role      = auth()->user()->roleGroup?->title;
        $requested = $forbidden ? Permissions::requested(request()->route()?->getName()) : null;

        $shortcuts = collect(Menu::groups())
            ->reject(fn (array $group) => $group['system'])
            ->flatMap(fn (array $group) => $group['items'])
            ->map(fn (array $item) => $item['route'] === 'dashboard' ? ['label' => 'Pano'] + $item : $item);
    @endphp

    <x-crudPackage::layouts.app
        :title="$heading"
        :breadcrumb="[['label' => 'Hata ' . $code], ['label' => $heading]]"
        :heading="$heading"
        :description="$intro"
    >
        @if ($forbidden && ($requested || $role))
            <x-slot:facts>
                @if ($requested)
                    <div>
                        <dt>İstenen</dt>
                        <dd>{{ $requested['module'] }} · {{ $requested['action'] }}</dd>
                    </div>
                @endif

                @if ($role)
                    <div>
                        <dt>Rolünüz</dt>
                        <dd>{{ $role }}</dd>
                    </div>
                @endif
            </x-slot:facts>
        @endif

        <x-slot:buttons>
            <a href="{{ route('dashboard') }}" class="button">Panoya dön</a>
            <button type="button" x-data @click="history.back()" class="back-link">← Önceki sayfa</button>
        </x-slot:buttons>

        <x-slot:aside>
            <span class="code" aria-hidden="true">{{ $code }}</span>
        </x-slot:aside>

        @if ($shortcuts->isNotEmpty())
            <section class="error-links">
                <div>
                    <h2 class="section-title is-small">{{ $forbidden ? 'Erişebildiğiniz modüller.' : 'Belki bunlardan birini arıyordunuz.' }}</h2>
                    <p class="section-text">{{ $forbidden && $role ? $role . ' rolüyle açabildiğiniz ekranlar.' : 'Menüdeki ekranlar.' }}</p>
                </div>

                <div class="shortcuts is-grid">
                    @foreach ($shortcuts as $item)
                        <a href="{{ $item['href'] }}" class="shortcut" @if ($item['target']) target="_blank" rel="noopener" @endif>{{ $item['label'] }}<span aria-hidden="true">→</span></a>
                    @endforeach
                </div>
            </section>
        @endif
    </x-crudPackage::layouts.app>
@else
    <x-crudPackage::layouts.guest
        :title="$heading"
        :code="$code"
        :eyebrow="'Hata ' . $code"
        :heading="$heading"
        :subtitle="$intro . ' Panele girmek için giriş yapın.'"
    >
        <a href="{{ route('login') }}" class="button is-block">Giriş yap</a>
    </x-crudPackage::layouts.guest>
@endauth
