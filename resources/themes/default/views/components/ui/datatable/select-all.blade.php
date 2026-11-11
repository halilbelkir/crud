@props([
    'label' => false,
])

<label data-select-all {{ $attributes->class('flex items-center gap-3 cursor-pointer') }}>
    <x-crudPackage::ui.datatable.checkbox
        aria-label="Tümünü seç"
        ::checked="allSelected"
        x-effect="$el.indeterminate = partial"
        x-on:change="toggleAll()"
    />

    @if ($label)
        <span data-select-all-label class="label-caps">Tümünü seç</span>
    @endif
</label>
