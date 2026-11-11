<div data-repeater-row data-row="{{ $attributes->get('no') }}" class="repeater-row">
    <span data-drag class="handle" title="Sürükleyerek sırala"><i aria-hidden="true"></i><span class="handle-number"></span></span>

    <div class="repeater-fields">
        {{ $slot }}
    </div>

    <button
        type="button"
        x-data
        @click="window.removeRow($el, '[data-repeater-row]', null)"
        class="text-button repeater-remove"
    >
        Sil
    </button>
</div>
