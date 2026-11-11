@props([
    'title'       => null,
    'breadcrumb'  => [],
    'heading'     => null,
    'description' => null,
    'meta'        => null,
    'detail'      => false,
    'cover'       => null,
    'portrait'    => null,
])

@php
    use crudPackage\Support\Menu;

    $user        = auth()->user();
    $activeGroup = collect(Menu::groups())->first(fn ($group) => $group['active'] && $group['group'] && ! $group['system']);
    $crumbs      = collect($breadcrumb);
    $headline    = $heading ?? $crumbs->last()['label'] ?? $title;
    $headline    = $headline && ! $detail && ! in_array(mb_substr($headline, -1), ['.', '!', '?']) ? $headline . '.' : $headline;

    $pageActions = trim($__env->yieldPushContent('page-actions'));

    $trail = collect([['label' => 'Pano', 'url' => route('dashboard')]])
        ->when($activeGroup, fn ($items) => $items->push(['label' => $activeGroup['group']]))
        ->merge($crumbs->slice(0, -1));
@endphp

<!DOCTYPE html>
<html lang="tr" class="theme-zaurac">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">

    <x-crudPackage::brand-head :title="$title" />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;800&display=swap">

    <link rel="stylesheet" href="{{ \crudPackage\Library\Theme\ThemeManager::asset('app.css') }}">
    <script type="module" src="{{ \crudPackage\Library\Theme\ThemeManager::asset('app.js') }}"></script>

    <x-crudPackage::brand-theme />

    <style>
        :root
        {
            --primaryColor: {{ settings('color_1') }};
            --secondaryColor: {{ settings('color_2') }};
            @if (filled($font = preg_replace('/[^\pL\pN \-]/u', '', (string) settings('font'))))
            --font-zaurac: '{{ $font }}', Poppins, 'Helvetica Neue', Arial, sans-serif;
            @endif
        }
    </style>
</head>
<body x-data="{ menu: false }" x-effect="document.documentElement.classList.toggle('is-menu-open', menu)" @keydown.escape.window="menu = false">

    <template data-loader-template>
        <x-crudPackage::ui.loader variant="button" />
    </template>

    <div class="page-shell">
        <div class="strip" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span><span></span></div>

        <section @class(['hero', 'is-cover' => $cover, 'is-person' => $portrait])>
            @if ($cover)
                <div class="duo is-side" aria-hidden="true"><img src="{{ asset($cover) }}" alt=""></div>
                <div class="duo-fade" aria-hidden="true"></div>
                <div class="duo-top" aria-hidden="true"></div>
            @endif

            <div class="bar">
                <a href="{{ route('dashboard') }}" class="bar-logo">
                    <img src="{{ asset(crudBrand('logo.reverse')) }}" alt="{{ crudBrand('name') }}">
                </a>

                <div class="bar-end">
                    <div x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false" class="drop" :class="open && 'is-open'">
                        <button type="button" class="drop-toggle" aria-haspopup="true" :aria-expanded="open" @click="open = ! open">
                            <span class="initials" aria-hidden="true">{{ initials($user?->name) }}</span>
                            <span class="bar-name">{{ $user?->name }}</span>
                            <svg aria-hidden="true" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"></path></svg>
                        </button>

                        <div class="drop-panel">
                            <a href="{{ route('profile.edit') }}" class="drop-item">Profilim</a>
                            <a href="{{ route('logout') }}" class="drop-item">Çıkış yap</a>
                        </div>
                    </div>

                    <button type="button" class="toggle" aria-label="Menüyü aç" :aria-expanded="menu" @click="menu = true"><span></span><span></span><span></span></button>
                </div>
            </div>

            <div class="hero-body">
                <div class="hero-text">
                    @if ($portrait)
                        <div class="hero-person">
                            <span class="portrait" aria-hidden="true">{{ $portrait }}</span>

                            <div class="hero-person-text">
                    @endif

                    <p class="tag">
                        @foreach ($trail as $crumb)
                            @if (! $loop->first) · @endif
                            @if ($crumb['url'] ?? null)
                                <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
                            @else
                                <span>{{ $crumb['label'] }}</span>
                            @endif
                        @endforeach
                    </p>

                    @if ($headline)
                        <h1 @class(['hero-title', 'is-detail' => $detail])>{{ $headline }}</h1>
                    @endif

                    @if ($description)
                        <p class="hero-description">{{ $description }}</p>
                    @endif

                    @if ($meta)
                        <p class="hero-meta">{{ $meta }}</p>
                    @endif

                    @if ($portrait)
                            </div>
                        </div>
                    @endif

                    @if (isset($facts) && ! $detail)
                        <dl class="facts-strip">{{ $facts }}</dl>
                    @endif

                    @isset($buttons)
                        <div class="hero-buttons">{{ $buttons }}</div>
                    @endisset
                </div>

                @isset($actions)
                    <div class="hero-actions">{{ $actions }}</div>
                @endisset

                {!! $pageActions !!}

                {{ $aside ?? '' }}

                @if (isset($facts) && $detail)
                    <dl class="facts-strip is-wide">{{ $facts }}</dl>
                @endif
            </div>
        </section>

        <main data-content class="page-main">
            {{ $slot }}
        </main>
    </div>

    <x-crudPackage::panel.navigation />

    <x-crudPackage::ui.form-drawer />

    <x-crudPackage::ui.media-preview />

    <x-crudPackage::ui.dialog />

    <x-crudPackage::ui.toast />

</body>
</html>
