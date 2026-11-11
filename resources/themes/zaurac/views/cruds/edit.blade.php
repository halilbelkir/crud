@php
    use Illuminate\Support\HtmlString;
    use Illuminate\Support\Js;

    $editing   = $crud->exists;
    $hasOld    = session()->hasOldInput('columns');
    $action    = $editing ? route('cruds.update', $crud) : route('cruds.store');
    $back      = $editing ? route('cruds.show', $crud) : route('cruds.index', ['scope' => 'tables']);
    $heading   = $editing ? $crud->title . '.' : 'Yeni modül.';
    $typeKeys  = array_flip($formTypeKeys);
    $flags     = ['required' => 'Zorunlu', 'browse' => 'Liste', 'add' => 'Ekleme', 'edit' => 'Düzenleme', 'read' => 'Detay'];
    $relations = ['relationship_title', 'relationship', 'relationship_table_name', 'relationship_table_model', 'show_column', 'match_column', 'relationship_column_name', 'relationship_pivot_table_name'];

    $groups =
        [
            'Yazı'          => ['text', 'textarea', 'editor', 'number', 'password', 'hidden'],
            'Seçim'         => ['select', 'select2', 'radio', 'checkbox', 'switch'],
            'Tarih ve renk' => ['date', 'datetime', 'color'],
            'Dosya'         => ['image', 'file'],
            'Tekrarlayan'   => ['repeater'],
        ];

    $typeGroups = collect($groups)
        ->map(fn (array $keys) => collect($keys)->filter(fn ($key) => isset($formTypeKeys[$key]))->mapWithKeys(fn ($key) => [$formTypeKeys[$key] => $formTypes[$formTypeKeys[$key]] ?? $key])->all())
        ->put('Diğer', collect($formTypes)->reject(fn ($title, $id) => in_array($typeKeys[$id] ?? null, array_merge(...array_values($groups)), true))->all())
        ->filter();

    $catalog =
        [
            'validation'    => ['text' => 'Doğrulama kuralları', 'sample' => 'max:255'],
            'maxlength'     => ['text' => 'En fazla karakter; formda sayaç çıkar', 'sample' => 160],
            'slug-generate' => ['text' => 'Yazılanı adres biçiminde bu sütuna yazar', 'sample' => ['column_name' => 'slug']],
            'rows'          => ['text' => 'Satır sayısı', 'sample' => 4],
            'height'        => ['text' => 'Editör yüksekliği (px)', 'sample' => 320],
            'format'        => ['text' => 'Gösterim biçimi', 'sample' => 'd.m.Y'],
            'items'         => ['text' => 'Seçenekler: değer ve etiket', 'sample' => ['1' => 'Seçenek']],
            'multiple'      => ['text' => 'Birden fazla seçim', 'sample' => true],
            'on'            => ['text' => 'Açıkken yazan', 'sample' => 'Evet'],
            'off'           => ['text' => 'Kapalıyken yazan', 'sample' => 'Hayır'],
            'realtime'      => ['text' => 'Listede anında değiştirilir', 'sample' => true],
            'checked'       => ['text' => 'Yeni kayıtta açık gelir', 'sample' => true],
            'info'          => ['text' => 'Alanın altında görünen açıklama', 'sample' => 'Kısa bir açıklama'],
            'model'         => ['text' => 'Seçenekleri getiren model', 'sample' => 'App\\Models\\Category'],
            'show_column'   => ['text' => 'Seçenekte görünen sütun', 'sample' => 'title'],
            'match_column'  => ['text' => 'Kaydedilen sütun', 'sample' => 'id'],
            'scope'         => ['text' => 'Modeldeki sorgu kapsamı', 'sample' => 'active'],
            'depends_on'    => ['text' => 'Bu alana göre süzülür: formdaki alan ve karşı sütun', 'sample' => ['field' => 'category_id', 'column' => 'category_id']],
        ];

    $keysByType =
        [
            'text'     => ['validation', 'maxlength', 'slug-generate', 'info'],
            'textarea' => ['validation', 'maxlength', 'rows', 'info'],
            'editor'   => ['validation', 'height', 'info'],
            'number'   => ['validation', 'info'],
            'password' => ['validation', 'info'],
            'hidden'   => ['validation'],
            'color'    => ['validation', 'info'],
            'date'     => ['validation', 'format', 'info'],
            'datetime' => ['validation', 'format', 'info'],
            'select'   => ['items', 'validation', 'info'],
            'select2'  => ['items', 'multiple', 'validation', 'info'],
            'radio'    => ['items', 'validation', 'info'],
            'checkbox' => ['items', 'validation', 'info'],
            'switch'   => ['on', 'off', 'realtime', 'checked', 'info'],
            'image'    => ['validation', 'multiple', 'info'],
            'file'     => ['validation', 'multiple', 'info'],
            'relation' => ['model', 'show_column', 'match_column', 'scope', 'depends_on', 'multiple'],
        ];

    $rows = collect($fields)->map(function (array $field, int $index) use ($locked, $formTypeKeys, $hasOld, $flags)
    {
        $item    = $field['item'];
        $detail  = json_decode($item->detail ?? '{}', true) ?? [];
        $kind    = match (true)
        {
            $item && $item->relationship == 1      => 'relation',
            $item && $item->repeater == 1          => 'repeater',
            isset($locked[$field['name']])         => 'locked',
            default                                => '',
        };
        $typeId  = match ($kind)
        {
            'relation', 'repeater' => $item->form_type_id,
            'locked'               => $formTypeKeys[$locked[$field['name']]] ?? null,
            default                => old('columns.' . $index . '.form_type_id', $item->form_type_id ?? null),
        };

        return
            [
                'index'  => $index,
                'name'   => $field['name'],
                'item'   => $item,
                'kind'   => $kind,
                'typeId' => $typeId,
                'title'  => old('columns.' . $index . '.title', $item->title ?? $field['name']),
                'detail' => old('columns.' . $index . '.detail', $item->detail ?? '{}'),
                'info'   => ($detail['type'] ?? null) === 'belongsToMany' ? 'ara tablo · ' . ($detail['pivot_table'] ?? '—') : $field['type'] . ' · ' . ($field['nullable'] ? 'boş olabilir' : 'zorunlu'),
                'note'   => match ($kind)
                {
                    'relation' => $detail['type'] ?? 'ilişki',
                    'repeater' => 'satırları panelde',
                    'locked'   => 'sabit',
                    default    => null,
                },
                'flags'  => collect($flags)->mapWithKeys(fn ($label, $key) => [$key => $hasOld ? (bool) old('columns.' . $index . '.' . $key) : (($item->{$key} ?? 0) == 1)])->all(),
            ];
    });

    $missing = collect($errors->keys())->filter(fn ($key) => preg_match('/^columns\.\d+\.form_type_id$/', $key))->count();
    $other   = $errors->any() && ! $errors->hasAny($relations) && ! $errors->has('repeater_column_name') && ! collect($errors->keys())->contains(fn ($key) => str_starts_with($key, 'repeaterArea') || preg_match('/^columns\.\d+\.form_type_id$/', $key));
    $route   = old('other_route', $crud->other_route ?: '{}');
@endphp

<x-crudPackage::layouts.app
    :title="$editing ? $crud->title . ' düzenle' : 'Yeni modül'"
    :heading="$heading"
    :description="$editing ? $crud->table_name . ' tablosundan oluşturulan modül. Adlar, davranış ve alanlar.' : $crud->table_name . ' tablosundan modül oluşturuluyor. Kaydedilince menüye eklenir ve bütün rollere tam izinle açılır.'"
    :breadcrumb="[['label' => 'Modüller', 'url' => route('cruds.index')], ['label' => $editing ? $crud->title : 'Yeni modül']]"
>
    <div
        x-data="crudFields({
            catalog: {{ Js::from($catalog) }},
            typeKeys: {{ Js::from($keysByType) }},
            types: {{ Js::from($typeKeys) }},
        })"
    >
        <form
            method="POST"
            action="{{ $action }}"
            class="settings-form crud-form"
            @input="dirty = true"
            @change="dirty = true"
        >
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <input type="hidden" name="table_name" value="{{ $crud->table_name }}">
            <input type="hidden" name="icon" value="{{ old('icon', $crud->icon) }}">

            @if ($other)
                <x-crudPackage::ui.alert tone="danger" icon="alert">Formda düzeltilmesi gereken alanlar var.</x-crudPackage::ui.alert>
            @endif

            <section class="group">
                <div class="group-head">
                    <span class="group-number">01</span>
                    <h2 class="group-title">Modül</h2>
                    <p class="group-text">Menüde, sayfa başlıklarında ve düğmelerde görünen adlar.</p>
                </div>

                <div class="fields is-pair">
                    <x-crudPackage::form.input
                        name="title"
                        label="Menü başlığı"
                        :value="old('title', $crud->title)"
                        hint="Menüde ve modül listesinde görünür."
                        x-data
                        x-on:input="{{ $editing ? '' : 'const target = $el.form?.querySelector(\'[name=slug]\'); if (target) target.value = window.slugify($el.value).toLowerCase()' }}"
                        required
                    />

                    <x-crudPackage::form.field label="Adres" name="slug" hint="Menü başlığından üretilir; sayfaların adresi olur." required>
                        <x-crudPackage::form.box :error="$errors->first('slug')" class="is-affix">
                            <span class="box-affix" aria-hidden="true">/</span>
                            <input type="text" name="slug" id="slug" value="{{ old('slug', $crud->slug) }}" placeholder="adres" required>
                        </x-crudPackage::form.box>
                    </x-crudPackage::form.field>

                    <x-crudPackage::form.input
                        name="display_single"
                        label="Tekil ad"
                        :value="old('display_single', $crud->display_single)"
                        :hint="'“' . ($crud->display_single ?: 'Kayıt') . ' ekle”, “' . ($crud->display_single ?: 'Kayıt') . ' düzenle” gibi yerlerde.'"
                        required
                    />

                    <x-crudPackage::form.input name="display_plural" label="Çoğul ad" :value="old('display_plural', $crud->display_plural)" hint="Listenin başlığı." required />

                    <x-crudPackage::form.input name="model" label="Model" :value="old('model', $crud->model)" hint="App\Models altında bir Eloquent model olmalı." class="is-code" required />

                    <x-crudPackage::form.field label="Tablo" hint="Modül bu tablodan oluşturuldu; değiştirilemez.">
                        <x-crudPackage::form.box disabled>
                            <span class="box-text is-code">{{ $crud->table_name }}</span>
                        </x-crudPackage::form.box>
                    </x-crudPackage::form.field>

                    <x-crudPackage::form.field label="Açıklama" name="content" hint="Listede başlığın altında ve kayıt formunun üstünde bilgi notu olarak görünür." class="is-wide">
                        <x-crudPackage::form.box size="area" :error="$errors->first('content')" multi>
                            <textarea name="content" id="content" rows="3" placeholder="Açıklama">{{ old('content', $crud->content) }}</textarea>
                        </x-crudPackage::form.box>
                    </x-crudPackage::form.field>
                </div>
            </section>

            <section class="group">
                <div class="group-head">
                    <span class="group-number">02</span>
                    <h2 class="group-title">Davranış</h2>
                    <p class="group-text">Kayıtların sırası, dil sekmeleri ve kaydettikten sonra gidilecek sayfa.</p>
                </div>

                <div class="fields is-pair">
                    <x-crudPackage::form.select
                        name="order_column_name"
                        label="Sıralama alanı"
                        :options="$columns"
                        :selected="old('order_column_name', $area['order_column_name'] ?? null)"
                        placeholder="Seçilmedi"
                        hint="Liste ve sitede bu alana göre sıralanır."
                        searchable
                    />

                    <div x-data="{ direction: @js((string) old('order_direction', $area['order_direction'] ?? 'asc')) }" @change="$event.target.name === 'order_direction' && (direction = $event.target.value)">
                        <x-crudPackage::form.segmented
                            name="order_direction"
                            label="Sıralama yönü"
                            :options="['asc' => 'Artan', 'desc' => 'Azalan']"
                            :selected="(string) old('order_direction', $area['order_direction'] ?? 'asc')"
                        />

                        <p class="field-hint" x-text="direction === 'desc' ? 'Büyükten küçüğe: en yeni en üstte.' : 'Küçükten büyüğe: 1, 2, 3…'"></p>
                    </div>

                    <div x-data="{ single: @js((string) old('only_edit', (int) ($crud->only_edit == 1))) }" @change="$event.target.name === 'only_edit' && (single = $event.target.value)">
                        <x-crudPackage::form.segmented
                            name="only_edit"
                            label="Kayıt düzeni"
                            :options="['0' => 'Liste', '1' => 'Tek kayıt']"
                            :selected="(string) old('only_edit', (int) ($crud->only_edit == 1))"
                        />

                        <p class="field-hint" x-text="single === '1' ? 'Liste açılmaz; menü doğrudan tek kaydın düzenleme formuna gider (Genel ayarlar gibi).' : 'Kayıtlar listelenir; eklenir, düzenlenir, silinir.'"></p>
                    </div>

                    <div x-data="{ multi: @js((string) old('translatable', (int) (($crud->translatable ?? 1) == 1))) }" @change="$event.target.name === 'translatable' && (multi = $event.target.value)">
                        <x-crudPackage::form.segmented
                            name="translatable"
                            label="Çok dilli"
                            :options="['1' => 'Açık', '0' => 'Kapalı']"
                            :selected="(string) old('translatable', (int) (($crud->translatable ?? 1) == 1))"
                        />

                        <p class="field-hint" x-text="multi === '1' ? 'Formda Ayarlar\'da seçilen diller sekme olarak çıkar.' : 'Form tek dilde açılır.'"></p>
                    </div>

                    <div
                        class="field is-wide"
                        x-data="{
                            text: {{ Js::from($route) }},

                            get error()
                            {
                                try
                                {
                                    JSON.parse(this.text.trim() || '{}');

                                    return '';
                                }
                                catch (error)
                                {
                                    return 'JSON hatalı: ' + error.message;
                                }
                            },
                        }"
                    >
                        <label for="other_route" class="field-label">
                            <span>Kaydettikten sonra</span>
                            <button type="button" class="field-label-link" @click="text = {{ Js::from(json_encode(['route' => ($crud->slug ?: 'modul') . '.index', 'params' => []], JSON_PRETTY_PRINT)) }}; dirty = true">Örneği yaz</button>
                        </label>

                        <textarea id="other_route" name="other_route" class="code-input is-small" spellcheck="false" x-model="text" :class="error && 'is-invalid'"></textarea>

                        <span class="code-state" :class="error && 'is-invalid'" x-text="error || (['', '{}'].includes(text.trim()) ? 'Boş: kaydettikten sonra listeye dönülür.' : 'Geçerli JSON')"></span>

                        @error('other_route')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>

            <section class="group is-stacked">
                <div class="group-head">
                    <div class="group-intro">
                        <span class="group-number">03</span>
                        <h2 class="group-title">Alanlar <span class="group-count">{{ $rows->count() }}</span></h2>
                        <p class="group-text">Tablonun sütunları. Görünecek adı ve tipi seçin, alanın nerede görüneceğini işaretleyin. Sırayı tutup sürükleyin; form ve detay bu sırayla açılır.</p>
                    </div>

                    @if ($editing)
                        <div class="group-actions">
                            <button type="button" class="text-button" @click="$dispatch('drawer-open', 'crud-relation')">+ İlişki ekle</button>
                            <button type="button" class="text-button" @click="$dispatch('drawer-open', 'crud-repeater')">+ Tekrarlanan alan ekle</button>
                        </div>
                    @endif
                </div>

                @unless ($editing)
                    <div class="notice">Sütunların adları şimdilik veritabanındaki adlarıdır. Her alana görünecek ad ve tip verin. İlişki ve tekrarlanan alan, modül oluşturulduktan sonra düzenlemede eklenir.</div>
                @endunless

                @if ($missing > 0)
                    <div class="form-alert" role="alert">
                        <strong>Tipi seçilmemiş {{ $missing }} alan var.</strong>
                        <span>Kırmızı çizgili satırlarda tip seçin.</span>
                    </div>
                @endif

                @error('columns')
                    <div class="form-alert" role="alert"><strong>{{ $message }}</strong></div>
                @enderror

                <div class="matrix-scroll">
                    <div class="matrix is-columns" role="table" aria-label="Modül alanları" x-data="checkMatrix">
                        <div class="matrix-row is-head" role="row">
                            <div class="matrix-head is-static" role="columnheader">Sıra</div>
                            <div class="matrix-head is-static" role="columnheader">Sütun</div>
                            <div class="matrix-head is-static" role="columnheader">Görünecek ad</div>
                            <div class="matrix-head is-static" role="columnheader">Tip</div>

                            @foreach ($flags as $key => $label)
                                @php $column = $rows->where('kind', '!=', 'locked'); @endphp

                                <div role="columnheader">
                                    <button
                                        type="button"
                                        @class(['matrix-head', 'is-full' => $column->isNotEmpty() && $column->every(fn ($row) => $row['flags'][$key])])
                                        :class="full(@js($key)) && 'is-full'"
                                        :title="(full(@js($key)) ? 'Bütün alanlarda kapat' : 'Bütün alanlarda aç') + ' · {{ $label }}'"
                                        @click="toggleColumn(@js($key))"
                                    >
                                        {{ $label }}
                                        <b x-text="count(@js($key)) + '/' + total(@js($key))">{{ $column->filter(fn ($row) => $row['flags'][$key])->count() }}/{{ $column->count() }}</b>
                                    </button>
                                </div>
                            @endforeach

                            <div class="matrix-head is-static" role="columnheader"><span class="sr-only">Ayrıntılar</span></div>
                        </div>

                        <div x-data x-init="window.initSorting($el)" class="matrix-body">
                            @foreach ($rows as $row)
                                @php
                                    $prefix  = 'columns[' . $row['index'] . ']';
                                    $invalid = $errors->has('columns.' . $row['index'] . '.form_type_id');
                                    $special = in_array($row['kind'], ['relation', 'repeater'], true);
                                @endphp

                                <div
                                    @class(['matrix-row', 'is-error' => $invalid])
                                    role="row"
                                    data-row="{{ $row['name'] }}"
                                    data-kind="{{ $row['kind'] }}"
                                    data-title="{{ $row['title'] }}"
                                    @if ($special)
                                        data-remove-url="{{ $row['kind'] === 'relation' ? route('cruds.relationship.destroy', $row['item']->id) : route('cruds.repeater.destroy', $row['item']->id) }}"
                                    @endif
                                >
                                    <input type="hidden" name="{{ $prefix }}[column_name]" value="{{ $row['name'] }}">
                                    <input type="hidden" name="{{ $prefix }}[id]" value="{{ $row['item']->id ?? '' }}">
                                    <input type="hidden" name="{{ $prefix }}[detail]" value="{{ $row['detail'] }}" data-detail>

                                    <div class="matrix-cell is-handle" role="cell">
                                        <span class="handle" data-drag title="Sürükleyerek sırala"><i aria-hidden="true"></i><span class="handle-count"></span></span>
                                    </div>

                                    <div class="matrix-cell is-column" role="cell">
                                        <div class="column">
                                            <b>{{ $row['name'] }}</b>
                                            <span>{{ $row['info'] }}</span>

                                            @if ($row['kind'] === 'relation')
                                                <span class="theme-label">İLİŞKİ</span>
                                            @elseif ($row['kind'] === 'repeater')
                                                <span class="theme-label">TEKRARLANAN</span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="matrix-cell is-title" role="cell">
                                        <input type="text" name="{{ $prefix }}[title]" value="{{ $row['title'] }}" class="cell-input" aria-label="{{ $row['name'] }} görünecek adı" @input="$el.closest('[data-row]').dataset.title = $el.value">
                                    </div>

                                    <div class="matrix-cell is-type" role="cell">
                                        @if ($row['kind'] === '')
                                            <select name="{{ $prefix }}[form_type_id]" @class(['cell-input', 'select', 'is-invalid' => $invalid]) aria-label="{{ $row['name'] }} tipi" data-type>
                                                <option value="">Tip seçin</option>

                                                @foreach ($typeGroups as $group => $options)
                                                    <optgroup label="{{ $group }}">
                                                        @foreach ($options as $id => $title)
                                                            <option value="{{ $id }}" @selected((string) $row['typeId'] === (string) $id)>{{ $title }}</option>
                                                        @endforeach
                                                    </optgroup>
                                                @endforeach
                                            </select>
                                        @else
                                            <input type="hidden" name="{{ $prefix }}[form_type_id]" value="{{ $row['typeId'] }}" data-type>

                                            <div class="cell-fixed">
                                                {{ $formTypes[$row['typeId']] ?? '—' }}
                                                <small>{{ $row['note'] }}</small>
                                            </div>
                                        @endif
                                    </div>

                                    @foreach ($flags as $key => $label)
                                        <div class="matrix-cell is-flag" role="cell">
                                            <x-crudPackage::form.checkbox
                                                :name="$prefix . '[' . $key . ']'"
                                                :checked="$row['flags'][$key]"
                                                :aria-label="$row['name'] . ' · ' . $label"
                                                :data-matrix-cell="$row['kind'] === 'locked' ? null : true"
                                                :data-matrix-column="$key"
                                            />
                                        </div>
                                    @endforeach

                                    <div class="matrix-cell is-detail" role="cell">
                                        <button type="button" class="detail-button" @click="edit($el.closest('[data-row]'))">
                                            Ayrıntılar
                                            <b x-text="detailCount($el.closest('[data-row]')) || ''" @input.window="$el.textContent = detailCount($el.closest('[data-row]')) || ''"></b>
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>

            <div class="save-bar">
                <span class="save-state">
                    <span aria-hidden="true" class="dirty-dot" :class="dirty && 'is-on'"></span>
                    <span x-text="dirty ? 'Kaydedilmemiş değişiklik var' : 'Değişiklik yok'">Değişiklik yok</span>
                </span>

                <div class="save-actions">
                    <x-crudPackage::ui.cancel-button :href="$back" size="field" />

                    <x-crudPackage::ui.button type="submit" size="field">{{ $editing ? 'Kaydet' : 'Modülü oluştur' }}</x-crudPackage::ui.button>
                </div>
            </div>
        </form>

        <x-crudPackage::ui.drawer name="crud-detail">
            <x-slot:heading>
                <p class="sheet-tag">Alan ayrıntıları</p>
                <h2 class="sheet-title" x-text="row?.dataset.title || row?.dataset.row"></h2>
                <p class="sheet-meta" x-text="row ? row.dataset.row + ' · ' + (kind === 'relation' ? 'İlişki' : kind === 'repeater' ? 'Tekrarlanan alan' : (row.querySelector('[data-type]')?.selectedOptions?.[0]?.text || row.querySelector('.cell-fixed')?.firstChild?.textContent?.trim() || 'tip seçilmedi')) : ''"></p>
            </x-slot:heading>

            <div class="field">
                <label for="crud-detail-json" class="field-label"><span>JSON</span></label>
                <textarea id="crud-detail-json" class="code-input" spellcheck="false" x-model="text" :class="error && 'is-invalid'"></textarea>
                <span class="code-state" :class="error && 'is-invalid'" x-text="state"></span>
            </div>

            <div class="field" x-show="keys.length">
                <span class="field-label"><span x-text="(kind === 'relation' ? 'İlişki' : (row?.querySelector('[data-type]')?.selectedOptions?.[0]?.text || 'Bu tip')) + ' için anahtarlar'"></span></span>

                <div class="keys">
                    <template x-for="key in keys" :key="key.name">
                        <div class="key">
                            <code x-text="key.name"></code>
                            <span x-text="key.text"></span>
                            <button type="button" :disabled="key.used || !! error" @click="add(key.name)" x-text="key.used ? 'Eklendi' : 'Ekle'"></button>
                        </div>
                    </template>
                </div>
            </div>

            <p class="field-hint" x-show="kind === 'repeater'">Her satırda <code>column_name</code>, <code>title</code> ve <code>form_type_id</code> gerekir; <code>validation</code>, <code>class</code>, <code>rows</code> isteğe bağlıdır.</p>

            <x-slot:footer>
                <button
                    type="button"
                    class="text-button is-quiet sheet-remove"
                    x-show="row?.dataset.removeUrl"
                    @click="$store.dialog.ask({
                        title: (row.dataset.title || row.dataset.row) + (kind === 'relation' ? ' ilişkisi kaldırılsın mı?' : ' tekrarlanan alanı kaldırılsın mı?'),
                        message: 'Alan normal alana döner; tanımlı ayrıntılar silinir.',
                        tone: 'danger',
                        confirmLabel: 'Evet, kaldır',
                        action: () => window.deleteRequest(row.dataset.removeUrl),
                    })"
                    x-text="kind === 'relation' ? 'İlişkiyi kaldır' : 'Tekrarlanan alanı kaldır'"
                ></button>

                <button type="button" class="sheet-button is-ghost" @click="$dispatch('drawer-close', 'crud-detail')">Vazgeç</button>
                <button type="button" class="sheet-button" :disabled="!! error" @click="apply()">Uygula</button>
            </x-slot:footer>
        </x-crudPackage::ui.drawer>

        @if ($editing)
            <x-crudPackage::ui.drawer name="crud-relation" :tag="$crud->title . ' · yeni ilişki'" title="İlişki ekle" :subtitle="$crud->table_name . ' tablosundan başka bir tabloya'">
                <form
                    id="crud-relation-form"
                    method="POST"
                    action="{{ route('cruds.relationship.store', $crud) }}"
                    class="sheet-form"
                    x-data="relationshipForm({
                        url: @js(route('cruds.create.columns')),
                        relation: @js(old('relationship', 'belongsTo')),
                        table: @js(old('relationship_table_name')),
                        picked: @js(['show_column' => old('show_column'), 'match_column' => old('match_column')]),
                    })"
                    @change="pick($event)"
                >
                    @csrf
                    @method('PUT')

                    <x-crudPackage::form.input name="relationship_title" label="Görünecek ad" placeholder="Örn. Etiketler" :value="old('relationship_title')" required />

                    <div>
                        <x-crudPackage::form.segmented
                            name="relationship"
                            label="İlişki türü"
                            class="is-four"
                            :columns="2"
                            :options="[
                                'hasOne'        => new HtmlString('Bire bir<small>hasOne</small>'),
                                'hasMany'       => new HtmlString('Bire çok<small>hasMany</small>'),
                                'belongsTo'     => new HtmlString('Bağlı olduğu<small>belongsTo</small>'),
                                'belongsToMany' => new HtmlString('Çoka çok<small>belongsToMany</small>'),
                            ]"
                            :selected="old('relationship', 'belongsTo')"
                            required
                        />

                        <p class="field-hint" x-text="{
                            hasOne: 'Her kaydın karşı tabloda tek bir kaydı vardır.',
                            hasMany: 'Her kaydın karşı tabloda birden çok kaydı vardır.',
                            belongsTo: 'Kayıt, karşı tablodaki tek bir kayda bağlıdır (örn. kategori).',
                            belongsToMany: 'Kayıt birden çok kayıtla eşleşir; eşleşmeler ara tabloda tutulur (örn. hizmetler).',
                        }[relation]"></p>
                    </div>

                    <div class="fields is-pair">
                        <x-crudPackage::form.select name="relationship_table_name" label="Bağlanacak tablo" :options="$tables" :selected="old('relationship_table_name')" placeholder="Tablo seçin" searchable required />

                        <x-crudPackage::form.input name="relationship_table_model" label="Tablonun modeli" :value="old('relationship_table_model')" placeholder="App\Models\Category" class="is-code" required />

                        <div class="field is-wide" x-show="relation === 'belongsToMany'" x-cloak>
                            <x-crudPackage::form.select name="relationship_pivot_table_name" label="Ara tablo" :options="$tables" :selected="old('relationship_pivot_table_name')" placeholder="Tablo seçin" hint="İki tabloyu eşleştiren tablo (pivot)." searchable required />
                        </div>

                        <div class="field is-wide" x-show="relation !== 'belongsToMany'">
                            <x-crudPackage::form.select name="relationship_column_name" label="Bu tablodaki alan" :options="$columns" :selected="old('relationship_column_name')" placeholder="Alan seçin" :hint="$crud->table_name . ' tablosunda ilişkiyi tutan sütun.'" searchable required />
                        </div>

                        <x-crudPackage::form.select name="show_column" label="Gösterilecek alan" :options="[]" placeholder="Önce tablo seçin" hint="Seçim kutusunda görünen yazı." searchable required />

                        <x-crudPackage::form.select name="match_column" label="Eşleşecek alan" :options="[]" placeholder="Önce tablo seçin" hint="Kaydedilen değer." searchable required />
                    </div>
                </form>

                <x-slot:footer>
                    <button type="button" class="sheet-button is-ghost" @click="$dispatch('drawer-close', 'crud-relation')">Vazgeç</button>
                    <button type="submit" form="crud-relation-form" class="sheet-button">İlişkiyi ekle</button>
                </x-slot:footer>
            </x-crudPackage::ui.drawer>

            @php
                $areas = old('repeaterArea', [['area_info' => '', 'form_type_id' => null]]);
                $area  = fn ($index, $value = []) => view('crudPackage::cruds.repeater-area', ['index' => $index, 'value' => $value, 'formTypes' => $formTypes, 'typeGroups' => $typeGroups])->render();
            @endphp

            <x-crudPackage::ui.drawer name="crud-repeater" :tag="$crud->title . ' · yeni tekrarlanan alan'" title="Tekrarlanan alan ekle" subtitle="Aynı alan grubunu satır satır girmek için">
                <form id="crud-repeater-form" method="POST" action="{{ route('cruds.repeater.store', $crud) }}" class="sheet-form" data-row-group>
                    @csrf
                    @method('PUT')

                    <x-crudPackage::form.select name="repeater_column_name" label="Tutulacak sütun" :options="$columns" :selected="old('repeater_column_name')" placeholder="Sütun seçin" hint="Satırlar bu sütuna JSON olarak kaydedilir." searchable required />

                    <div class="field">
                        <span class="field-label"><span>Satır alanları</span><span class="field-label-count"><span data-row-count>{{ count($areas) }}</span> alan</span></span>

                        @error('repeaterArea')
                            <p class="field-error">{{ $message }}</p>
                        @enderror

                        <div class="repeat-rows" data-rows data-sortable data-row-index="{{ count($areas) }}" x-data x-init="window.initSorting($el)">
                            @foreach ($areas as $index => $value)
                                {!! $area($index, $value) !!}
                            @endforeach
                        </div>

                        <template data-row-template>{!! $area('__index__') !!}</template>

                        <button type="button" class="text-button repeat-add" @click="window.addRow($el); $el.closest('[data-row-group]').querySelectorAll('[data-row-count]').forEach((counter) => counter.textContent = $el.closest('[data-row-group]').querySelectorAll('[data-repeater-row]').length)">+ Satır alanı ekle</button>

                        <p class="field-hint">Her alanda <code>column_name</code> ve <code>title</code> gerekir; <code>validation</code>, <code>class</code>, <code>rows</code> isteğe bağlıdır.</p>
                    </div>
                </form>

                <x-slot:footer>
                    <button type="button" class="sheet-button is-ghost" @click="$dispatch('drawer-close', 'crud-repeater')">Vazgeç</button>
                    <button type="submit" form="crud-repeater-form" class="sheet-button">Tekrarlanan alanı ekle</button>
                </x-slot:footer>
            </x-crudPackage::ui.drawer>

            @if ($errors->hasAny($relations))
                <div x-data x-init="$nextTick(() => $dispatch('drawer-open', 'crud-relation'))"></div>
            @elseif ($errors->has('repeater_column_name') || collect($errors->keys())->contains(fn ($key) => str_starts_with($key, 'repeaterArea')))
                <div x-data x-init="$nextTick(() => $dispatch('drawer-open', 'crud-repeater'))"></div>
            @endif
        @endif
    </div>
</x-crudPackage::layouts.app>
