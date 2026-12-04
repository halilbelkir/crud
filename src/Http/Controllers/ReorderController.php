<?php

namespace crudPackage\Http\Controllers;

use crudPackage\Models\DataTranslate;
use crudPackage\Support\Permissions;
use crudPackage\Support\Sortable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReorderController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate(
        [
            'model'   => ['required', 'string', Rule::in(array_keys(Sortable::models()))],
            'order'   => ['required', 'array'],
            'order.*' => ['integer'],
        ]);

        Permissions::authorize(Sortable::permission($data['model']));

        $model      = Sortable::modelFor($data['model']);
        $column     = Sortable::column($data['model']);
        $direction  = Sortable::direction($data['model']);
        $locale     = $request->query('locale');
        $translated = $locale && is_array(multipleLanguages()) && multipleLanguages(2, $locale);
        $ids        = array_values(array_unique($data['order']));

        abort_if($column === null, 422);

        $current = $this->positions($model, $column, $translated ? $locale : null, $ids);

        abort_if(count($current) !== count($ids), 422);

        if (in_array(null, $current, true) || count(array_unique(array_map('strval', $current))) !== count($current))
        {
            $this->normalize($model, $column, $direction, $translated ? $locale : null);

            $current = $this->positions($model, $column, $translated ? $locale : null, $ids);
        }

        $values = array_values($current);

        $direction === 'desc' ? rsort($values, SORT_NUMERIC) : sort($values, SORT_NUMERIC);

        foreach ($ids as $index => $id)
        {
            $this->write($model, $column, $translated ? $locale : null, $id, $values[$index]);
        }

        return response()->json(
        [
            'status' => 'Sıralama güncellendi.',
        ]);
    }

    protected function positions(string $model, string $column, ?string $locale, array $ids): array
    {
        $key    = (new $model)->getKeyName();
        $values = $model::whereIn($key, $ids)->pluck($column, $key)->all();

        if ($locale === null)
        {
            return $values;
        }

        $translations = DataTranslate::where('model', $model)
            ->where('locale', $locale)
            ->where('column_name', $column)
            ->whereIn('foreign_key', $ids)
            ->pluck('value', 'foreign_key')
            ->all();

        foreach ($translations as $id => $value)
        {
            if (array_key_exists($id, $values) && $value !== null)
            {
                $values[$id] = $value;
            }
        }

        return $values;
    }

    protected function normalize(string $model, string $column, string $direction, ?string $locale): void
    {
        $instance = new $model;
        $query    = $locale === null
            ? $model::query()->orderBy($instance->qualifyColumn($column), $direction)
            : $model::query()->orderByTranslate($column, $direction, $locale);

        $ids   = $query->orderBy($instance->getQualifiedKeyName())->pluck($instance->getQualifiedKeyName())->all();
        $count = count($ids);

        foreach ($ids as $index => $id)
        {
            $this->write($model, $column, $locale, $id, $direction === 'desc' ? $count - $index : $index + 1);
        }
    }

    protected function write(string $model, string $column, ?string $locale, $id, $position): void
    {
        if ($locale === null)
        {
            $model::where((new $model)->getKeyName(), $id)->update([$column => $position]);

            return;
        }

        $translate = DataTranslate::where('model', $model)
            ->where('locale', $locale)
            ->where('foreign_key', $id)
            ->where('column_name', $column)
            ->first() ?? new DataTranslate();

        $translate->model       = $model;
        $translate->locale      = $locale;
        $translate->foreign_key = $id;
        $translate->column_name = $column;
        $translate->value       = $position;
        $translate->save();
    }
}
