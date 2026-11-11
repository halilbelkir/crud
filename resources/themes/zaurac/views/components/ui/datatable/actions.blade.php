@props([
    'export'  => true,
    'creates' => [],
])

@php
    $formats =
        [
            'xlsx' => 'Excel',
            'csv'  => 'CSV',
            'pdf'  => 'PDF',
        ];
@endphp

<div data-table-actions {{ $attributes->class('hero-actions') }}>
    @if ($export)
        <div x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false" class="drop" :class="open && 'is-open'">
            <button type="button" class="button is-secondary" aria-haspopup="true" :aria-expanded="open" @click="open = ! open">
                Dışa aktar
                <svg aria-hidden="true" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"></path></svg>
            </button>

            <div class="drop-panel">
                @foreach ($formats as $format => $label)
                    <a href="{{ request()->fullUrlWithQuery(['export' => $format]) }}" class="drop-item" data-download>{{ $label }}</a>
                @endforeach
            </div>
        </div>
    @endif

    @foreach ($creates as $action)
        @php
            $label = $action['label'] ?? 'Yeni kayıt';
            $click = match (true)
            {
                isset($action['modal'])     => '$dispatch(\'modal-open\', ' . \Illuminate\Support\Js::from($action['modal']) . ')',
                $action['drawer'] ?? true   => '$dispatch(\'form-drawer\', { url: ' . \Illuminate\Support\Js::from($action['href']) . ', title: ' . \Illuminate\Support\Js::from($label) . ' })',
                default                     => null,
            };
        @endphp

        @if ($click)
            <button type="button" x-data x-on:click="{{ $click }}" class="button">
                <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"></path></svg>
                {{ $label }}
            </button>
        @else
            <a href="{{ $action['href'] }}" class="button">
                <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"></path></svg>
                {{ $label }}
            </a>
        @endif
    @endforeach
</div>
