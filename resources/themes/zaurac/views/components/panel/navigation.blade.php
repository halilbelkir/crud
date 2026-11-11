@php
    use crudPackage\Support\Menu;

    $user    = auth()->user();
    $groups  = collect(Menu::groups());
    $content = $groups->reject(fn ($group) => $group['system'])->values();
    $system  = $groups->first(fn ($group) => $group['system']);
@endphp

<div class="navigation" x-show="menu" x-cloak x-transition.opacity.duration.200ms role="dialog" aria-modal="true" aria-label="Panel menüsü">
    <div class="strip is-reverse" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span><span></span></div>

    <div class="navigation-body">
        <div class="bar">
            <a href="{{ route('dashboard') }}" class="bar-logo">
                <img src="{{ asset(crudBrand('logo.reverse')) }}" alt="{{ crudBrand('name') }}">
            </a>

            <button type="button" class="close" aria-label="Menüyü kapat" @click="menu = false"><span></span><span></span></button>
        </div>

        <nav aria-label="Panel menüsü" class="navigation-groups">
            @foreach ($content as $group)
                <div class="group">
                    <div class="group-head">
                        <span class="group-number">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="group-title">{{ $group['group'] ?? 'Genel' }}</span>
                    </div>

                    @foreach ($group['items'] as $item)
                        <a
                            href="{{ $item['href'] }}"
                            @if ($item['target']) target="_blank" rel="noopener" @endif
                            @class(['menu-link', 'external' => $item['target'], 'is-active' => $item['active']])
                            @if ($item['active']) aria-current="page" @endif
                        >
                            {{ $item['label'] }}@if ($item['target'])<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17L17 7"></path><path d="M8 7h9v9"></path></svg>@endif
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>

        <div class="navigation-footer">
            @if ($system)
                <div class="navigation-system">
                    <span class="group-title">Sistem</span>

                    @foreach ($system['items'] as $item)
                        <a
                            href="{{ $item['href'] }}"
                            @if ($item['target']) target="_blank" rel="noopener" @endif
                            @class(['system-link', 'is-active' => $item['active']])
                            @if ($item['active']) aria-current="page" @endif
                        >{{ $item['label'] }}</a>
                    @endforeach
                </div>
            @endif

            <div class="navigation-user">
                <div class="navigation-person">
                    <span class="initials is-large" aria-hidden="true">{{ initials($user?->name) }}</span>

                    <div>
                        <span class="navigation-person-name">{{ $user?->name }}</span>
                        <span class="navigation-person-role">{{ $user?->roleGroup?->title }}</span>
                    </div>
                </div>

                <div class="navigation-links">
                    <a href="{{ route('profile.edit') }}" class="plain-link">Profilim</a>
                    <a href="{{ route('logout') }}" class="plain-link">Çıkış yap</a>
                </div>
            </div>
        </div>
    </div>
</div>
