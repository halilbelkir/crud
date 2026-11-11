@php
    $listName = isset($language) ? $language->code . '[' . $column->column_name . ']' : $column->column_name;
@endphp

<div data-row-group class="repeater">
    <div class="repeater-head">
        <h2 class="repeater-title">
            {{ $column->title }}@if ($column->required == 1) <em>*</em>@endif
        </h2>

        <span class="field-count"><span data-row-count>{{ $rows ?? 0 }}</span> satır</span>
    </div>

    <input type="hidden" name="{{ $listName }}" value="">

    <div data-rows data-sortable data-row-index="{{ $rows ?? 0 }}" x-data x-init="window.initSorting($el)" class="repeater-rows">
        {!! $elements !!}
    </div>

    @if ($errors->has(crudFieldKey($listName)))
        <p class="field-error">{{ $errors->first(crudFieldKey($listName)) }}</p>
    @endif

    <div class="repeater-foot">
        <button
            type="button"
            x-data
            class="outline-button"
            @click="window.addRow($el); $el.closest('[data-row-group]').querySelectorAll('[data-row-count]').forEach((counter) => counter.textContent = $el.closest('[data-row-group]').querySelectorAll('[data-repeater-row]').length)"
        >
            <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M12 5v14M5 12h14"></path></svg>
            Satır ekle
        </button>
    </div>

    <template data-row-template>{!! $template ?? '' !!}</template>
</div>
