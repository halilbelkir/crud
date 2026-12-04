<?php

namespace crudPackage\Support;

use Illuminate\Support\Facades\Schema;

class ColumnType
{
    protected static array $tables = [];

    public static function of(?string $table, ?string $column): ?string
    {
        if (blank($table) || blank($column))
        {
            return null;
        }

        if (! array_key_exists($table, static::$tables))
        {
            static::$tables[$table] = Schema::hasTable($table)
                ? collect(Schema::getColumns($table))->mapWithKeys(fn ($item) => [$item['name'] => strtolower($item['type_name'])])->all()
                : [];
        }

        return static::$tables[$table][$column] ?? null;
    }

    public static function integer(?string $table, ?string $column): bool
    {
        return in_array(static::of($table, $column), ['tinyint', 'smallint', 'mediumint', 'int', 'integer', 'bigint'], true);
    }

    public static function decimal(?string $table, ?string $column): bool
    {
        return in_array(static::of($table, $column), ['decimal', 'numeric', 'float', 'double', 'real'], true);
    }

    public static function rule(?string $table, ?string $column): ?string
    {
        return match (true)
        {
            static::integer($table, $column) => 'integer',
            static::decimal($table, $column) => 'numeric',
            default                          => null,
        };
    }
}
