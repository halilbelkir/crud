@php
    $static  = $static ?? false;
    $movable = ! $static && $order;
@endphp

<div
    @class(['tree-row', 'is-child' => $level === 2, 'is-static' => $static])
    @unless ($static) data-node-row data-row-label="{{ $item->title }}" @endunless
    role="{{ $static ? 'listitem' : 'treeitem' }}"
    @unless ($static) aria-level="{{ $level }}" @endunless
>
    <div class="tree-cell is-handle">
        <span @class(['handle', 'is-static' => ! $movable]) @if ($movable) data-drag title="Sürükleyerek sırala" @endif>
            <i aria-hidden="true"></i>{{ $number }}
        </span>
    </div>

    <div class="tree-name">
        <b>{{ $item->title }}</b>

        @if ($route($item) !== '')
            <code>{{ $route($item) }}</code>
        @endif
    </div>

    <div class="tree-kind">
        @if ($count > 0)
            <span>Grup · {{ $count }} bağlantı</span>
        @endif

        @if (! $static && $module($item))
            <span class="theme-label">MODÜL</span>
        @endif

        @if ($item->special == 1)
            <span class="theme-label">ÖZEL MENÜ</span>
        @endif

        @if ($item->target == 1)
            <span class="external">Yeni sekmede<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17L17 7"></path><path d="M8 7h9v9"></path></svg></span>
        @endif
    </div>

    <div class="tree-tools">
        @if ($movable)
            <span class="move">
                <button type="button" data-move="up" aria-label="{{ $item->title }} yukarı taşı" @disabled($noUp)>↑</button>
                <button type="button" data-move="down" aria-label="{{ $item->title }} aşağı taşı" @disabled($noDown)>↓</button>

                <span class="move-slot">
                    @if ($out)
                        <button type="button" class="move-text" data-move="out">Gruptan çıkar</button>
                    @elseif ($into)
                        <button type="button" class="move-text" data-move="in">{{ $into }} grubuna al</button>
                    @endif
                </span>
            </span>
        @endif
    </div>

    <div class="tree-actions">
        @if ($item->main != 1)
            <x-crudPackage::ui.datatable.cell :column="$itemColumn" :row="$item" :row-title="$item->title" record-label="bağlantıyı" />
        @endif
    </div>
</div>
