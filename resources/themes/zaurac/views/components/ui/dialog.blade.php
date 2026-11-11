@php
    $status = session('status');
    $error  = session('error');
@endphp

<div
    x-data
    @keydown.escape.window.capture="$store.dialog.handleEscape($event)"
    x-effect="$store.overlay.set('dialog', $store.dialog.confirm.open || $store.dialog.result.open)"
>

    <div x-show="$store.dialog.confirm.open" x-transition.opacity.duration.150ms x-cloak class="shade">
        <div class="shade-backdrop" @click="$store.dialog.cancel()"></div>

        <div class="dialog" role="dialog" :aria-label="$store.dialog.confirm.title">
            <span class="dialog-tag" :class="{ 'is-warning': $store.dialog.confirm.tone === 'warning' }">
                <i aria-hidden="true"></i>
                <span x-text="$store.dialog.confirm.tone === 'danger' && $store.dialog.confirm.icon !== 'alert' ? 'Silme' : 'Onay'"></span>
            </span>

            <p class="dialog-text" x-text="$store.dialog.confirm.title"></p>
            <p class="dialog-message" x-show="$store.dialog.confirm.message" x-text="$store.dialog.confirm.message"></p>

            <label x-show="$store.dialog.confirm.choices" x-cloak class="field">
                <span class="field-label" x-text="$store.dialog.confirm.choiceLabel"></span>

                <select x-model="$store.dialog.confirm.choice" @keydown.enter.prevent="$store.dialog.accept()" class="field-input">
                    <option value="">Seçin</option>

                    <template x-for="(label, value) in ($store.dialog.confirm.choices ?? {})" :key="value">
                        <option :value="value" x-text="label"></option>
                    </template>
                </select>
            </label>

            <label x-show="$store.dialog.confirm.prompt" x-cloak class="field">
                <img x-show="$store.dialog.confirm.image" :src="$store.dialog.confirm.image" :alt="$store.dialog.confirm.prompt" class="dialog-image">

                <span class="field-label" x-text="$store.dialog.confirm.prompt"></span>

                <input type="text" x-model="$store.dialog.confirm.value" @keydown.enter.prevent="$store.dialog.accept()" autocomplete="off" class="field-input">
            </label>

            <label x-show="$store.dialog.confirm.verify" x-cloak class="field">
                <span class="field-label" x-text="'Onaylamak için ' + ($store.dialog.confirm.verify ?? '') + ' yazın'"></span>

                <input type="text" x-model="$store.dialog.confirm.typed" @keydown.enter.prevent="$store.dialog.accept()" :placeholder="$store.dialog.confirm.verify" autocomplete="off" class="field-input">
            </label>

            <div class="dialog-actions">
                <button
                    type="button"
                    @click="$store.dialog.escape()"
                    class="button is-outline"
                    x-text="$store.dialog.confirm.busy ? 'Yenile' : $store.dialog.confirm.cancelLabel"
                ></button>

                <button
                    type="button"
                    @click="$store.dialog.accept($el)"
                    :disabled="! $store.dialog.verified() || $store.dialog.confirm.busy"
                    class="button"
                    x-text="$store.dialog.confirm.confirmLabel"
                ></button>
            </div>
        </div>
    </div>

    <div x-show="$store.dialog.result.open" x-transition.opacity.duration.150ms x-cloak class="shade">
        <div class="shade-backdrop" @click="$store.dialog.dismiss()"></div>

        <div class="dialog" :role="$store.dialog.result.tone === 'success' ? 'status' : 'alertdialog'" :aria-label="$store.dialog.result.title">
            <span class="dialog-tag" :class="$store.dialog.result.tone === 'success' ? 'is-done' : 'is-error'">
                <i aria-hidden="true"></i>
                <span x-text="$store.dialog.result.tone === 'success' ? 'Tamam' : 'Hata'"></span>
            </span>

            <p class="dialog-text" x-text="$store.dialog.result.title"></p>
            <p class="dialog-message" x-show="$store.dialog.result.message" x-text="$store.dialog.result.message"></p>

            <template x-if="$store.dialog.result.open && $store.dialog.result.tone === 'success'">
                <div class="dialog-progress" aria-hidden="true">
                    <span @animationend="$store.dialog.dismiss()"></span>
                </div>
            </template>

            <div x-show="$store.dialog.result.tone !== 'success'" class="dialog-actions">
                <button type="button" @click="$store.dialog.dismiss()" class="button is-outline">Kapat</button>
            </div>
        </div>
    </div>

    @if ($status)
        <div x-init="$store.dialog.notify(@js($status))"></div>
    @elseif ($error)
        <div x-init="$store.dialog.notify('İşlem tamamlanamadı', @js($error), 'danger')"></div>
    @endif

</div>
