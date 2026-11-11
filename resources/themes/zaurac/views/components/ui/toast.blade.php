<div x-data x-cloak class="toast-stack" aria-live="polite">
    <template x-for="item in $store.toast.items" :key="item.id">
        <div
            x-transition:enter="sheet-fade"
            x-transition:enter-start="sheet-hidden"
            role="status"
            class="toast"
            :class="item.tone === 'danger' && 'is-danger'"
        >
            <span x-show="item.lead" x-text="item.lead ? item.lead + ' · ' : ''"></span><span x-text="item.message"></span>

            <span class="toast-timer" @animationend="$store.toast.close(item.id)"></span>
        </div>
    </template>
</div>
