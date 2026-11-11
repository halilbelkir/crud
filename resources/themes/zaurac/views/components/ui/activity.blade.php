@props([
    'logs'   => [],
    'causer' => true,
    'empty'  => 'Henüz bir işlem kaydı yok.',
])

@php
    use crudPackage\Support\ActivityLog;
    use crudPackage\Support\Permissions;

    $details = Permissions::allows('logs.show');
    $moment  = fn ($date) => $date->isToday() ? 'bugün ' . $date->format('H:i') : ($date->isYesterday() ? 'dün ' . $date->format('H:i') : $date->format('d.m.Y H:i'));
@endphp

<div {{ $attributes->class('activity') }}>
    @forelse ($logs as $log)
        <{{ $details ? 'a' : 'div' }} @if ($details) href="{{ route('logs.show', $log) }}" @endif class="activity-row">
            <span class="activity-text">
                <span class="activity-meta"><b>{{ ActivityLog::table($log->log_name) }}</b><span>{{ ActivityLog::label($log->description) }}</span></span>
                <span class="activity-title">{{ ActivityLog::subject($log) }}</span>
                <span class="activity-sub">{{ $causer ? ($log->causer?->name ?? 'Sistem') . ' · ' : '' }}{{ $moment($log->created_at) }}</span>
            </span>

            @if ($details)
                <span class="activity-arrow" aria-hidden="true">→</span>
            @endif
        </{{ $details ? 'a' : 'div' }}>
    @empty
        <p class="activity-empty">{{ $empty }}</p>
    @endforelse
</div>
