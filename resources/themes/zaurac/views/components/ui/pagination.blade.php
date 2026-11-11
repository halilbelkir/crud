@props([
    'rows',
    'unit' => 'kayıttan',
    'item' => 'kayıt',
    'all'  => null,
])

@php
    $current = $rows->currentPage();
    $last    = $rows->lastPage();
    $pages   = $last <= 7 ? range(1, $last) : array_merge(
        [1],
        max(2, $current - 1) > 2 ? [0] : [],
        range(max(2, $current - 1), min($last - 1, $current + 1)),
        min($last - 1, $current + 1) < $last - 1 ? [0] : [],
        [$last],
    );
    $first   = $rows->firstItem();
    $end     = $rows->lastItem();
    $size    = \crudPackage\Support\Table::perPage();
    $total   = $rows->total();
    $count   = fn ($value) => number_format($value, 0, ',', '.');
    $range   = match (true)
    {
        $total === 0 => $count((int) $all) . ' ' . $unit . ' eşleşen yok',
        default      => ($first === $end ? $first : $first . '–' . $end) . ' / ' . $count($total) . ' ' . $item .($all !== null && $total < $all ? ' (' . $count($all) . ' ' . $unit . ' süzüldü)' : ''),
    };
@endphp

@if ($rows->hasPages() || $total > 0 || $all)
    <div data-pagination {{ $attributes->class('pager') }}>
        <div class="pager-info">
            <label class="pager-size">
                <span class="footnote">Sayfa başına</span>

                <select class="select is-compact" x-data @change="window.applyParams({ sayfada: $event.target.value })">
                    @foreach (\crudPackage\Support\Table::PER_PAGE_OPTIONS as $option)
                        <option value="{{ $option }}" @selected($size === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </label>

            <span data-page-info>{{ $range }}</span>
        </div>

        @if ($rows->hasPages())
            <nav class="pager-pages" aria-label="Sayfalar">
                @if ($rows->previousPageUrl())
                    <a href="{{ $rows->previousPageUrl() }}" class="arrow" aria-label="Önceki sayfa">←</a>
                @else
                    <span class="arrow is-disabled" aria-hidden="true">←</span>
                @endif

                @foreach ($pages as $page)
                    @if ($page === 0)
                        <span class="page-gap" aria-hidden="true">…</span>
                    @elseif ($page === $current)
                        <span class="page is-active" aria-current="page">{{ str_pad($page, 2, '0', STR_PAD_LEFT) }}</span>
                    @else
                        <a href="{{ $rows->url($page) }}" class="page" aria-label="Sayfa {{ $page }}">{{ str_pad($page, 2, '0', STR_PAD_LEFT) }}</a>
                    @endif
                @endforeach

                @if ($rows->nextPageUrl())
                    <a href="{{ $rows->nextPageUrl() }}" class="arrow" aria-label="Sonraki sayfa">→</a>
                @else
                    <span class="arrow is-disabled" aria-hidden="true">→</span>
                @endif
            </nav>
        @endif
    </div>
@endif
