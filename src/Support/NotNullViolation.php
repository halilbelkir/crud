<?php

namespace crudPackage\Support;

use Illuminate\Database\QueryException;

class NotNullViolation
{
    protected static array $patterns =
        [
            '/Column \'([^\']+)\' cannot be null/',
            '/Field \'([^\']+)\' doesn\'t have a default value/',
            '/null value in column "([^"]+)"/',
            '/NOT NULL constraint failed: [^.\s]+\.([^\s,]+)/',
        ];

    public static function column(\Throwable $exception): ?string
    {
        if (! $exception instanceof QueryException)
        {
            return null;
        }

        foreach (static::$patterns as $pattern)
        {
            if (preg_match($pattern, $exception->getMessage(), $match))
            {
                return $match[1];
            }
        }

        return null;
    }

    public static function message($crud, string $column): string
    {
        $title = $crud?->items?->firstWhere('column_name', $column)?->title ?? $column;

        return __('validation.required', ['attribute' => $title]);
    }
}
