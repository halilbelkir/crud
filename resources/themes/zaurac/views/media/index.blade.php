@php
    use crudPackage\Support\Permissions;
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Facades\Storage;

    $storage   = Storage::disk($disk);
    $canUpload = Permissions::allows('media.upload');
    $canDelete = Permissions::allows('media.delete');
    $current   = count($segments) ? $segments[count($segments) - 1] : 'Medya';
    $location  = rtrim((string) parse_url($storage->url(''), PHP_URL_PATH), '/') . '/' . ($path ? $path . '/' : '');
    $inside    = $path ? count($storage->allFiles($path)) : 0;

    $crumbs = [['label' => 'Medya', 'url' => route('media.index')]];

    foreach ($segments as $index => $segment)
    {
        $crumbs[] = ['label' => $segment, 'url' => route('media.index', ['path' => implode('/', array_slice($segments, 0, $index + 1))])];
    }

    $size = fn (int $bytes) => match (true)
    {
        $bytes < 1024    => $bytes . ' B',
        $bytes < 1048576 => str_replace('.', ',', number_format($bytes / 1024, 1, '.', '')) . ' KB',
        default          => str_replace('.', ',', number_format($bytes / 1048576, 2, '.', '')) . ' MB',
    };

    $items = collect($files)->map(function (string $file) use ($storage, $size)
    {
        $url       = url($storage->url($file));
        $preview   = filePreview($file, $url, route('media.download', ['path' => $file]));
        $measure   = $preview['kind'] === 'image' && $preview['extension'] !== 'svg' ? rescue(fn () => getimagesize($storage->path($file)), false, false) : false;
        $dimension = $measure ? $measure[0] . ' × ' . $measure[1] : null;
        $weight    = $size($storage->size($file));

        return $preview +
            [
                'path'      => $file,
                'type'      => mb_strtoupper($preview['extension']),
                'size'      => $weight,
                'dimension' => $dimension ?? '—',
                'meta'      => $weight . ($dimension ? ' · ' . $dimension : ''),
                'date'      => Carbon::createFromTimestamp($storage->lastModified($file))->timezone(config('app.timezone'))->format('d.m.Y H:i'),
                'delete'    => route('media.delete', ['path' => $file]),
            ];
    });

    $count = collect([count($folders) ? count($folders) . ' klasör' : null, count($files) . ' dosya'])->filter()->implode(' · ');
@endphp

<x-crudPackage::layouts.app
    title="Medya"
    :breadcrumb="[['label' => 'Yönetim'], ['label' => 'Medya']]"
    description="Sitenin görselleri ve dosyaları. Bir dosyayı seçip adresini kopyalayın, indirin ya da silin."
>
    @if ($canUpload)
        <x-slot:actions>
            <button type="button" class="button is-secondary" x-data @click="$dispatch('drawer-open', 'media-folder')">Yeni klasör</button>
            <button type="button" class="button" x-data @click="$dispatch('drawer-open', 'media-upload')">Dosya yükle</button>
        </x-slot:actions>
    @endif

    <div class="media" x-data="mediaLibrary">
        <div class="media-bar">
            <nav class="media-path" aria-label="Klasör yolu">
                @foreach ($crumbs as $crumb)
                    @if ($loop->last)
                        <b aria-current="page">{{ $crumb['label'] }}</b>
                    @else
                        <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a><i aria-hidden="true">/</i>
                    @endif
                @endforeach

                <span class="media-count" data-refresh="media-count">{{ $count }}</span>
            </nav>

            @if ($path && $canDelete)
                <form method="POST" action="{{ route('media.delete', ['path' => $path]) }}">
                    @csrf
                    @method('DELETE')

                    <button
                        type="button"
                        class="text-button is-quiet"
                        @click="$store.dialog.ask(
                        {
                            title: @js($current . ' klasörü silinsin mi?'),
                            message: @js($inside ? 'Klasördeki ' . $inside . ' dosya da kalıcı olarak silinir.' : 'Klasör boş; yalnızca klasör silinir.'),
                            verify: 'SİL',
                            confirmLabel: 'Kalıcı olarak sil',
                            action: () => window.submitForm($el.closest('form')),
                        })"
                    >Bu klasörü sil</button>
                </form>
            @endif
        </div>

        <div class="library">
            <div data-refresh="media">
                @if (count($folders) || $items->isNotEmpty())
                    <div class="tiles" role="list" aria-label="Klasörler ve dosyalar">
                        @foreach ($folders as $folder)
                            <a href="{{ route('media.index', ['path' => $folder]) }}" class="tile is-folder" role="listitem">
                                <span class="tile-thumb">
                                    <svg class="folder-mark" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6.5h6l2 2.5h10v10H3z"></path><path d="M3 11h18"></path></svg>
                                </span>
                                <span class="tile-name" title="{{ basename($folder) }}">{{ basename($folder) }}</span>
                                <span class="tile-meta">Klasör · açmak için tıklayın</span>
                            </a>
                        @endforeach

                        @foreach ($items as $item)
                            <button
                                type="button"
                                class="tile"
                                role="listitem"
                                :class="{ 'is-on': selected?.path === @js($item['path']) }"
                                :aria-pressed="selected?.path === @js($item['path']) ? 'true' : 'false'"
                                @click="select(@js($item))"
                            >
                                <span class="tile-thumb">
                                    @if ($item['kind'] === 'image')
                                        <img src="{{ $item['url'] }}" alt="" loading="lazy">
                                    @else
                                        <span class="ext">{{ $item['type'] }}</span>
                                    @endif
                                </span>
                                <span class="tile-name" title="{{ $item['name'] }}">{{ $item['name'] }}</span>
                                <span class="tile-meta">{{ $item['meta'] }}</span>
                            </button>
                        @endforeach
                    </div>
                @else
                    <div class="library-empty">Bu klasör boş.@if ($canUpload) Sağ üstteki “Dosya yükle” ile ekleyin.@endif</div>
                @endif
            </div>

            <aside class="media-info" :class="{ 'is-empty': ! selected }" aria-label="Seçili dosya">
                <template x-if="! selected">
                    <div class="media-info-empty">
                        <b>Bir dosya seçin.</b>
                        <span>Adresini kopyalamak, indirmek ya da silmek için soldan bir dosyaya tıklayın.</span>
                    </div>
                </template>

                <template x-if="selected">
                    <div class="media-info-body">
                        <button type="button" class="text-button is-quiet media-info-close" @click="clear()">Kapat</button>

                        <div class="media-info-preview">
                            <template x-if="selected.kind === 'image'">
                                <img :src="selected.url" :alt="selected.name">
                            </template>

                            <template x-if="selected.kind === 'video'">
                                <video :src="selected.url" controls preload="metadata"></video>
                            </template>

                            <template x-if="selected.kind !== 'image' && selected.kind !== 'video'">
                                <span class="ext is-large" x-text="selected.type"></span>
                            </template>
                        </div>

                        <template x-if="selected.kind === 'audio'">
                            <audio :src="selected.url" controls preload="metadata" class="media-info-audio"></audio>
                        </template>

                        <h2 class="media-info-title" x-text="selected.name"></h2>

                        <dl class="media-facts">
                            <div><dt>Boyut</dt><dd x-text="selected.size"></dd></div>
                            <div><dt>Tür</dt><dd x-text="selected.type"></dd></div>
                            <div><dt>Yüklenme</dt><dd x-text="selected.date"></dd></div>
                            <div><dt>Ölçü</dt><dd x-text="selected.dimension"></dd></div>
                        </dl>

                        <div>
                            <span class="field-label"><span>Adres</span></span>

                            <div class="media-copy">
                                <code aria-label="Dosyanın adresi" x-text="selected.url"></code>
                                <button type="button" :class="{ 'is-done': copied }" @click="copy()" x-text="copied ? 'Kopyalandı' : 'Kopyala'"></button>
                            </div>

                            <p class="field-hint">İçerikte ya da başka bir sitede bu adresle kullanılır.</p>
                        </div>

                        <div class="media-info-actions">
                            <a :href="selected.download" class="sheet-button">
                                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v11"></path><path d="M7 10l5 5 5-5"></path><path d="M5 20h14"></path></svg>
                                İndir
                            </a>

                            <a :href="selected.url" target="_blank" rel="noopener" class="text-button">
                                Yeni sekmede aç
                                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17L17 7"></path><path d="M8 7h9v9"></path></svg>
                            </a>

                            @if ($canDelete)
                                <form method="POST" :action="selected.delete">
                                    @csrf
                                    @method('DELETE')

                                    <button type="button" class="text-button is-danger" @click="remove($el.closest('form'))">Sil</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </template>
            </aside>
        </div>
    </div>

    @if ($canUpload)
        <x-crudPackage::ui.drawer name="media-upload" tag="Dosya yükle" :title="$current . ' klasörüne'" :subtitle="$location" width="600px">
            <form
                method="POST"
                action="{{ route('media.upload') }}"
                enctype="multipart/form-data"
                class="sheet-form is-fill"
                x-data="mediaUpload(@js($items->pluck('name')->values()))"
            >
                @csrf
                <input type="hidden" name="path" value="{{ $path }}">

                <div>
                    <label
                        class="dropzone"
                        :class="{ 'is-over': over }"
                        @dragover.prevent="over = true"
                        @dragleave.prevent="over = false"
                        @drop.prevent="over = false; add($event.dataTransfer.files)"
                    >
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 15V4"></path><path d="M7 9l5-5 5 5"></path><path d="M4 15v5h16v-5"></path></svg>
                        <b>Dosyaları buraya bırakın</b>
                        <span>Birden çok dosya seçebilirsiniz.</span>
                        <span class="text-button">Bilgisayardan seçin</span>
                        <input type="file" name="files[]" multiple accept="{{ uploadAccept() }}" x-ref="input" class="sr-only" @change="add($event.target.files)">
                    </label>

                    @if ($errors->has('files') || $errors->has('files.*'))
                        <p class="field-error">{{ $errors->first('files') ?: $errors->first('files.*') }}</p>
                    @endif
                </div>

                <template x-if="queue.length">
                    <div class="queue" role="list" aria-label="Yüklenecek dosyalar">
                        <template x-for="(row, index) in rows" :key="row.name + index">
                            <div class="queue-row" role="listitem">
                                <div class="queue-name">
                                    <b x-text="row.name"></b>
                                    <span><span x-text="row.size"></span> · <code x-text="row.saved"></code> olarak kaydedilir</span>
                                </div>

                                <button type="button" class="text-button is-quiet" @click="remove(index)">Çıkar</button>
                            </div>
                        </template>
                    </div>
                </template>

                <div class="notice">Dosya adları küçük harfe ve tireye çevrilir. Klasörde aynı adlı dosya varsa sonuna sayı eklenir; eski dosya silinmez.</div>

                <div class="sheet-foot">
                    <button type="button" class="sheet-button is-ghost" @click="$dispatch('drawer-close', 'media-upload')">Vazgeç</button>
                    <button type="submit" class="sheet-button" :disabled="! queue.length" x-text="queue.length ? queue.length + ' dosyayı yükle' : 'Yükle'">Yükle</button>
                </div>
            </form>
        </x-crudPackage::ui.drawer>

        <x-crudPackage::ui.drawer name="media-folder" tag="Yeni klasör" :title="$current . ' içinde'" :subtitle="$location" width="600px">
            <form method="POST" action="{{ route('media.createFolder') }}" class="sheet-form is-fill" x-data="mediaFolder(@js($location))">
                @csrf
                <input type="hidden" name="path" value="{{ $path }}">

                <x-crudPackage::form.field label="Klasör adı" name="name" required>
                    <x-crudPackage::form.box :error="$errors->first('name')">
                        <input type="text" name="name" id="name" x-model="name" x-init="name = @js(old('name', ''))" placeholder="Örn. Ekip fotoğrafları" required autocomplete="off" class="flex-1 min-w-0 bg-transparent text-[15px] text-ink placeholder:text-faint outline-none">
                    </x-crudPackage::form.box>

                    @unless ($errors->has('name'))
                        <p class="field-hint" x-show="slug">Adresi <code x-text="target"></code> olur.</p>
                        <p class="field-hint" x-show="! slug">Adreste kullanılacağı için küçük harfe ve tireye çevrilir.</p>
                    @endunless
                </x-crudPackage::form.field>

                <div class="sheet-foot">
                    <button type="button" class="sheet-button is-ghost" @click="$dispatch('drawer-close', 'media-folder')">Vazgeç</button>
                    <button type="submit" class="sheet-button">Oluştur</button>
                </div>
            </form>
        </x-crudPackage::ui.drawer>

        @if ($errors->has('name'))
            <div x-data x-init="$nextTick(() => $dispatch('drawer-open', 'media-folder'))"></div>
        @elseif ($errors->has('files') || $errors->has('files.*'))
            <div x-data x-init="$nextTick(() => $dispatch('drawer-open', 'media-upload'))"></div>
        @endif
    @endif
</x-crudPackage::layouts.app>
