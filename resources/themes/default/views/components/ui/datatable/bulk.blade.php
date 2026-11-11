@props([
    'label' => 'kayıt',
])

<div
    x-show="selected.length"
    x-cloak
    x-transition.opacity.duration.150ms
    data-bulk
    class="sticky bottom-4 z-20 mx-3 mb-3 lg:mx-5 rounded-2xl bg-ink text-white px-5 py-2 flex items-center justify-between gap-x-5 gap-y-1 flex-wrap shadow-menu"
>
    <span data-bulk-count class="text-sm font-semibold"><b x-text="selected.length"></b> {{ $label }} seçildi</span>

    <span data-bulk-actions class="flex items-center gap-x-5 flex-wrap">
        <button type="button" data-bulk-action x-show="can('status')" @click="setStatus(1)" class="h-11 text-sm font-semibold hover:opacity-80">Aktif et</button>
        <button type="button" data-bulk-action x-show="can('status')" @click="setStatus(0)" class="h-11 text-sm font-semibold hover:opacity-80">Pasif et</button>
        <button type="button" data-bulk-action="danger" x-show="can('delete')" @click="remove()" class="h-11 text-sm font-semibold text-tint-danger hover:opacity-80">Sil</button>
        <button type="button" data-bulk-action="muted" @click="clear()" class="h-11 text-sm text-white/70 hover:text-white">Seçimi kaldır</button>
    </span>
</div>
