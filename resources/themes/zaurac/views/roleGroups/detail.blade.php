@php
    use crudPackage\Support\Permissions;

    $admin    = (int) $roleGroup->getKey() === 1;
    $coverage = Permissions::coverage($roleGroup);
    $users    = $roleGroup->users()->orderBy('name')->get(['id', 'name', 'email']);
    $editable = Permissions::allows('role-groups.edit');

    $sections = collect(['content' => 'İçerik modülleri', 'system' => 'Sistem', 'special' => 'Özel menüler'])
        ->map(function (string $title, string $kind) use ($groups, $admin)
        {
            $items = collect($groups)
                ->where('kind', $kind)
                ->map(fn (array $group) => $group + ['on' => $admin ? count($group['items']) : collect($group['items'])->where('checked', true)->count()]);

            $reached = $items->where('on', '>', 0)->values();

            return
                [
                    'title' => $title,
                    'note'  => $kind === 'special' ? 'Yalnızca listeleme izni vardır' : $reached->count() . ' / ' . $items->count() . ' modülde erişim',
                    'items' => $reached,
                    'none'  => $items->where('on', 0)->pluck('label'),
                ];
        })
        ->filter(fn (array $section) => $section['items']->isNotEmpty() || $section['none']->isNotEmpty());
@endphp

<x-crudPackage::layouts.app
    :title="$roleGroup->title"
    :heading="$roleGroup->title . '.'"
    :detail="true"
    :breadcrumb="[['label' => 'Yetkiler', 'url' => route('role-groups.index')], ['label' => $roleGroup->title]]"
>
    @if ($editable)
        <x-slot:actions>
            <a href="{{ route('role-groups.edit', $roleGroup) }}" class="button">Düzenle</a>
        </x-slot:actions>
    @endif

    <x-slot:facts>
        <div><dt>Kullanıcı</dt><dd><b>{{ $roleGroup->users_count }}</b> <span>kişi</span></dd></div>
        <div><dt>Erişilen modül</dt><dd><b>{{ $coverage['grantedModules'] }}</b> <span>/ {{ $coverage['modules'] }}</span></dd></div>
        <div><dt>Açık izin</dt><dd><b>{{ $coverage['grantedPermissions'] }}</b> <span>/ {{ $coverage['permissions'] }}</span></dd></div>
    </x-slot:facts>

    <div class="detail-sections">

        <section class="detail-section">
            <div class="section-head">
                <h2 class="section-title is-small">Bu roldeki kullanıcılar.</h2>
                <p class="section-text">Rolü değiştirilmek istenen kullanıcı, Kullanıcılar ekranından düzenlenir.</p>
            </div>

            @if ($users->isNotEmpty())
                <ul class="people">
                    @foreach ($users as $user)
                        <li class="person">
                            <span class="initials" aria-hidden="true">{{ initials($user->name) }}</span>

                            <div>
                                <b>{{ $user->name }}</b>
                                <span>{{ $user->email }}</span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="people-empty">Bu rolde kullanıcı yok.</p>
            @endif
        </section>

        <section class="detail-section is-flush">
            <div class="section-head is-split">
                <div>
                    <h2 class="section-title is-small">İzinler.</h2>
                    <p class="section-text">Bu roldeki kullanıcıların her modülde yapabildikleri.</p>
                </div>

                <div class="legend">
                    <span><i class="mark" aria-hidden="true"></i>Açık</span>
                    <span><i class="mark is-off" aria-hidden="true"></i>Kapalı</span>
                    <span><i class="not-applicable" aria-hidden="true">—</i>Bu modülde yok</span>
                </div>
            </div>

            <div class="matrix-scroll">
                <div class="matrix" role="table" aria-label="İzinler" style="--matrix-columns: {{ count($permissions) }}">
                    <div class="matrix-row is-head" role="row">
                        <div class="matrix-head is-first" role="columnheader">Modül</div>

                        @foreach ($permissions as $label)
                            <div class="matrix-head" role="columnheader">{{ $label }}</div>
                        @endforeach
                    </div>

                    @foreach ($sections as $section)
                        <div class="matrix-group" role="row">
                            <strong role="cell">{{ $section['title'] }}</strong>
                            <span role="cell">{{ $section['note'] }}</span>
                        </div>

                        @foreach ($section['items'] as $group)
                            <div class="matrix-row" role="row">
                                <div class="matrix-module" role="rowheader">
                                    {{ $group['label'] }}
                                    <span>{{ $group['on'] === count($group['items']) ? 'tam' : $group['on'] . '/' . count($group['items']) }}</span>
                                </div>

                                @foreach ($permissions as $key => $label)
                                    @php $item = collect($group['items'])->firstWhere('key', $key); @endphp

                                    <div class="matrix-cell" role="cell">
                                        @if ($item)
                                            @php $on = $admin || $item['checked']; @endphp

                                            <i @class(['mark', 'is-off' => ! $on]) role="img" aria-label="{{ $group['label'] }}, {{ $label }}: {{ $on ? 'açık' : 'kapalı' }}"></i>
                                        @else
                                            <span class="not-applicable" aria-label="Bu izin yok">—</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endforeach

                        @if ($section['none']->isNotEmpty())
                            <div class="matrix-none" role="row">
                                <span role="cell"><b>Erişim yok</b>{{ $section['none']->implode(', ') }}</span>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </section>

        <div class="detail-foot">
            <a href="{{ route('role-groups.index') }}" class="detail-link">← Yetkilere dön</a>

            @if ($editable)
                <a href="{{ route('role-groups.edit', $roleGroup) }}" class="detail-link is-strong">Düzenle →</a>
            @endif
        </div>

    </div>
</x-crudPackage::layouts.app>
