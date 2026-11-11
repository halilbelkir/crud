@php
    use crudPackage\Support\ActivityLog;

    $updated = ActivityLog::updated($log->description);
    $deleted = ActivityLog::deleted($log->description);
    $rows    = ActivityLog::rows($log);
    $changed = array_filter($rows, fn (array $row) => $row['changed']);
    $heading = ActivityLog::table($log->log_name) . ' #' . ($log->subject_id ?? '—') . '.';
    $record  = ActivityLog::subject($log, false);
    $link    = ActivityLog::link($log);

    $lead = match (true)
    {
        $updated => count($changed) . ' alan değişti.',
        $deleted => 'Kaydın silinmeden önceki hali.',
        default  => 'Kayıt bu değerlerle eklendi.',
    };

    $heads = $updated ? ['Alan', 'Önce', 'Sonra'] : ['Alan', $deleted ? 'Silinen değer' : 'Değer'];
@endphp

<x-crudPackage::layouts.app
    :title="$heading"
    :heading="$heading"
    :description="$record"
    :detail="true"
    :breadcrumb="[['label' => 'Geçmiş', 'url' => route('logs.index')], ['label' => $heading]]"
>
    @if ($link || $deleted)
        <x-slot:actions>
            @if ($link)
                <a href="{{ $link }}" class="button">Kayda git</a>
            @else
                <p class="hero-note">Kayıt silindiği için açılamaz.</p>
            @endif
        </x-slot:actions>
    @endif

    <x-slot:facts>
        <div>
            <dt>İşlem</dt>
            <dd><x-crudPackage::ui.status :tone="ActivityLog::mark($log->description)">{{ ActivityLog::label($log->description) }}</x-crudPackage::ui.status></dd>
        </div>

        <div>
            <dt>İşlemi yapan</dt>
            <dd>{{ $log->causer?->name ?? 'Sistem' }}</dd>
        </div>

        <div>
            <dt>Zaman</dt>
            <dd>{{ $log->created_at?->format('d.m.Y') }} <span>{{ $log->created_at?->format('H:i:s') }}</span></dd>
        </div>
    </x-slot:facts>

    <div class="log-detail" x-data="{ scope: @js($updated ? 'changed' : 'all') }">

        <div class="log-bar">
            @if ($updated)
                <nav aria-label="Gösterilen alanlar" class="log-tabs">
                    @foreach (['changed' => ['Değişen alanlar', count($changed)], 'all' => ['Tüm alanlar', count($rows)]] as $value => [$label, $count])
                        <button
                            type="button"
                            class="lang"
                            :class="scope === @js($value) && 'is-active'"
                            :aria-pressed="scope === @js($value)"
                            @click="scope = @js($value)"
                        >{{ $label }}<b>{{ $count }}</b></button>
                    @endforeach
                </nav>
            @else
                <span class="lang is-active is-static">Alanlar<b>{{ count($rows) }}</b></span>
            @endif

            <p class="log-note">Kimlik, oluşturma ve güncelleme zamanı gösterilmez.</p>
        </div>

        <p class="section-title is-small log-lead">{{ $lead }}</p>

        <div @class(['diff', 'is-single' => ! $updated]) role="table" aria-label="Alanlar">
            <div class="diff-row is-head" role="row">
                @foreach ($heads as $head)
                    <div class="diff-head" role="columnheader">{{ $head }}</div>
                @endforeach
            </div>

            @forelse ($rows as $key => $row)
                <div
                    @class(['diff-row', 'is-changed' => $updated && $row['changed']])
                    role="row"
                    @if ($updated && ! $row['changed']) x-show="scope === 'all'" x-cloak @endif
                >
                    <div class="diff-label" role="rowheader">
                        <b>{{ $row['label'] }}</b>
                        <code>{{ $key }}</code>
                    </div>

                    @php
                        $cells = match (true)
                        {
                            ! $updated     => [['value' => $row['new'] ?? $row['old'], 'class' => 'diff-cell']],
                            $row['changed'] => [
                                ['value' => $row['old'], 'class' => 'diff-cell is-old', 'other' => $row['new'], 'mark' => 'is-removed'],
                                ['value' => $row['new'], 'class' => 'diff-cell is-new', 'other' => $row['old'], 'mark' => 'is-added'],
                            ],
                            default        => [['value' => $row['new'] ?? $row['old'], 'class' => 'diff-cell is-span']],
                        };
                    @endphp

                    @foreach ($cells as $cell)
                        @php
                            $value = $cell['value'] ?? ['type' => 'empty'];
                            $other = ($cell['other']['type'] ?? null) === 'list' ? $cell['other']['items'] : null;
                        @endphp

                        <div class="{{ $cell['class'] }}" role="cell">
                            @switch ($value['type'])
                                @case ('empty')
                                    <span class="empty-value">Boş</span>
                                    @break

                                @case ('state')
                                    <span @class(['state', 'is-on' => $value['on']])>{{ $value['text'] }}</span>
                                    @break

                                @case ('images')
                                    <div data-media-group class="diff-media">
                                        @foreach ($value['items'] as $image)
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
                                    </div>
                                    @break

                                @case ('list')
                                    <ul class="value-list">
                                        @foreach ($value['items'] as $item)
                                            <li @class([$cell['mark'] ?? '' => $other !== null && ! in_array($item, $other, true)])>{{ $item }}</li>
                                        @endforeach
                                    </ul>
                                    @break

                                @default
                                    <p>{{ $value['text'] }}</p>
                            @endswitch
                        </div>
                    @endforeach
                </div>
            @empty
                <p class="log-empty">Bu işlemde kayıt içeriği tutulmamış.</p>
            @endforelse
        </div>

        <div class="detail-foot">
            <a href="{{ route('logs.index') }}" class="detail-link">← Geçmişe dön</a>

            @if ($link)
                <a href="{{ $link }}" class="detail-link is-strong">Kayda git →</a>
            @endif
        </div>

    </div>
</x-crudPackage::layouts.app>
