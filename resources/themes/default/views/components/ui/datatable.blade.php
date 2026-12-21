@props([
    'columns'   => [],
    'rows'      => [],
    'search'    => null,
    'filters'   => [],
    'exportUrl' => true,
    'create'    => null,
    'rowUrl'      => null,
    'heading'     => null,
    'subheading'  => null,
    'recordLabel' => 'kaydı',
    'itemLabel'   => 'kayıt',
    'unit'        => 'kayıttan',
    'total'       => null,
    'dim'         => null,
    'details'     => null,
    'emptyTitle'   => 'Sonuç bulunamadı',
    'emptyMessage' => 'Aramanıza veya filtrelerinize uyan kayıt yok. Filtreleri temizleyip tekrar deneyin.',
])

@php
    $firstRow = null;

    foreach ($rows as $candidate)
    {
        $firstRow = $candidate;

        break;
    }

    $sortField     = \crudPackage\Support\Table::sortColumn($columns);
    $sortDirection = \crudPackage\Support\Table::sortDirection();

    $sortAlias = $sortField === null && $firstRow instanceof \Illuminate\Database\Eloquent\Model && \crudPackage\Support\Sortable::supports($firstRow)
        ? \crudPackage\Support\Sortable::alias($firstRow)
        : null;

    $sortUrl = $sortAlias ? route('reorder', array_filter(['locale' => request()->route('locale')])) : null;

    if ($sortField === null && $defaultSort = collect($columns)->first(fn ($column) => isset($column['sorted'])))
    {
        $sortField     = $defaultSort['sortable'];
        $sortDirection = $defaultSort['sorted'];
    }

    $handleColumn = $sortAlias ? collect($columns)->first(fn ($column) => $column['handle'] ?? false) : null;
    $columns      = $handleColumn ? array_values(array_filter($columns, fn ($column) => ! ($column['handle'] ?? false))) : $columns;
    $tableColumns = $columns;

    if ($sortAlias)
    {
        array_splice($tableColumns, ($columns[0]['type'] ?? null) === 'check' ? 1 : 0, 0, [['type' => 'drag']]);
    }

    $gridCols = collect($tableColumns)
        ->map(function ($column) use ($handleColumn)
        {
            if (($column['type'] ?? null) === 'actions')
            {
                return 'var(--actions-column, ' . ($column['width'] ?? '60px') . ')';
            }

            if (isset($column['width']))
            {
                return $column['width'];
            }

            return match ($column['type'] ?? 'text')
            {
                'check'   => 'var(--check-column, 44px)',
                'drag'    => $handleColumn ? '88px' : '44px',
                'expand'  => '44px',
                'actions' => '60px',
                default   => '1fr',
            };
        })
        ->implode(' ');

    $resolve = static function ($column, $key, $row, $default = null)
    {
        $value = $column[$key] ?? $default;

        return $value instanceof \Closure ? $value($row) : $value;
    };

    $isPaginator    = $rows instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;
    $hasRows        = $isPaginator ? $rows->count() > 0 : count($rows) > 0;
    $hasFilters     = count($filters) > 0 || $search;
    $rendersDesktop = \crudPackage\Support\Viewport::renders(\crudPackage\Support\Viewport::DESKTOP);
    $rendersMobile  = \crudPackage\Support\Viewport::renders(\crudPackage\Support\Viewport::MOBILE);

    $clearable = collect($filters)
        ->reject(fn ($filter) => $filter['context'] ?? false)
        ->pluck('name')
        ->when($search, fn ($names) => $names->push($search['name']));

    $activeFilters = $clearable->filter(fn ($name) => filled(request($name)))->values();
    $clearUrl      = request()->fullUrlWithoutQuery($activeFilters->merge(['page'])->all());

    $creates        = $create ? (array_is_list($create) ? $create : [$create]) : [];
    $hasToolbar     = $hasFilters || $exportUrl || $creates;
    $hasFooter      = $isPaginator;
    $leadColumn     = collect($columns)->firstWhere('type', 'lead');
    $rowTitle       = fn ($row) => $leadColumn ? ($resolve($leadColumn, 'title', $row) ?? $resolve($leadColumn, 'name', $row)) : null;
    $statusColumn   = collect($columns)->firstWhere('type', 'status');
    $progressColumn = collect($columns)->firstWhere('type', 'progress');
    $actionsColumn  = collect($columns)->firstWhere('type', 'actions');
    $checkColumn    = collect($columns)->firstWhere('type', 'check');
    $fieldColumns   = collect($columns)->where('type', 'field');
    $subheading     = $subheading ?? ($isPaginator ? $rows->total() . ' kayıt' : null);
    $declaredMobile = collect($columns)->filter(fn ($column) => $column['mobile'] ?? false);

    $metaColumns = $declaredMobile->isNotEmpty()
        ? $declaredMobile
        : collect($columns)->filter(fn ($column) => in_array($column['type'] ?? 'text', ['text', 'badge'], true))->take(3);

    $bulkFor = static function ($row) use ($actionsColumn, $resolve)
    {
        $menu   = $actionsColumn ? (array) $resolve($actionsColumn, 'menu', $row, []) : [];
        $delete = collect($menu)->first(fn ($item) => is_array($item) && ($item['method'] ?? null) === 'DELETE' && ($item['danger'] ?? false));
        $toggle = $actionsColumn ? $resolve($actionsColumn, 'status', $row, true) : false;

        return
            [
                'delete' => $delete['href'] ?? null,
                'status' => $toggle && $row instanceof \Illuminate\Database\Eloquent\Model && \crudPackage\Support\Status::allows($row)
                    ? \crudPackage\Support\Status::alias($row)
                    : null,
            ];
    };
@endphp

<div class="flex flex-col gap-2.5 min-h-0 lg:contents">

@if ($heading)
    <div data-refresh="heading" class="lg:hidden flex items-end gap-3 shrink-0">
        <div class="min-w-0">
            <div class="font-heading text-[22px] leading-[1.1] truncate">{{ $heading }}</div>

            @if ($subheading)
                <div class="text-[12.5px] text-muted mt-0.5 truncate">{{ $subheading }}</div>
            @endif
        </div>

        @if ($creates)
            <span class="ml-auto shrink-0 flex items-center gap-2">
                @foreach ($creates as $action)
                    <x-crudPackage::ui.datatable.create :create="$action" compact />
                @endforeach
            </span>
        @endif
    </div>
@endif

<div
    data-datatable
    @if ($checkColumn)
        x-data="bulkSelect({{ \Illuminate\Support\Js::from($itemLabel) }}, {{ \Illuminate\Support\Js::from(route('status.update')) }})"
        @content-refreshed.window="prune()"
    @endif
    {{ $attributes->class('bg-card border border-line rounded-card flex flex-col') }}
>

    @if ($hasToolbar)
        <div data-mobile-toolbar class="lg:hidden px-3.5 py-3 border-b border-line-soft flex items-center gap-2">
            @if ($search)
                <x-crudPackage::ui.datatable.search :search="$search" compact />
            @endif

            <x-crudPackage::ui.datatable.sort :columns="$columns" />

            @if ($exportUrl)
                <span data-table-export class="contents">
                    <x-crudPackage::ui.datatable.export compact />
                </span>
            @endif
        </div>

        @if ($hasFilters || $isPaginator)
            <div data-refresh="filters" data-mobile-toolbar class="lg:hidden px-3.5 py-2.5 border-b border-line-soft flex items-center gap-2 flex-wrap">
                <x-crudPackage::ui.datatable.filters :filters="$filters" :per-page="$isPaginator" :active="$activeFilters" compact />

                @if ($activeFilters->isNotEmpty())
                    <a href="{{ $clearUrl }}" x-data @click.prevent="window.clearFilters(@js($activeFilters))" class="font-label text-[11px] font-semibold text-muted whitespace-nowrap flex-none">Temizle</a>
                @endif
            </div>
        @endif

        <div data-table-toolbar class="hidden lg:flex px-5 py-4 border-b border-line-soft items-center gap-3 flex-wrap">
            @if ($search)
                <x-crudPackage::ui.datatable.search :search="$search" />
            @endif

            <x-crudPackage::ui.datatable.filters :filters="$filters" :per-page="$isPaginator" :active="$activeFilters" />

            <span data-refresh="clear" class="contents">
                @if ($activeFilters->isNotEmpty())
                    <a href="{{ $clearUrl }}" x-data @click.prevent="window.clearFilters(@js($activeFilters))" class="font-label text-xs font-semibold text-muted hover:text-ink flex-none">Filtreleri temizle</a>
                @endif
            </span>

            <x-crudPackage::ui.datatable.actions :export="$exportUrl" :creates="$creates" />
        </div>
    @endif

    @if ($exportUrl || $creates)
        @push('page-actions')
            <x-crudPackage::ui.datatable.actions :export="$exportUrl" :creates="$creates" data-refresh="page-actions" />
        @endpush
    @endif

    <div data-refresh="rows" class="contents">

    @if ($hasRows)
        @if ($rendersDesktop)
        <div class="hidden lg:block">
            <div
                data-table-head
                @class([
                    'grid items-center gap-x-6 px-5 h-[46px] bg-subtle border-b border-line-soft label-caps text-[11px]',
                    'rounded-t-card' => ! $hasToolbar,
                ])
                style="grid-template-columns: {{ $gridCols }}"
            >
                @foreach ($tableColumns as $column)
                    @if (($column['type'] ?? null) === 'drag')
                        <span data-drag-head>{{ $handleColumn['label'] ?? '' }}</span>

                        @continue
                    @endif

                    @if (($column['type'] ?? null) === 'check')
                        <x-crudPackage::ui.datatable.select-all />

                        @continue
                    @endif

                    @php
                        $field  = is_string($column['sortable'] ?? null) ? $column['sortable'] : null;
                        $sorted = $field !== null && $field === $sortField;
                    @endphp

                    <span @class([
                        'flex items-center gap-1.5',
                        'justify-end text-right' => ($column['align'] ?? null) === 'right',
                    ])>
                        @if ($field)
                            <button
                                type="button"
                                x-data
                                data-sort="{{ $sorted ? $sortDirection : '' }}"
                                @click="window.applyParams({ sirala: @js($field), yon: @js($sorted && $sortDirection === 'asc' ? 'desc' : 'asc') })"
                                @class([
                                    'flex items-center gap-1.5 transition-colors',
                                    'text-primary' => $sorted,
                                    'hover:text-ink' => ! $sorted,
                                ])
                            >
                                {{ $column['label'] ?? '' }}

                                <x-crudPackage::ui.icon
                                    :name="$sorted ? ($sortDirection === 'asc' ? 'chevron-up' : 'chevron-down') : 'sort'"
                                    :size="$sorted ? 13 : 12"
                                    :stroke="2.4"
                                    :class="$sorted ? '' : 'text-disabled'"
                                />
                            </button>
                        @else
                            {{ $column['label'] ?? '' }}
                        @endif
                    </span>
                @endforeach
            </div>

            <div @if ($sortAlias) x-data x-init="window.initSorting($el, @js($sortUrl), @js($sortAlias))" @endif>
                @foreach ($rows as $row)
                    <div @if ($details) x-data="{ open: false }" @endif data-table-item class="border-b border-line-softer last:border-b-0">
                        <div
                            data-table-row
                            @if ($sortAlias)
                                data-row="{{ $row->getKey() }}"
                            @endif
                            @if ($checkColumn)
                                :data-selected="selected.includes({{ \Illuminate\Support\Js::from((string) $resolve($checkColumn, 'value', $row)) }})"
                            @endif
                            @class([
                                'grid items-center gap-x-6 px-5 min-h-16 text-sm hover:bg-subtle',
                                'opacity-[0.62]' => $dim instanceof \Closure && $dim($row),
                            ])
                            style="grid-template-columns: {{ $gridCols }}"
                        >
                            @foreach ($tableColumns as $column)
                                @if (($column['type'] ?? null) === 'drag')
                                    <span data-drag class="flex items-center gap-1.5 text-disabled cursor-grab active:cursor-grabbing touch-none">
                                        <x-crudPackage::ui.icon name="grip" :size="18" />

                                        @if ($handleColumn)
                                            <span data-drag-number class="font-label text-[13px] font-semibold text-body">{{ $resolve($handleColumn, 'value', $row) }}</span>
                                        @endif
                                    </span>

                                    @continue
                                @endif

                                <x-crudPackage::ui.datatable.cell
                                    :column="$column"
                                    :row="$row"
                                    :row-title="$rowTitle($row)"
                                    :record-label="$recordLabel"
                                    :bulk="($column['type'] ?? null) === 'check' ? $bulkFor($row) : null"
                                />
                            @endforeach
                        </div>

                        @if ($details)
                            <div
                                x-show="open"
                                x-cloak
                                x-transition:enter="transition duration-150"
                                x-transition:enter-start="opacity-0"
                                x-transition:enter-end="opacity-100"
                                x-transition:leave="transition duration-100"
                                x-transition:leave-start="opacity-100"
                                x-transition:leave-end="opacity-0"
                                class="border-t border-line-softer bg-subtle"
                            >
                                {{ $details($row) }}
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
        @else
        <div class="hidden lg:block" data-viewport-missing="desktop"></div>
        @endif

        @if ($rendersMobile)
        <div class="lg:hidden" @if ($sortAlias) x-data x-init="window.initSorting($el, @js($sortUrl), @js($sortAlias))" @endif>
            @if ($checkColumn)
                <div data-mobile-select-all class="px-3.5 py-2.5 border-b border-line-softer">
                    <x-crudPackage::ui.datatable.select-all label />
                </div>
            @endif

            @foreach ($rows as $row)
                <div
                    data-mobile-card
                    @if ($sortAlias)
                        data-row="{{ $row->getKey() }}"
                    @endif
                    @if ($checkColumn)
                        :data-selected="selected.includes({{ \Illuminate\Support\Js::from((string) $resolve($checkColumn, 'value', $row)) }})"
                    @endif
                    @class([
                        'px-3.5 py-3 border-b border-line-softer flex flex-col gap-[9px] last:border-b-0',
                        'opacity-[0.62]' => $dim instanceof \Closure && $dim($row),
                    ])
                >
                    <div data-mobile-head class="flex items-center gap-[11px]">
                        @if ($checkColumn)
                            <x-crudPackage::ui.datatable.cell :column="$checkColumn" :row="$row" :row-title="$rowTitle($row)" :bulk="$bulkFor($row)" />
                        @endif

                        @if ($sortAlias)
                            <span data-drag class="flex items-center gap-1.5 shrink-0 text-disabled cursor-grab active:cursor-grabbing touch-none">
                                <x-crudPackage::ui.icon name="grip" :size="18" />

                                @if ($handleColumn)
                                    <span data-drag-number class="font-label text-[13px] font-semibold text-body">{{ $resolve($handleColumn, 'value', $row) }}</span>
                                @endif
                            </span>
                        @endif

                        @if ($leadColumn)
                            <x-crudPackage::ui.avatar
                                :name="$resolve($leadColumn, 'name', $row, '')"
                                :image="$resolve($leadColumn, 'image', $row)"
                                :contain="$leadColumn['logo'] ?? false"
                                :chip="$leadColumn['logo'] ?? false"
                                :lead="$leadColumn['initials'] ?? false"
                                :size="36"
                                :data-plain="($leadColumn['plain'] ?? false) ?: null"
                                data-mobile-avatar
                            />

                            <span data-mobile-title @class(['min-w-0 flex-1', $leadColumn['class'] ?? '' => filled($leadColumn['class'] ?? null)])>
                                <span class="block text-sm font-medium truncate">
                                    {{ $resolve($leadColumn, 'name', $row) }}

                                    @if ($tag = $resolve($leadColumn, 'tag', $row))
                                        <span class="font-label text-[10px] font-semibold text-accent tracking-[0.08em]">{{ $tag }}</span>
                                    @endif
                                </span>
                                <span class="block text-xs text-muted truncate">{{ $resolve($leadColumn, 'sub', $row) }}</span>
                            </span>
                        @endif

                        @if ($statusColumn)
                            <x-crudPackage::ui.status :tone="$resolve($statusColumn, 'tone', $row, 'success')" class="shrink-0 text-[12.5px]">
                                {{ $resolve($statusColumn, 'value', $row) }}
                            </x-crudPackage::ui.status>
                        @endif

                        @if ($actionsColumn)
                            <x-crudPackage::ui.datatable.cell
                                :column="$actionsColumn"
                                :row="$row"
                                :row-title="$rowTitle($row)"
                                :record-label="$recordLabel"
                                compact
                            />
                        @endif
                    </div>

                    @if ($metaColumns->isNotEmpty() || $progressColumn)
                        <div data-mobile-meta class="flex items-center gap-3 border-t border-line-softer pt-2 text-[12.5px] text-muted">
                            @foreach ($metaColumns as $column)
                                @switch ($column['type'] ?? 'text')
                                    @case ('badge')
                                        @php $badgeHref = $resolve($column, 'href', $row); @endphp

                                        <x-crudPackage::ui.badge :tone="$resolve($column, 'tone', $row, 'accent')" :href="$badgeHref" :class="$badgeHref ? '' : '!h-[22px] !text-[10.5px]'">
                                            {{ $resolve($column, 'value', $row) }}
                                        </x-crudPackage::ui.badge>

                                        @break

                                    @case ('text')
                                        @if (array_intersect_key($column, array_flip(['href', 'sub', 'class'])))
                                            <x-crudPackage::ui.datatable.cell :column="$column" :row="$row" />
                                        @else
                                            <span class="truncate">{{ $resolve($column, 'value', $row) }}</span>
                                        @endif

                                        @break

                                    @default
                                        <x-crudPackage::ui.datatable.cell
                                            :column="$column"
                                            :row="$row"
                                            :row-title="$rowTitle($row)"
                                            :record-label="$recordLabel"
                                        />
                                @endswitch
                            @endforeach

                            @if ($progressColumn)
                                <x-crudPackage::ui.progress :percent="$resolve($progressColumn, 'percent', $row, 0)" :value="$resolve($progressColumn, 'value', $row)" compact />
                            @endif
                        </div>
                    @endif

                    @if ($fieldColumns->isNotEmpty())
                        <div data-mobile-fields class="flex flex-col gap-2.5 border-t border-line-softer pt-2.5">
                            @foreach ($fieldColumns as $column)
                                <div class="flex flex-col gap-1.5">
                                    <span class="label-caps">{{ $column['label'] ?? '' }}</span>

                                    <x-crudPackage::ui.datatable.cell :column="$column" :row="$row" />
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
        @else
        <div class="lg:hidden" data-viewport-missing="mobile"></div>
        @endif

        @if ($isPaginator)
            <x-crudPackage::ui.pagination :rows="$rows" :unit="$unit" :item="$itemLabel" :all="$total" class="lg:border-t lg:border-line-soft" />
        @endif
    @else
        <x-crudPackage::ui.empty-state :title="$emptyTitle" :message="$emptyMessage" :filtered="$activeFilters->isNotEmpty()">
            @if ($activeFilters->isNotEmpty())
                <x-slot:action>
                    <x-crudPackage::ui.button :href="$clearUrl" x-data @click.prevent="window.clearFilters({{ \Illuminate\Support\Js::from($activeFilters) }})" variant="outline" size="sm">Filtreleri temizle</x-crudPackage::ui.button>
                </x-slot:action>
            @endif
        </x-crudPackage::ui.empty-state>

        @if ($isPaginator && $activeFilters->isNotEmpty())
            <x-crudPackage::ui.pagination :rows="$rows" :unit="$unit" :item="$itemLabel" :all="$total" />
        @endif
    @endif

    </div>

    @if ($checkColumn)
        <x-crudPackage::ui.datatable.bulk :label="$itemLabel" />
    @endif

</div>

</div>
