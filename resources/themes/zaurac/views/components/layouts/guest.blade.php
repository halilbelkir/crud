@props([
    'title'    => null,
    'eyebrow'  => null,
    'error'    => false,
    'heading'  => null,
    'subtitle' => null,
    'image'    => null,
    'tagline'  => null,
    'back'     => null,
    'code'     => null,
])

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
<body>

    <template data-loader-template>
        <x-crudPackage::ui.loader variant="button" />
    </template>

    <div class="guest">
        <div class="strip" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span><span></span></div>

        <div class="guest-body">
            <section class="guest-hero">
                @if ($image ?? crudBrand('auth.image'))
                    <div class="duo" aria-hidden="true"><img src="{{ asset($image ?? crudBrand('auth.image')) }}" alt=""></div>
                @endif

                <div class="fade-top" aria-hidden="true"></div>
                <div class="fade-bottom" aria-hidden="true"></div>

                <div class="guest-top">
                    <img src="{{ asset(crudBrand('logo.reverse')) }}" alt="{{ crudBrand('name') }}">
                    <p class="guest-domain" lang="en">{{ request()->getHost() }}</p>
                </div>

                <div class="guest-copy">
                    @if ($code)
                        <span class="code" aria-hidden="true">{{ $code }}</span>
                    @else
                        <p class="tag">Yönetim paneli</p>
                        <h1 class="guest-title">{!! $tagline ?? crudBrand('auth.headline') !!}</h1>

                        @if (crudBrand('tagline'))
                            <p class="guest-lead">{{ crudBrand('tagline') }}</p>
                        @endif
                    @endif
                </div>
            </section>

            <main class="guest-main">
                <div class="guest-center">
                    <div class="guest-form">
                        @if ($back)
                            <a href="{{ $back }}" class="guest-back">← Girişe dön</a>
                        @endif

                        @if ($eyebrow || $heading || $subtitle)
                            <div class="guest-heading">
                                @if ($eyebrow)
                                    <p @class(['tag', 'is-error' => $error])>{{ $eyebrow }}</p>
                                @endif

                                @if ($heading)
                                    <h2>{{ $heading }}</h2>
                                @endif

                                @if ($subtitle)
                                    <p>{{ $subtitle }}</p>
                                @endif
                            </div>
                        @endif

                        {{ $slot }}
                    </div>
                </div>

                <div class="guest-footer">
                    <span>© {{ date('Y') }} {{ crudBrand('name') }}</span>

                    @if (crudBrand('auth.website'))
                        <a href="{{ crudBrand('auth.website') }}" target="_blank" rel="noopener">{{ crudBrand('auth.website') }}</a>
                    @endif

                    @if (crudBrand('privacy_url'))
                        <a href="{{ crudBrand('privacy_url') }}" target="_blank" rel="noopener">Gizlilik Politikası</a>
                    @endif
                </div>
            </main>
        </div>
    </div>

    <x-crudPackage::ui.dialog />

</body>
</html>
