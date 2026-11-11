@props([
    'tone'  => 'neutral',
    'title' => null,
    'icon'  => null,
])

<div role="{{ $tone === 'danger' ? 'alert' : 'status' }}" {{ $attributes->class($tone === 'danger' ? 'form-alert' : 'notice') }}>
    @if ($title)
        <strong>{{ $title }}</strong>

        <span>{{ $slot }}</span>
    @elseif ($tone === 'danger')
        <strong>{{ $slot }}</strong>
    @else
        <span>{{ $slot }}</span>
    @endif
</div>
