@php
    $prefix   = 'repeaterArea[' . $index . ']';
    $selected = (string) ($value['form_type_id'] ?? '');
    $info     = filled($value['area_info'] ?? null) ? $value['area_info'] : json_encode(['column_name' => '', 'title' => ''], JSON_PRETTY_PRINT);
    $key      = str_replace('__index__', 'x', (string) $index);
@endphp

<div class="repeat-row" data-repeater-row data-row="{{ $index }}">
    <span class="handle" data-drag title="Sürükleyerek sırala"><i aria-hidden="true"></i><span class="handle-count"></span></span>

    <div class="repeat-fields">
        <div class="repeat-top">
            <select name="{{ $prefix }}[form_type_id]" @class(['cell-input', 'select', 'is-invalid' => $errors->has('repeaterArea.' . $key . '.form_type_id')]) aria-label="Alan tipi" required>
                <option value="">Tip seçin</option>

                @foreach ($typeGroups as $group => $options)
                    <optgroup label="{{ $group }}">
                        @foreach ($options as $id => $title)
                            <option value="{{ $id }}" @selected($selected === (string) $id)>{{ $title }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>

            <button type="button" class="text-button is-quiet" x-data @click="window.removeRow($el, '[data-repeater-row]', null)">Sil</button>
        </div>

        <textarea name="{{ $prefix }}[area_info]" @class(['code-input', 'is-small', 'is-invalid' => $errors->has('repeaterArea.' . $key . '.area_info')]) spellcheck="false" aria-label="Alan bilgileri JSON" required>{{ $info }}</textarea>
    </div>
</div>
