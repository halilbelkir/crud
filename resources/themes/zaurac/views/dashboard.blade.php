@php
    use crudPackage\Support\Menu;
    use crudPackage\Support\Permissions;
    use Illuminate\Support\HtmlString;
    use Spatie\Activitylog\Models\Activity;

    $hour     = now()->hour;
    $greeting = $hour < 12 ? 'Günaydın' : ($hour < 18 ? 'İyi günler' : 'İyi akşamlar');
    $heading  = new HtmlString(e($greeting) . ',<br>' . e(auth()->user()->name) . '.');

    $history = Permissions::allows('logs.index');
    $logs    = $history ? Activity::with('causer')->latest('id')->limit(5)->get() : collect();

    $shortcuts = collect(Menu::groups())
        ->reject(fn (array $group) => $group['system'])
        ->flatMap(fn (array $group) => $group['items'])
        ->reject(fn (array $item) => $item['route'] === 'dashboard');
@endphp

<x-crudPackage::layouts.app
    title="Pano"
    :breadcrumb="[['label' => now()->translatedFormat('j F Y, l')], ['label' => 'Pano']]"
    :heading="$heading"
    description="Yönetim paneline hoş geldiniz."
    :cover="crudBrand('auth.image')"
>
    <div class="dashboard">
        @if ($history)
            <section class="dashboard-history">
                <div class="dashboard-head">
                    <div class="dashboard-heading">
                        <p class="tag">Geçmiş</p>
                        <h2 class="section-title">Son işlemler.</h2>
                    </div>

                    <a href="{{ route('logs.index') }}" class="dashboard-more">Tüm geçmiş →</a>
                </div>

                <x-crudPackage::ui.activity :logs="$logs" />
            </section>
        @endif

        @if ($shortcuts->isNotEmpty())
            <section class="dashboard-shortcuts">
                <div class="dashboard-heading">
                    <p class="tag">İçerik</p>
                    <h2 class="section-title">Kısayollar.</h2>
                </div>

                <div class="shortcuts">
                    @foreach ($shortcuts as $item)
                        <a href="{{ $item['href'] }}" class="shortcut" @if ($item['target']) target="_blank" rel="noopener" @endif>{{ $item['label'] }}<span aria-hidden="true">→</span></a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-crudPackage::layouts.app>
