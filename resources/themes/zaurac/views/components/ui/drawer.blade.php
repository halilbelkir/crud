@props([
    'name',
    'tag'          => null,
    'title'        => null,
    'subtitle'     => null,
    'width'        => null,
    'confirmClose' => false,
])

<div
    x-data="{
        open: false,

        requestClose()
        {
            if (! this.open)
            {
                return false;
            }

            @if ($confirmClose)
                $store.dialog.ask(
                {
                    title:        'Vazgeçilsin mi?',
                    message:      'Girdiğiniz bilgiler kaydedilmeyecek.',
                    tone:         'warning',
                    confirmLabel: 'Evet, vazgeç',
                    action:       () => { this.open = false },
                });

                return false;
            @else
                this.open = false;

                return true;
            @endif
        },
    }"
    @drawer-open.window="if ($event.detail === '{{ $name }}') open = true"
    @drawer-close.window="if ($event.detail === '{{ $name }}') open = false"
    @keydown.escape.window="requestClose()"
    x-effect="$store.overlay.set('drawer-{{ $name }}', open)"
    x-show="open"
    x-transition:enter="sheet-fade"
    x-transition:enter-start="sheet-hidden"
    x-transition:leave="sheet-fade"
    x-transition:leave-end="sheet-hidden"
    x-cloak
    role="dialog"
    aria-modal="true"
    @if ($title) aria-label="{{ $title }}" @endif
    class="sheet"
>
    <div class="sheet-backdrop" @click="requestClose()"></div>

    <div
        x-show="open"
        x-transition:enter="sheet-move"
        x-transition:enter-start="sheet-away"
        x-transition:leave="sheet-move"
        x-transition:leave-end="sheet-away"
        class="sheet-panel"
    >
        <div class="sheet-head">
            <div class="min-w-0">
                @isset($heading)
                    {{ $heading }}
                @else
                    @if ($tag)
                        <p class="sheet-tag">{{ $tag }}</p>
                    @endif

                    @if ($title)
                        <h2 class="sheet-title">{{ $title }}</h2>
                    @endif

                    @if ($subtitle)
                        <p class="sheet-meta">{{ $subtitle }}</p>
                    @endif
                @endisset
            </div>

            <button type="button" class="close is-dark" aria-label="Paneli kapat" @click="requestClose()"><span></span><span></span></button>
        </div>

        <div class="sheet-body">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="sheet-foot">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
