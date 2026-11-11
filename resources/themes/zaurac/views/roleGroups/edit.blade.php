@php
    $editing = $roleGroup->exists;
    $name    = $editing ? $roleGroup->title : 'Yeni rol';
    $cells   = collect($groups)->flatMap(fn (array $group) => $group['items']);

    $sections = collect(['content' => 'İçerik modülleri', 'system' => 'Sistem', 'special' => 'Özel menüler'])
        ->map(fn (string $title, string $kind) =>
            [
                'title' => $title,
                'note'  => $kind === 'special' ? 'Yalnızca listeleme izni vardır' : collect($groups)->where('kind', $kind)->count() . ' modül',
                'items' => collect($groups)->where('kind', $kind),
            ])
        ->filter(fn (array $section) => $section['items']->isNotEmpty());

    $restored = session()->hasOldInput();
    $checked  = fn (array $item) => $restored ? filled(old(str_replace(['[', ']'], ['.', ''], $item['name']))) : $item['checked'];

    $usage = match (true)
    {
        ! $editing                  => null,
        $roleGroup->users_count > 0 => $roleGroup->users_count . ' kullanıcı bu rolü kullanıyor.',
        default                     => 'Bu rolü kullanan kullanıcı yok.',
    };
@endphp

<x-crudPackage::layouts.app
    :title="$name"
    :heading="$name . '.'"
    :detail="true"
    :meta="$usage"
    :breadcrumb="[['label' => 'Yetkiler', 'url' => route('role-groups.index')], ['label' => $name]]"
>
    <form
        method="POST"
        action="{{ $editing ? route('role-groups.update', $roleGroup) : route('role-groups.store') }}"
        class="module-form is-flush"
        x-data="{ dirty: false, empty: false }"
        @input="dirty = true"
        @change="dirty = true; empty = false"
        @submit="if (! $el.querySelector('input[data-matrix-cell]:checked')) { $event.preventDefault(); empty = true }"
    >
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div class="module-form-body">
            <div class="field-narrow">
                <x-crudPackage::form.input name="title" label="Başlık" :value="old('title', $roleGroup->title)" required />
            </div>
        </div>

        <section class="detail-section is-flush" x-data="checkMatrix">
            <div class="section-head is-split">
                <div>
                    <h2 class="section-title is-small">İzinler.</h2>
                    <p class="section-text">Satır başındaki kutu modülün bütün izinlerini, sütun başlığı o izni bütün modüllerde açıp kapatır.</p>
                </div>

                <span class="matrix-total"><b x-text="count()">{{ $cells->filter($checked)->count() }}</b> / {{ $cells->count() }} izin açık</span>
            </div>

            <x-crudPackage::ui.alert tone="danger" title="Lütfen alanları doldurun." x-show="empty" x-cloak>En az bir rol izni seçilmelidir.</x-crudPackage::ui.alert>

            <div class="matrix-scroll">
                <div class="matrix has-all" role="table" aria-label="İzinler" style="--matrix-columns: {{ count($permissions) }}">
                    <div class="matrix-row is-head" role="row">
                        <div class="matrix-head is-first" role="columnheader">Modül</div>
                        <div class="matrix-head is-static" role="columnheader">Hepsi</div>

                        @foreach ($permissions as $key => $label)
                            @php $column = $cells->where('key', $key); @endphp

                            <div role="columnheader">
                                <button
                                    type="button"
                                    @class(['matrix-head', 'is-full' => $column->isNotEmpty() && $column->every($checked)])
                                    :class="full({{ $key }}) && 'is-full'"
                                    :title="full({{ $key }}) ? 'Bu izni bütün modüllerde kapat' : 'Bu izni bütün modüllerde aç'"
                                    @click="toggleColumn({{ $key }})"
                                >
                                    {{ $label }}
                                    <b x-text="count({{ $key }}) + ' / ' + total({{ $key }})">{{ $column->filter($checked)->count() }} / {{ $column->count() }}</b>
                                </button>
                            </div>
                        @endforeach
                    </div>

                    @foreach ($sections as $section)
                        <div class="matrix-group" role="row">
                            <strong role="cell">{{ $section['title'] }}</strong>
                            <span role="cell">{{ $section['note'] }}</span>
                        </div>

                        @foreach ($section['items'] as $row => $group)
                            <div class="matrix-row" role="row">
                                <div class="matrix-module" role="rowheader">
                                    {{ $group['label'] }}
                                    <span x-text="count(null, {{ $row }}) + '/' + total(null, {{ $row }})">{{ collect($group['items'])->filter($checked)->count() }}/{{ count($group['items']) }}</span>
                                </div>

                                <div class="matrix-cell is-all" role="cell">
                                    <x-crudPackage::form.checkbox
                                        :checked="collect($group['items'])->every($checked)"
                                        :aria-label="$group['label'] . ': hepsi'"
                                        x-effect="$el.checked = full(null, {{ $row }}); $el.indeterminate = partial({{ $row }})"
                                        x-on:change.stop="toggleRow({{ $row }}, $event.target.checked)"
                                    />
                                </div>

                                @foreach ($permissions as $key => $label)
                                    @php $item = collect($group['items'])->firstWhere('key', $key); @endphp

                                    <div class="matrix-cell" role="cell">
                                        @if ($item)
                                            <x-crudPackage::form.checkbox
                                                :name="$item['name']"
                                                :checked="$checked($item)"
                                                :aria-label="$group['label'] . ': ' . $label"
                                                data-matrix-cell
                                                :data-matrix-row="$row"
                                                :data-matrix-column="$key"
                                            />
                                        @else
                                            <span class="not-applicable" aria-label="Bu izin yok">—</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    @endforeach
                </div>
            </div>
        </section>

        <div class="save-bar">
            <span class="save-state">
                <span aria-hidden="true" class="dirty-dot" :class="dirty && 'is-on'"></span>
                <span x-text="dirty ? 'Kaydedilmemiş değişiklik var' : 'Değişiklik yok'">Değişiklik yok</span>
            </span>

            <div class="save-actions">
                <x-crudPackage::ui.cancel-button :href="route('role-groups.index')" size="field" />

                <x-crudPackage::ui.button type="submit" size="field">Kaydet</x-crudPackage::ui.button>
            </div>
        </div>
    </form>
</x-crudPackage::layouts.app>
