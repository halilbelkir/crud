@php
    $first  = $title ?? ($crud->display_single . ' #' . $record->getKey());
    $plural = $crud->display_plural ?: $crud->title;
    $edit   = \crudPackage\Support\Permissions::allows($crud->slug . '.edit')
        ? '$dispatch(\'form-drawer\', { url: ' . \Illuminate\Support\Js::from(route($crud->slug . '.edit', $record->getKey())) . ', title: ' . \Illuminate\Support\Js::from($crud->display_single . ' düzenle') . ' })'
        : null;
@endphp

<x-crudPackage::layouts.app
    :title="$first"
    :heading="$first"
    :meta="$record->updated_at ? 'Son güncelleme ' . $record->updated_at->format('d.m.Y H:i') : null"
    :detail="true"
    :breadcrumb="[['label' => $crud->title, 'url' => route($crud->slug . '.index')], ['label' => $first]]"
>
    @if ($edit)
        <x-slot:actions>
            <button type="button" class="button" x-data @click="{{ $edit }}">Düzenle</button>
        </x-slot:actions>
    @endif

    <div class="module-detail" x-data="{ tab: @js(array_key_first($sections)) }">

        @if (count($sections) > 1)
            <div class="lang-bar">
                @foreach ($sections as $code => $section)
                    <button
                        type="button"
                        class="lang"
                        :class="tab === @js($code) && 'is-active'"
                        :aria-pressed="tab === @js($code)"
                        @click="tab = @js($code)"
                    >{{ $section['title'] }}</button>
                @endforeach
            </div>
        @endif

        @foreach ($sections as $code => $section)
            <dl class="facts" x-show="tab === @js($code)" @if (! $loop->first) x-cloak @endif>
                @foreach (array_filter($section['rows'], fn ($row) => ! ($row['handle'] ?? false)) as $row)
                    <div @class(['fact', 'is-wide' => $row['wide'] ?? false])>
                        <dt class="fact-label">{{ $row['label'] }}</dt>

                        @if ($row['inline'])
                            <dd class="fact-value">
                                <span
                                    x-data="inlineField(@js($row['inline']['url']), @js($row['inline']['name']))"
                                    @change="save($event.target)"
                                    class="fact-inline"
                                >
                                    {!! $row['inline']['html'] !!}
                                </span>
                            </dd>
                        @elseif (count($row['images']) > 0)
                            <dd data-media-group class="fact-media">
                                @foreach ($row['images'] as $image)
                                    <button
                                        type="button"
                                        class="thumb"
                                        aria-label="Görseli büyüt"
                                        data-media-file="{{ json_encode(filePreview($image, $image), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"
                                        x-data
                                        @click="$dispatch('media-preview', $el)"
                                    >
                                        <img src="{{ $image }}" alt="{{ $row['label'] }}">
                                    </button>
                                @endforeach
                            </dd>
                        @elseif ($row['table'] ?? null)
                            <dd class="fact-table">
                                <table class="fact-sheet">
                                    <thead>
                                        <tr>
                                            @foreach ($row['table']['head'] as $head)
                                                <th scope="col">{{ $head }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>

                                    <tbody>
                                        @foreach ($row['table']['rows'] as $cells)
                                            <tr>
                                                @foreach ($cells as $cell)
                                                    @if (is_array($cell))
                                                        <td data-media-group>
                                                            <button
                                                                type="button"
                                                                @class(['thumb' => $cell['kind'] === 'image', 'detail-link' => $cell['kind'] !== 'image'])
                                                                aria-label="{{ $cell['name'] }}"
                                                                title="{{ $cell['name'] }}"
                                                                data-media-file="{{ json_encode($cell, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"
                                                                x-data
                                                                @click="$dispatch('media-preview', $el)"
                                                            >
                                                                @if ($cell['kind'] === 'image')
                                                                    <img src="{{ $cell['url'] }}" alt="{{ $cell['name'] }}">
                                                                @else
                                                                    {{ mb_strtoupper($cell['extension']) }}
                                                                @endif
                                                            </button>
                                                        </td>
                                                    @else
                                                        <td>{{ filled($cell) ? $cell : '—' }}</td>
                                                    @endif
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </dd>
                        @elseif (($row['state'] ?? null) !== null)
                            <dd><span @class(['state', 'is-on' => $row['state']])>{{ $row['value'] }}</span></dd>
                        @elseif (filled(strip_tags((string) $row['html'], '<img>')))
                            <dd class="fact-value is-text">{!! $row['html'] !!}</dd>
                        @elseif (($row['format'] ?? null) && filled($row['value']))
                            <dd class="fact-value">{{ \Illuminate\Support\Carbon::parse($row['value'])->format($row['format']) }}</dd>
                        @else
                            <dd @class(['fact-value', 'is-text' => $row['wide'] ?? false])>{{ filled($row['value']) ? $row['value'] : '—' }}</dd>
                        @endif
                    </div>
                @endforeach
            </dl>
        @endforeach

        <div class="detail-foot">
            <a href="{{ route($crud->slug . '.index') }}" class="detail-link">← {{ $plural }} listesine dön</a>

            @if ($edit)
                <button type="button" class="detail-link is-strong" x-data @click="{{ $edit }}">Düzenle →</button>
            @endif
        </div>

    </div>
</x-crudPackage::layouts.app>
