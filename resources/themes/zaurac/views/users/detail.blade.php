@php
    use crudPackage\Support\Permissions;
    use Spatie\Activitylog\Models\Activity;

    $role     = $user->roleGroup;
    $coverage = Permissions::coverage($role);
    $segments = 20;
    $filled   = $coverage['permissions'] > 0 ? (int) round($coverage['grantedPermissions'] / $coverage['permissions'] * $segments) : 0;
    $editable = Permissions::allows('users.edit');
    $roleLink = $role && Permissions::allows('role-groups.show') ? route('role-groups.show', $role) : null;
    $history  = Permissions::allows('logs.index');
    $logs     = $history ? Activity::where('causer_id', $user->getKey())->latest('id')->limit(5)->get() : collect();

    $status = match (true)
    {
        $user->isInvitePending() => ['label' => 'Davet bekliyor', 'on' => false],
        $user->status == 1       => ['label' => 'Aktif', 'on' => true],
        default                  => ['label' => 'Pasif', 'on' => false],
    };

    $summary = match (true)
    {
        ! $role             => 'Bu kullanıcıya rol atanmamış; panelde hiçbir modüle erişemez.',
        $coverage['admin']  => $role->title . ' rolünden gelir: bütün modüllerde bütün izinler açık.',
        default             => $role->title . ' rolünden gelir: ' . $coverage['grantedModules'] . ' / ' . $coverage['modules'] . ' modülde erişim, ' . $coverage['grantedPermissions'] . ' / ' . $coverage['permissions'] . ' izin açık.',
    };
@endphp

<x-crudPackage::layouts.app
    :title="$user->name"
    :heading="$user->name . '.'"
    :description="$user->email"
    :portrait="initials($user->name)"
    :detail="true"
    :breadcrumb="[['label' => 'Kullanıcılar', 'url' => route('users.index')], ['label' => $user->name]]"
>
    @if ($editable)
        <x-slot:actions>
            <a href="{{ route('users.edit', $user) }}" class="button">Düzenle</a>
        </x-slot:actions>
    @endif

    <x-slot:facts>
        <div>
            <dt>Rol</dt>
            <dd>
                @if ($roleLink)
                    <a href="{{ $roleLink }}">{{ $role->title }}</a>
                @else
                    {{ $role?->title ?? 'Rol atanmamış' }}
                @endif
            </dd>
        </div>

        <div><dt>Durum</dt><dd><span @class(['state', 'is-on' => $status['on']])>{{ $status['label'] }}</span></dd></div>

        @if ($user->created_at)
            <div><dt>Kayıt tarihi</dt><dd>{{ $user->created_at->format('d.m.Y') }} <span>{{ $user->created_at->format('H:i') }}</span></dd></div>
        @endif
    </x-slot:facts>

    <div class="detail-sections is-plain">

        <section class="detail-section">
            <div class="section-head is-split">
                <div>
                    <h2 class="section-title is-small">Neye erişebilir.</h2>
                    <p class="section-text">{{ $summary }}</p>
                </div>

                @if ($roleLink)
                    <a href="{{ $roleLink }}" class="detail-link is-strong">Rolün izinlerini gör →</a>
                @endif
            </div>

            <div class="coverage-bar" aria-hidden="true">
                @for ($index = 0; $index < $segments; $index++)
                    <span @class(['is-off' => $index >= $filled])></span>
                @endfor
            </div>

            @if ($coverage['reached'])
                <ul class="module-list" aria-label="Erişebildiği modüller">
                    @foreach ($coverage['reached'] as $module)
                        <li>{{ $module }}</li>
                    @endforeach
                </ul>
            @endif
        </section>

        @if ($history)
            <section class="detail-section is-loose">
                <div class="section-head is-split">
                    <div>
                        <h2 class="section-title is-small">Son işlemleri.</h2>
                        <p class="section-text">Bu kullanıcının panelde yaptığı son değişiklikler.</p>
                    </div>

                    <a href="{{ route('logs.index', ['user' => $user->getKey()]) }}" class="detail-link is-strong">Tüm geçmişi →</a>
                </div>

                <x-crudPackage::ui.activity :logs="$logs" :causer="false" empty="Bu kullanıcının işlem kaydı yok." />
            </section>
        @endif

        <div class="detail-foot">
            <a href="{{ route('users.index') }}" class="detail-link">← Kullanıcılara dön</a>

            @if ($editable)
                <a href="{{ route('users.edit', $user) }}" class="detail-link is-strong">Düzenle →</a>
            @endif
        </div>

    </div>
</x-crudPackage::layouts.app>
