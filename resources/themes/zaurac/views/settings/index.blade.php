@php
    use crudPackage\Library\Theme\ThemeManager;
    use Illuminate\Support\Str;

    $selected = array_map('strval', old('languages', $value->languages ?? []));
    $image    = fn ($path) => empty($path) ? null : uploadUrl($path);
    $theme    = old('theme', $activeTheme);
    $font     = old('font', $value->font);
    $images   = ['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'];
    $defaults = ThemeManager::defaults();
    $fallback = fn ($field) => blank($value->{$field}) && filled($path = settings($field)) ? asset($path) : null;
    $origin   = fn ($field) => array_key_exists($field, $defaults) ? 'Varsayılan · temadan' : 'Varsayılan · paketten';
    $hints    = collect($themes)->mapWithKeys(fn ($item) => [$item['name'] => $item['hint']])->all();
    $count    = 0;
    $number   = function () use (&$count)
    {
        return str_pad(++$count, 2, '0', STR_PAD_LEFT);
    };

    $themeFields = [];

    foreach ($themes as $item)
    {
        foreach (ThemeManager::manifest($item['name'])['settings'] ?? [] as $field => $label)
        {
            $themeFields[$field]['label']    = $label;
            $themeFields[$field]['themes'][] = $item['name'];
            $themeFields[$field]['titles'][] = $item['title'];
        }
    }

    $galleries = collect($themes)
        ->mapWithKeys(fn ($item) => [
            $item['name'] => [
                'title'  => $item['title'],
                'slides' => array_map(fn ($url) => [
                    'url'  => $url,
                    'name' => Str::of(pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_FILENAME))->after('-')->replace('-', ' ')->ucfirst()->toString(),
                ], $item['previews']),
            ],
        ])
        ->all();
@endphp

<x-crudPackage::layouts.app
    title="Ayarlar"
    :breadcrumb="[['label' => 'Yönetim'], ['label' => 'Ayarlar']]"
    description="Panelin adı, teması, dilleri, görselleri ve renkleri. Değişiklikler bütün kullanıcılar için geçerlidir."
>
    <form
        method="POST"
        action="{{ route('settings.update', $value->id) }}"
        enctype="multipart/form-data"
        class="settings-form"
        x-data="{
            dirty: false,
            theme: @js($theme),
            font: @js($font),
            colors: {},
            hints: @js($hints),
            galleries: @js($galleries),
            gallery: null,
            slide: 0,
            get shown()
            {
                return this.gallery ? this.galleries[this.gallery] : null;
            },
            pick(name)
            {
                this.dirty = this.dirty || name !== this.theme;
                this.theme = name;
            },
            open(name)
            {
                this.gallery = name;
                this.slide   = 0;
            },
            step(offset)
            {
                this.slide = Math.min(Math.max(this.slide + offset, 0), this.shown.slides.length - 1);
            },
        }"
        @input="dirty = true"
        @change="dirty = true; $event.target.name === 'font' && (font = $event.target.value)"
        @color-change="colors[$event.detail.name] = $event.detail.color"
        @keydown.escape.window="gallery = null"
        @keydown.left.window="gallery && step(-1)"
        @keydown.right.window="gallery && step(1)"
    >
        @csrf
        @method('PUT')

        <section class="group">
            <div class="group-head">
                <span class="group-number">{{ $number() }}</span>
                <h2 class="group-title">Kimlik</h2>
                <p class="group-text">Giriş ekranında ve tarayıcı sekmesinde görünür.</p>
            </div>

            <div class="fields is-pair">
                <x-crudPackage::form.input
                    name="title"
                    label="Başlık"
                    :value="old('title', $value->title)"
                    hint="Giriş sayfasını ve sayfa başlığını (title) etkiler."
                    required
                />

                <x-crudPackage::form.input
                    name="subtitle"
                    label="Karşılama mesajı"
                    :value="old('subtitle', $value->subtitle)"
                    hint="Giriş ekranında başlığın altında görünür."
                    required
                />

                <x-crudPackage::form.input
                    name="login_title"
                    label="Giriş başlığı"
                    :value="old('login_title', $value->login_title)"
                    hint="Giriş sayfasındaki büyük başlık. Boş bırakılırsa temanın varsayılanı, o da yoksa Başlık kullanılır."
                />
            </div>
        </section>

        @if (count($themes) > 1)
            <section class="group">
                <div class="group-head">
                    <span class="group-number">{{ $number() }}</span>
                    <h2 class="group-title">Tema</h2>
                    <p class="group-text">Panelin bütün ekranlarının görünümü. Yalnızca kullanıma hazır temalar listelenir.</p>
                </div>

                <div class="fields is-pair">
                    <x-crudPackage::form.field label="Tema" name="theme" class="is-wide" required>
                        <input type="hidden" name="theme" :value="theme" value="{{ $theme }}">

                        <div class="themes" role="radiogroup" aria-label="Tema">
                            @foreach ($themes as $item)
                                <div class="theme-card" :class="theme === @js($item['name']) && 'is-on'">
                                    <button
                                        type="button"
                                        class="theme-pick"
                                        role="radio"
                                        :aria-checked="theme === @js($item['name'])"
                                        @click="pick(@js($item['name']))"
                                    >
                                        <span class="theme-shot">
                                            @if ($item['previews'])
                                                <img src="{{ $item['previews'][0] }}" alt="{{ $item['title'] }} temasının önizlemesi">
                                            @else
                                                <span class="theme-shot-empty">Önizleme yok</span>
                                            @endif
                                        </span>

                                        <span class="theme-name">
                                            <span class="mark" :class="theme !== @js($item['name']) && 'is-off'" aria-hidden="true"></span>
                                            {{ $item['title'] }}
                                        </span>
                                    </button>

                                    @if ($item['previews'])
                                        <button type="button" class="text-button" @click="open(@js($item['name']))">Önizle ({{ count($item['previews']) }})</button>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <p class="field-hint" x-show="hints[theme]" x-text="hints[theme]"></p>
                    </x-crudPackage::form.field>
                </div>
            </section>
        @else
            <input type="hidden" name="theme" value="{{ $activeTheme }}">
        @endif

        <section class="group">
            <div class="group-head">
                <span class="group-number">{{ $number() }}</span>
                <h2 class="group-title">Dil ve yazı tipi</h2>
                <p class="group-text">Seçilen diller içerik formlarında sekme olarak açılır.</p>
            </div>

            <div class="fields is-pair">
                <x-crudPackage::form.select
                    name="languages"
                    label="Diller"
                    :options="$languages->pluck('title', 'id')->all()"
                    :selected="$selected"
                    placeholder="Dil seçin"
                    :sort="false"
                    searchable
                    multiple
                />

                @if (count($fonts) > 0)
                    <x-crudPackage::form.select
                        name="font"
                        label="Yazı tipi"
                        :options="array_combine($fonts, $fonts)"
                        :selected="$font"
                        placeholder="Varsayılan"
                        hint="Google Fonts listesinden seçilir."
                        searchable
                    />
                @else
                    <x-crudPackage::form.input
                        name="font"
                        label="Yazı tipi"
                        :value="$font"
                        placeholder="Google Fonts yazı tipi adı (ör. Poppins)"
                        hint="Tüm yazı tipi listesi için .env dosyasına GOOGLE_FONTS_API_KEY ekleyin."
                    />
                @endif

                <x-crudPackage::form.field label="Örnek" class="is-wide">
                    <template x-if="font">
                        <link rel="stylesheet" :href="'https://fonts.googleapis.com/css2?family=' + encodeURIComponent(font) + ':wght@400&display=swap'">
                    </template>

                    <div class="sample" :style="{ fontFamily: font ? `'${font}', Poppins, sans-serif` : `Poppins, 'Helvetica Neue', Arial, sans-serif` }">Tek yerden yönet. Şirketiniz, içeriğiniz, ekibiniz · 0123456789</div>
                </x-crudPackage::form.field>
            </div>
        </section>

        <section class="group">
            <div class="group-head">
                <span class="group-number">{{ $number() }}</span>
                <h2 class="group-title">Görseller</h2>
                <p class="group-text">Logo, tarayıcı ikonu, yükleme animasyonu ve giriş ekranının fotoğrafı.</p>
            </div>

            <div class="fields is-pair">
                <x-crudPackage::form.image
                    name="logo"
                    label="Logo"
                    :value="$image($value->logo)"
                    :fallback="$fallback('logo')"
                    :empty="$origin('logo')"
                    :accept="implode(',', $images)"
                    hint="Açık zeminlerde kullanılır."
                />

                @foreach ($themeFields as $field => $config)
                    <x-crudPackage::form.image
                        :name="$field"
                        :label="$config['label']"
                        :value="$image($value->{$field})"
                        :accept="implode(',', $images)"
                        :badge="count($config['themes']) < count($themes) ? implode(', ', $config['titles']) . ' teması' : null"
                        :class="str_ends_with($field, '_reverse') ? 'is-dark' : null"
                        x-show="{{ \Illuminate\Support\Js::from($config['themes']) }}.includes(theme)"
                        x-cloak
                    />
                @endforeach

                <x-crudPackage::form.image
                    name="icon"
                    label="İkon"
                    :value="$image($value->icon)"
                    :fallback="$fallback('icon')"
                    :empty="$origin('icon')"
                    :accept="implode(',', $images)"
                    class="is-icon"
                />

                <x-crudPackage::form.image
                    name="loader"
                    label="Yükleme animasyonu"
                    :value="$image($value->loader)"
                    accept="image/gif,image/png,image/webp,image/svg+xml"
                    empty="Varsayılan · simgeden çizilir"
                    pick="Dosya yükle"
                    badge="Zaurac teması"
                    badge-when="theme === 'zaurac'"
                    hint="Boşken renklerden türetilen simge animasyonu kullanılır; dosya yüklenirse onun yerine o gösterilir."
                    class="is-icon"
                >
                    <x-slot:placeholder>
                        <x-crudPackage::ui.loader :size="72" />
                    </x-slot:placeholder>
                </x-crudPackage::form.image>

                <x-crudPackage::form.image
                    name="bg_image"
                    label="Arka plan resmi"
                    :value="$image($value->bg_image)"
                    :fallback="$fallback('bg_image')"
                    :empty="$origin('bg_image')"
                    hint="Giriş ekranında ve panoda markanın renk tonuyla gösterilir."
                    class="is-cover"
                />
            </div>
        </section>

        <section class="group">
            <div class="group-head">
                <span class="group-number">{{ $number() }}</span>
                <h2 class="group-title">Renkler</h2>
                <p class="group-text">Ana renk bağlantı ve vurgularda, ikincil renk koyu zeminlerde kullanılır.</p>
            </div>

            <div class="fields is-pair">
                <x-crudPackage::form.color name="color_1" label="Ana renk" :value="old('color_1', $value->color_1)" fallback="#2900FF" />
                <x-crudPackage::form.color name="color_2" label="İkincil renk" :value="old('color_2', $value->color_2)" fallback="#001244" />

                <x-crudPackage::form.field label="Önizleme" class="is-wide">
                    <div class="swatch" :style="{ '--primaryColor': colors.color_1, '--secondaryColor': colors.color_2 }">
                        <div class="swatch-hero">
                            <div class="strip" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span><span></span></div>

                            <div class="swatch-body">
                                <div>
                                    <p class="tag">Pano · İçerik</p>
                                    <p class="swatch-title">Projeler.</p>
                                </div>

                                <span class="swatch-button">Proje ekle</span>
                            </div>
                        </div>

                        <div class="swatch-side">
                            <span class="swatch-link">Bağlantı rengi</span>
                            <span class="swatch-state"><span aria-hidden="true"></span>Aktif</span>
                            <span class="swatch-note">Vurgu rengi #1DE6FF sabittir.</span>
                        </div>
                    </div>
                </x-crudPackage::form.field>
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

        <template x-teleport="body">
            <div
                class="gallery"
                :class="gallery && 'is-open'"
                role="dialog"
                aria-modal="true"
                :aria-label="shown ? shown.title + ' teması önizlemesi' : ''"
            >
                <template x-if="shown">
                    <div class="gallery-frame">
                        <div class="gallery-head">
                            <p class="tag" x-text="shown.title + ' teması'"></p>
                            <button type="button" class="close" aria-label="Önizlemeyi kapat" @click="gallery = null"><span></span><span></span></button>
                        </div>

                        <div class="gallery-stage">
                            <img :src="shown.slides[slide].url" :alt="shown.title + ' teması · ' + shown.slides[slide].name">
                        </div>

                        <div class="gallery-foot">
                            <div class="gallery-info">
                                <span class="gallery-counter" x-text="(slide + 1) + ' / ' + shown.slides.length"></span>
                                <span class="gallery-name" x-text="shown.slides[slide].name"></span>

                                <span class="gallery-steps" aria-hidden="true">
                                    <template x-for="(item, index) in shown.slides" :key="index">
                                        <span :class="index === slide && 'is-on'"></span>
                                    </template>
                                </span>
                            </div>

                            <div class="gallery-nav">
                                <button type="button" :disabled="slide === 0" @click="step(-1)">← Önceki</button>
                                <button type="button" :disabled="slide === shown.slides.length - 1" @click="step(1)">Sonraki →</button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </template>
    </form>
</x-crudPackage::layouts.app>
