@php
    use crudPackage\Models\Crud;
    use crudPackage\Models\MenuItem;
    use crudPackage\Support\Actions;
    use crudPackage\Support\Permissions;
    use Illuminate\Support\Str;

    $locked   = (int) $menu->getKey() === 1;
    $editable = Permissions::allows('menus.edit');
    $creates  = Permissions::allows('menus.items.create');
    $order    = Permissions::allows('menus.items.updateOrder') ? route('menus.items.updateOrder', $menu) : null;
    $modules  = Crud::where('main', 0)->pluck('slug')->all();
    $groups   = $tree->filter(fn (array $node) => $node['children']->isNotEmpty())->count();
    $links    = $items->count();

    $menuActions = array_values(array_filter(
        Actions::menu('menus', $menu, ['except' => $locked ? ['delete'] : []]),
        fn ($item) => is_array($item) && ($item['danger'] ?? false)
    ));

    $menuColumn =
        [
            'type'   => 'actions',
            'status' => ! $locked,
            'menu'   => $menuActions,
        ];

    $itemColumn =
        [
            'type'   => 'actions',
            'status' => false,
            'menu'   => fn (MenuItem $item) => $item->main == 1 ? [] : Actions::menu('menus.items', $item, ['editTitle' => 'Bağlantıyı düzenle']),
        ];

    $module = fn (MenuItem $item) => $item->dynamic_route == 1 && in_array(Str::before((string) $item->route, '.'), $modules, true);
    $route  = fn (MenuItem $item) => $item->route === '#' ? '' : $item->route;

    $intro = ($locked ? 'Panelin menüsü bu sırayla açılır.' : 'Menü bu sırayla görünür.')
        . ($order ? ' Bağlantıyı tutup sürükleyin; bir grubun altına bırakırsanız o grubun içine girer.' : '');
@endphp

<x-crudPackage::layouts.app
    :title="$menu->title"
    :heading="$menu->title . '.'"
    :description="$intro"
    :detail="true"
    :breadcrumb="[['label' => 'Menüler', 'url' => route('menus.index')], ['label' => $menu->title]]"
>
    <x-slot:actions>
        @if ($menuActions || ! $locked)
            <div class="hero-menu">
                <x-crudPackage::ui.datatable.cell :column="$menuColumn" :row="$menu" :row-title="$menu->title" record-label="menüyü" />
            </div>
        @endif

        @if ($editable)
            <a href="{{ route('menus.edit', $menu) }}" class="button">Düzenle</a>
        @endif
    </x-slot:actions>

    <x-slot:facts>
        <div data-refresh="menu-facts" style="display: contents">
            <div><dt>Bağlantı</dt><dd><b>{{ $links }}</b></dd></div>
            <div><dt>Grup</dt><dd><b>{{ $groups }}</b></dd></div>
            <div><dt>Durum</dt><dd>{{ $menu->status == 1 ? 'Aktif' : 'Pasif' }}</dd></div>

            @if ($locked)
                <div><dt>Tür</dt><dd>Sistem <em>· kapatılamaz, silinemez</em></dd></div>
            @endif
        </div>
    </x-slot:facts>

    <div class="detail-sections">

        <section class="detail-section is-flush" data-refresh="menu-tree">
            <div class="section-head is-split">
                <div>
                    <h2 class="section-title is-small">Sıralama.</h2>
                    <p class="section-text">
                        İki seviyedir: grup ve altındaki bağlantılar.
                        @if ($order)
                            Sürüklemek yerine satırın sağındaki oklarla da taşıyabilirsiniz; değişiklik hemen kaydedilir.
                        @endif
                    </p>
                </div>

                @if ($creates)
                    <button
                        type="button"
                        class="text-button"
                        x-data
                        @click="$dispatch('form-drawer', { url: @js(route('menus.items.create', $menu)), title: 'Bağlantı ekle' })"
                    >+ Bağlantı ekle</button>
                @endif
            </div>

            @if ($tree->isNotEmpty())
                <div class="tree" role="tree" aria-label="{{ $menu->title }} bağlantıları" data-menu-tree @if ($order) x-data x-init="window.initMenuTree($el, @js($order), true)" @endif>
                    @foreach ($tree as $node)
                        @php
                            $item     = $node['item'];
                            $children = $node['children'];
                            $previous = $tree[$loop->index - 1]['item'] ?? null;
                            $index    = $loop->index;
                            $count    = $loop->count;
                        @endphp

                        <div class="tree-node" data-node="{{ $item->id }}">
                            @include('crudPackage::menus.items.row',
                            [
                                'level'  => 1,
                                'number' => str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                                'noUp'   => $index === 0,
                                'noDown' => $index === $count - 1,
                                'out'    => false,
                                'into'   => $children->isEmpty() && $previous ? $previous->title : null,
                                'count'  => $children->count(),
                            ])

                            <div class="tree-children" data-children>
                                @foreach ($children as $child)
                                    <div class="tree-node" data-node="{{ $child->id }}">
                                        @include('crudPackage::menus.items.row',
                                        [
                                            'item'   => $child,
                                            'level'  => 2,
                                            'number' => ($index + 1) . '.' . ($loop->index + 1),
                                            'noUp'   => $loop->first && $index === 0,
                                            'noDown' => $loop->last && $index === $count - 1,
                                            'out'    => true,
                                            'into'   => null,
                                            'count'  => 0,
                                        ])

                                        <div class="tree-children" data-children></div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="people-empty">Bu menüde henüz bağlantı yok.</p>
            @endif
        </section>

        @if ($fixed->isNotEmpty())
            <section class="detail-section is-flush">
                <div class="section-head">
                    <h2 class="section-title is-small">Sistem bağlantıları.</h2>
                    <p class="section-text">Panelin kendi ekranları. Menünün en altında “Sistem” başlığıyla görünür; taşınmaz ve silinmez.</p>
                </div>

                <div class="tree is-static" role="list">
                    @foreach ($fixed as $item)
                        @include('crudPackage::menus.items.row',
                        [
                            'level'  => 1,
                            'number' => str_pad((string) ($loop->index + 1), 2, '0', STR_PAD_LEFT),
                            'static' => true,
                            'count'  => 0,
                        ])
                    @endforeach
                </div>
            </section>
        @endif

        <div class="detail-foot">
            <a href="{{ route('menus.index') }}" class="detail-link">← Menülere dön</a>

            @if ($editable)
                <a href="{{ route('menus.edit', $menu) }}" class="detail-link is-strong">Düzenle →</a>
            @endif
        </div>

    </div>
</x-crudPackage::layouts.app>
