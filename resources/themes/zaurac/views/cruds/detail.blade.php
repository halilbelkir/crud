@php
    use crudPackage\Models\CrudItem;
    use crudPackage\Support\Actions;
    use crudPackage\Support\Permissions;
    use Illuminate\Support\Facades\Route;

    $editable    = Permissions::allows('cruds.edit');
    $description = trim(html_entity_decode(strip_tags((string) $crud->content)));
    $area        = json_decode($crud->area_1 ?? '{}', true) ?? [];
    $otherRoute  = json_decode($crud->other_route ?? '{}', true) ?? [];
    $languages   = collect(multipleLanguages() ?? [])->pluck('title')->filter();
    $marks       = ['required' => 'Zorunlu', 'browse' => 'Liste', 'add' => 'Ekleme', 'edit' => 'Düzenleme', 'read' => 'Detay'];

    $menu = array_values(array_filter(
        Actions::menu('cruds', $crud, ['except' => $crud->main == 1 ? ['delete'] : []]),
        fn ($item) => is_array($item) && ($item['danger'] ?? false)
    ));

    $menuColumn =
        [
            'type'   => 'actions',
            'status' => $crud->main != 1,
            'menu'   => $menu,
        ];

    $note = function (CrudItem $item)
    {
        $detail = json_decode($item->detail ?? '{}', true) ?? [];

        return match (true)
        {
            $item->relationship == 1 => implode(' · ', array_filter(['İlişki', $detail['type'] ?? null, $detail['table_name'] ?? null])),
            $item->repeater == 1     => 'Tekrarlanan · ' . (array_is_list($detail) ? count($detail) : 0) . ' alan',
            default                  => null,
        };
    };

    $total = $items->total();
@endphp

<x-crudPackage::layouts.app
    :title="$crud->title"
    :heading="$crud->title . '.'"
    :description="$description !== '' ? $description : null"
    :detail="true"
    :breadcrumb="[['label' => 'Modüller', 'url' => route('cruds.index')], ['label' => $crud->title]]"
>
    <x-slot:actions>
        @if ($menu || $crud->main != 1)
            <div class="hero-menu">
                <x-crudPackage::ui.datatable.cell :column="$menuColumn" :row="$crud" :row-title="$crud->title" record-label="modülü" />
            </div>
        @endif

        @if ($editable)
            <a href="{{ route('cruds.edit', $crud) }}" class="button">Düzenle</a>
        @endif
    </x-slot:actions>

    <x-slot:facts>
        <div><dt>Tablo</dt><dd><b>{{ $crud->table_name }}</b></dd></div>
        <div><dt>Adres</dt><dd><b>/{{ $crud->slug }}</b></dd></div>
        <div><dt>Alan</dt><dd><b>{{ $total }}</b> <span>alan</span></dd></div>
        <div><dt>Durum</dt><dd>{{ $crud->status == 1 ? 'Aktif' : 'Pasif' }}</dd></div>
    </x-slot:facts>

    <div class="detail-sections">

        <section class="detail-section">
            <h2 class="section-title is-small">Genel bilgiler.</h2>

            <dl class="facts is-compact">
                <div class="fact"><dt class="fact-label">Tekil ad</dt><dd class="fact-value">{{ $crud->display_single ?: '—' }}</dd></div>
                <div class="fact"><dt class="fact-label">Çoğul ad</dt><dd class="fact-value">{{ $crud->display_plural ?: '—' }}</dd></div>
                <div class="fact"><dt class="fact-label">Model</dt><dd class="fact-value"><code>{{ $crud->model }}</code></dd></div>

                <div class="fact">
                    <dt class="fact-label">Sıralama</dt>
                    <dd class="fact-value">
                        @if (isset($area['order_column_name']))
                            <code>{{ $area['order_column_name'] }}</code> <span>· {{ ($area['order_direction'] ?? 'asc') === 'desc' ? 'azalan' : 'artan' }}</span>
                        @else
                            <span>Eklenme sırası</span>
                        @endif
                    </dd>
                </div>

                <div class="fact"><dt class="fact-label">Kayıt düzeni</dt><dd class="fact-value">{{ $crud->only_edit == 1 ? 'Tek kayıt' : 'Liste' }}</dd></div>

                <div class="fact">
                    <dt class="fact-label">Çok dilli</dt>
                    <dd class="fact-value">
                        {{ $crud->translatable == 1 ? 'Açık' : 'Kapalı' }}

                        @if ($crud->translatable == 1 && $languages->isNotEmpty())
                            <span>· {{ $languages->implode(', ') }}</span>
                        @endif
                    </dd>
                </div>

                <div class="fact">
                    <dt class="fact-label">Kaydettikten sonra</dt>
                    <dd class="fact-value">
                        @if (filled($otherRoute['route'] ?? null))
                            <code>{{ $otherRoute['route'] }}</code>
                        @else
                            <span>{{ $crud->only_edit == 1 ? 'Formda kalır' : 'Listeye döner' }}</span>
                        @endif
                    </dd>
                </div>
            </dl>
        </section>

        <section class="detail-section is-flush">
            <div class="section-head is-split">
                <div>
                    <h2 class="section-title is-small">Alanlar.</h2>
                    <p class="section-text">
                        Form ve detay bu sırayla açılır.
                        @if ($editable)
                            Sırayı değiştirmek için satırı tutup sürükleyin ya da oklarla taşıyın; değişiklik hemen kaydedilir.
                        @endif
                    </p>
                </div>

                <div class="legend">
                    <span><i class="mark" aria-hidden="true"></i>Görünür</span>
                    <span><i class="mark is-off" aria-hidden="true"></i>Görünmez</span>
                </div>
            </div>

            <div class="matrix-scroll">
                <div
                    class="matrix is-fields"
                    role="table"
                    aria-label="Alanlar"
                    style="--matrix-columns: {{ count($marks) }}"
                    @if ($editable)
                        x-data
                        x-init="window.initSorting($el, @js(route('reorder')), 'crud-items')"
                    @endif
                >
                    <div class="matrix-row is-head" role="row">
                        <div class="matrix-head is-first" role="columnheader">Sıra</div>
                        <div class="matrix-head is-start" role="columnheader">Alan</div>
                        <div class="matrix-head is-start" role="columnheader">Tip</div>

                        @foreach ($marks as $label)
                            <div class="matrix-head" role="columnheader">{{ $label }}</div>
                        @endforeach
                    </div>

                    @foreach ($items as $item)
                        @php $itemNote = $note($item); @endphp

                        <div class="matrix-row" role="row" data-row="{{ $item->getKey() }}" data-row-label="{{ $item->title }}">
                            <div class="matrix-cell is-handle" role="cell">
                                <span @class(['handle', 'is-static' => ! $editable]) @if ($editable) data-drag title="Sürükleyerek sırala" @endif>
                                    <i aria-hidden="true"></i>{{ str_pad((string) ($items->firstItem() + $loop->index), 2, '0', STR_PAD_LEFT) }}
                                </span>
                            </div>

                            <div class="matrix-cell is-name" role="cell">
                                <span class="field-name"><b>{{ $item->title }}</b><code>{{ $item->column_name }}</code></span>

                                @if ($editable)
                                    <span class="move">
                                        <button type="button" data-move="-1" aria-label="{{ $item->title }} alanını yukarı taşı" @disabled($loop->first)>↑</button>
                                        <button type="button" data-move="1" aria-label="{{ $item->title }} alanını aşağı taşı" @disabled($loop->last)>↓</button>
                                    </span>
                                @endif
                            </div>

                            <div class="matrix-cell is-type" role="cell">
                                <span class="field-type">
                                    {{ $item->type->title ?? '—' }}

                                    @if ($itemNote)
                                        <small>{{ $itemNote }}</small>
                                    @endif
                                </span>
                            </div>

                            @foreach ($marks as $key => $label)
                                @php $on = $item->{$key} == 1; @endphp

                                <div class="matrix-cell" role="cell">
                                    <i @class(['mark', 'is-off' => ! $on]) role="img" aria-label="{{ $item->title }}, {{ $label }}: {{ $on ? 'görünür' : 'görünmez' }}"></i>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>

            @if ($items->isEmpty())
                <p class="people-empty">Bu modülde henüz alan tanımlanmamış.</p>
            @endif
        </section>

        <div class="detail-foot">
            <a href="{{ route('cruds.index') }}" class="detail-link">← Modüllere dön</a>

            @if ($editable)
                <a href="{{ route('cruds.edit', $crud) }}" class="detail-link is-strong">Düzenle →</a>
            @endif
        </div>

    </div>
</x-crudPackage::layouts.app>
