<div
    x-data="formDrawer"
    data-form-drawer
    @form-drawer.window="load($event.detail.url, $event.detail.title)"
    @form-drawer-close.window="close()"
    @keydown.escape.window="requestClose()"
    @submit="submit($event)"
    x-effect="$store.overlay.set('form-drawer', open)"
    x-show="open"
    x-transition:enter="sheet-fade"
    x-transition:enter-start="sheet-hidden"
    x-transition:leave="sheet-fade"
    x-transition:leave-end="sheet-hidden"
    x-cloak
    role="dialog"
    aria-modal="true"
    :aria-label="title"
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
            <h2 class="sheet-title" x-text="title"></h2>

            <button type="button" class="close is-dark" aria-label="Paneli kapat" @click="requestClose()"><span></span><span></span></button>
        </div>

        <div class="sheet-body" x-ref="body">
            <div x-show="loading" class="sheet-loading">
                <x-crudPackage::ui.loader />
            </div>

            <div x-show="! loading" x-html="html" :data-refresh-source="url"></div>
        </div>
    </div>
</div>
