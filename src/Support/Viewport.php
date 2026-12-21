<?php

namespace crudPackage\Support;

class Viewport
{
    public const COOKIE = 'viewport';

    public const MOBILE = 'mobile';

    public const DESKTOP = 'desktop';

    public static function current(): ?string
    {
        $value = request()->cookie(static::COOKIE);

        return in_array($value, [static::MOBILE, static::DESKTOP], true) ? $value : null;
    }

    public static function renders(string $viewport): bool
    {
        $current = static::current();

        return $current === null || $current === $viewport;
    }
}
