<?php

namespace crudPackage\Support;

use crudPackage\Models\CrudItem;

class FieldValue
{
    public static function labels(CrudItem $column, $value): ?array
    {
        $details = json_decode((string) $column->detail, true) ?? [];
        $values  = is_array($value) ? array_values($value) : [$value];

        if ($column->relationship == 1)
        {
            return static::related($details, $values);
        }

        if (in_array($column->form_type_id, [8, 12, 16], true) && is_array($details['items'] ?? null))
        {
            return static::options($details['items'], $values);
        }

        return null;
    }

    public static function dateFormat(CrudItem $column): ?string
    {
        $details = json_decode((string) $column->detail, true) ?? [];

        if ($column->relationship != 1 && filled($details['format'] ?? null))
        {
            return $details['format'];
        }

        return ['3' => 'd.m.Y', '4' => 'd.m.Y H:i'][$column->form_type_id] ?? null;
    }

    public static function options(array $items, array $values): array
    {
        $labels = [];

        foreach ($values as $value)
        {
            if (is_scalar($value) && isset($items[$value]))
            {
                $labels[] = $items[$value];
            }
        }

        return $labels;
    }

    public static function related(array $details, array $values): ?array
    {
        $model = $details['model'] ?? null;
        $type  = $details['type'] ?? 'belongsTo';

        if (! $model || ! class_exists($model) || ($type !== 'belongsTo' && empty($details['multiple'])) || $type === 'belongsToMany')
        {
            return null;
        }

        $match  = $details['match_column'] ?? 'id';
        $show   = $details['show_column'] ?? 'name';
        $items  = $model::whereIn($match, array_filter($values, 'is_scalar'))->get()->keyBy($match);
        $labels = [];

        foreach ($values as $value)
        {
            if (is_scalar($value) && isset($items[$value]))
            {
                $labels[] = $items[$value]->{$show};
            }
        }

        return $labels;
    }
}
