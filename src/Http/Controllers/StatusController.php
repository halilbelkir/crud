<?php

namespace crudPackage\Http\Controllers;

use crudPackage\Support\Permissions;
use crudPackage\Support\Status;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StatusController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(
        [
            'model' => ['required', 'string', Rule::in(array_keys(Status::models()))],
            'id'    => ['required_without:ids', 'integer'],
            'ids'   => ['required_without:id', 'array'],
            'ids.*' => ['integer'],
            'value' => ['required_with:ids', 'in:0,1'],
        ]);

        Permissions::authorize(Status::permission($data['model']));

        $column = Status::column();

        if (isset($data['ids']))
        {
            $value   = (int) $data['value'];
            $records = Status::query($data['model'])->whereKey($data['ids'])->get()->filter(fn ($record) => Status::supports($record));

            $records->each(fn ($record) => $record->forceFill([$column => $value])->save());

            return back()->with('status', $records->count() . ' kayıt ' . ($value === 1 ? 'aktif edildi.' : 'pasife alındı.'));
        }

        $record = Status::query($data['model'])->findOrFail($data['id']);
        $value  = Status::isActive($record) ? 0 : 1;

        $record->forceFill([$column => $value])->save();

        return back()->with('status', $value === 1 ? 'Kayıt aktif edildi.' : 'Kayıt pasife alındı.');
    }
}
