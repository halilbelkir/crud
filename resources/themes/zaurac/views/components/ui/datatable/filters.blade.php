@props([
    'filters'  => [],
    'perPage'  => false,
    'compact'  => false,
    'active'   => [],
])

@php
    $state = static function (array $filter)
    {
        $isMultiple = (bool) ($filter['multiple'] ?? false);
        $raw        = request($filter['name']) ?? ($filter['current'] ?? '');
        $options    = ($filter['sort'] ?? true) ? \crudPackage\Support\Sort::options($filter['options'] ?? []) : ($filter['options'] ?? []);
        $items      = [];

        foreach ($options as $value => $label)
        {
            $items[] = ['value' => (string) $value, 'label' => (string) $label];
        }

        return
            [
                'multiple' => $isMultiple,
                'active'   => $isMultiple ? array_values(array_filter(explode(',', (string) $raw), 'strlen')) : (string) $raw,
                'items'    => $items,
            ];
    };

    $tabs = collect($filters)->filter(fn ($filter) => ($filter['display'] ?? null) === 'tabs');
    $band = collect($filters)->reject(fn ($filter) => ($filter['display'] ?? null) === 'tabs');
@endphp

@foreach ($tabs as $filter)
    @php
        $filterName  = $filter['name'];
        $activeValue = $state($filter)['active'];
        $counts      = $filter['counts'] ?? null;
        $list        = ($filter['all'] ?? null) === false ? $state($filter)['items'] : array_merge([['value' => '', 'label' => $filter['all'] ?? 'Hepsi']], $state($filter)['items']);
    @endphp

    <nav
        data-filter-tabs="{{ $filterName }}"
        data-refresh="filter-tabs-{{ $filterName }}"
        aria-label="{{ $filter['label'] }}"
        @class([
            'flex items-center gap-x-6 gap-y-1 flex-wrap min-w-0',
            'basis-full' => $compact,
        ])
    >
        @foreach ($list as $tab)
            @php
                $current = $activeValue === $tab['value'];
                $count   = $counts === null ? null : ($tab['value'] === '' ? array_sum($counts) : ($counts[$tab['value']] ?? 0));
            @endphp

            <button
                type="button"
                x-data
                @click="window.applyParams({ '{{ $filterName }}': @js($tab['value']) })"
                aria-pressed="{{ $current ? 'true' : 'false' }}"
                data-filter-tab
                class="flex items-center whitespace-nowrap"
            >
                {{ $tab['label'] }}

                @if ($count !== null)
                    <b>{{ $count }}</b>
                @endif
            </button>
        @endforeach
    </nav>
@endforeach

@if ($band->isNotEmpty())
    <div data-filter-band class="filters" style="--filter-columns: {{ $band->map(fn ($filter) => 'minmax(0, ' . ($filter['width'] ?? '1fr') . ')')->push('auto')->implode(' ') }}">
        @foreach ($band as $filter)
            @php
                $filterName  = $filter['name'];
                $isContext   = (bool) ($filter['context'] ?? false);
                $isMultiple  = $state($filter)['multiple'];
                $activeValue = $state($filter)['active'];
                $items       = $state($filter)['items'];
                $withText    = $filter['searchable'] ?? count($items) > 10;
            @endphp

            @if (($filter['type'] ?? null) === 'date')
                <label
                    x-data="{ value: @js($activeValue) }"
                    data-select="filter-{{ $filterName }}"
                    class="filter-field"
                >
                    <span class="field-label is-compact">{{ $filter['label'] }}</span>

                    <input
                        type="date"
                        x-model="value"
                        @change="window.applyParams({ '{{ $filterName }}': $el.value })"
                        class="field-input is-compact"
                    >
                </label>

                @continue
            @endif

            <div
                x-data="searchSelect({
                    items: @js($items),
                    value: @js($activeValue),
                    placeholder: @js($isContext ? $filter['label'] : 'Hepsi'),
                    searchable: @js($withText),
                    multiple: @js($isMultiple),
                })"
                data-select="filter-{{ $filterName }}"
                @change="window.applyParams({ '{{ $filterName }}': $event.target.value })"
                @click.away="hide()"
                @keydown.escape.stop="hide()"
                class="filter-field"
            >
                <input type="hidden" x-ref="input" :value="multiple ? value.join(',') : value">

                <span class="field-label is-compact" @click="toggle()">{{ $filter['label'] }}</span>

                <button
                    type="button"
                    @click="toggle()"
                    class="field-box is-sm cursor-pointer"
                    :class="open && 'is-open'"
                    aria-haspopup="listbox"
                    :aria-expanded="open"
                >
                    <span class="flex-1 min-w-0 truncate text-left" x-text="label || placeholder"></span>

                    <x-crudPackage::ui.icon name="chevron-down" :size="16" class="shrink-0 text-muted transition-transform" ::class="open && 'rotate-180 text-primary'" />
                </button>

                <div
                    x-show="open"
                    x-cloak
                    x-ref="panel"
                    :style="anchored"
                    class="z-50 select-menu"
                >
                    <x-crudPackage::ui.select-panel :with-text="$withText" :empty-label="$isContext ? null : 'Hepsi'" />
                </div>
            </div>
        @endforeach

        <span data-refresh="filter-reset" class="contents">
            <button
                type="button"
                x-data
                @click="window.clearFilters(@js($active))"
                class="text-button"
                @disabled(collect($active)->isEmpty())
            >Filtreleri sıfırla</button>
        </span>
    </div>
@endif
