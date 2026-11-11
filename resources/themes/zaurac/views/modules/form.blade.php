@php
    $languages = crudLanguages($crud);
    $editing   = isset($value) && empty($copying);
    $action    = $editing ? route($crud->slug . '.update', $value->id) : route($crud->slug . '.store');
    $back      = $crud->only_edit == 1 ? null : route($crud->slug . '.index');
    $drawer    = request()->ajax();
@endphp

<form
    method="POST"
    action="{{ $action }}"
    enctype="multipart/form-data"
    @class(['module-form', 'is-drawer' => $drawer])
    x-data="{ tab: @js($languages[0]->code ?? null), dirty: false }"
    @input="dirty = true"
    @change="dirty = true"
    @field-invalid="tab = $event.target.closest('[data-language-tab]')?.dataset.languageTab ?? tab"
>
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    @if (! empty($copying))
        <input type="hidden" name="crud_copy_id" value="{{ $value->id }}">
    @endif

    @if (count($languages) > 0)
        <div class="lang-bar">
            @foreach ($languages as $language)
                @php $failed = collect($errors->keys())->contains(fn ($key) => str_starts_with($key, $language->code . '.')); @endphp

                <button
                    type="button"
                    class="lang"
                    :class="tab === @js($language->code) && 'is-active'"
                    :aria-pressed="tab === @js($language->code)"
                    @click="tab = @js($language->code)"
                >
                    {{ $language->title }}

                    @if ($failed)
                        <span class="lang-error" aria-label="Hatalı alan var"></span>
                    @endif
                </button>
            @endforeach
        </div>
    @endif

    <div class="module-form-body">
        @if ($crud->content)
            <x-crudPackage::ui.alert tone="warning" icon="info">{!! $crud->content !!}</x-crudPackage::ui.alert>
        @endif

        @if ($errors->any())
            <x-crudPackage::ui.alert tone="danger" icon="alert">Formda düzeltilmesi gereken alanlar var.</x-crudPackage::ui.alert>
        @endif

        @if (count($languages) > 0)
            @foreach ($languages as $language)
                <div x-show="tab === @js($language->code)" @if (! $loop->first) x-cloak @endif data-language-tab="{{ $language->code }}" class="fields">
                    {!! $elementTabs[$language->code] ?? '' !!}
                </div>
            @endforeach
        @else
            <div class="fields">
                {!! $elements !!}
            </div>
        @endif
    </div>

    @if ($drawer)
        <div class="form-foot">
            <x-crudPackage::ui.cancel-button :href="$back" size="field" />

            <x-crudPackage::ui.button type="submit" size="field" trailing="arrow" class="flex-1">Kaydet</x-crudPackage::ui.button>
        </div>
    @else
        <div class="save-bar">
            <span class="save-state">
                <span aria-hidden="true" class="dirty-dot" :class="dirty && 'is-on'"></span>
                <span x-text="dirty ? 'Kaydedilmemiş değişiklik var' : 'Değişiklik yok'">Değişiklik yok</span>
            </span>

            <div class="save-actions">
                @if ($back)
                    <x-crudPackage::ui.cancel-button :href="$back" size="field" />
                @endif

                <x-crudPackage::ui.button type="submit" size="field">Kaydet</x-crudPackage::ui.button>
            </div>
        </div>
    @endif
</form>
