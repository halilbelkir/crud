<?php

namespace crudPackage\Library\Theme;

use Illuminate\Support\Facades\File;

class ThemeManager
{
    public const DEFAULT_THEME = 'default';

    public const PREVIEW_EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp'];

    public static function path(string $theme = ''): string
    {
        return dirname(__DIR__, 3) . '/resources/themes' . ($theme ? '/' . $theme : '');
    }

    public static function previewPath(string $theme): string
    {
        return self::publicPath($theme) . '/previews';
    }

    public static function publicPath(string $theme): string
    {
        return dirname(__DIR__, 3) . '/public/themes/' . $theme;
    }

    public static function asset(string $file): string
    {
        $theme = is_file(self::publicPath(self::active()) . '/' . $file) ? self::active() : self::DEFAULT_THEME;

        return self::versioned('crud/themes/' . $theme . '/' . $file);
    }

    public static function versioned(string $path): string
    {
        return asset($path) . (is_file(public_path($path)) ? '?v=' . filemtime(public_path($path)) : '');
    }

    public static function previews(string $theme): array
    {
        $directory = self::previewPath($theme);

        if (!is_dir($directory))
        {
            return [];
        }

        $files = [];

        foreach (File::files($directory) as $file)
        {
            if (in_array(strtolower($file->getExtension()), self::PREVIEW_EXTENSIONS))
            {
                $files[] = $file->getFilename();
            }
        }

        sort($files, SORT_NATURAL);

        return array_map(fn ($file) => self::versioned('crud/themes/' . $theme . '/previews/' . $file), $files);
    }

    public static function manifest(string $theme): array
    {
        $file = self::path($theme) . '/theme.json';

        return File::exists($file) ? (json_decode(File::get($file), true) ?: []) : [];
    }

    public static function settingFields(?string $theme = null): array
    {
        $theme = $theme !== null && array_key_exists($theme, self::ready()) ? $theme : self::active();

        return self::manifest($theme)['settings'] ?? [];
    }

    public static function labels(): array
    {
        return (self::manifest(self::active())['labels'] ?? []) + (self::manifest(self::DEFAULT_THEME)['labels'] ?? []);
    }

    public static function defaults(): array
    {
        $theme    = self::active();
        $manifest = self::manifest($theme);

        return array_map(fn ($file) => 'crud/themes/' . $theme . '/' . $file, $manifest['defaults'] ?? []) + ($manifest['texts'] ?? []);
    }

    public static function all(): array
    {
        $themes = [];

        foreach (File::directories(self::path()) as $directory)
        {
            $name   = basename($directory);
            $config = self::manifest($name);

            $themes[$name] =
                [
                    'name'  => $name,
                    'title' => $config['title'] ?? $name,
                    'hint'  => $config['hint'] ?? null,
                    'ready' => (bool) ($config['ready'] ?? false),
                ];
        }

        return $themes;
    }

    public static function ready(): array
    {
        return array_filter(self::all(), fn ($theme) => $theme['ready']);
    }

    public static function selectable(): array
    {
        return array_map(fn ($theme) => $theme + ['previews' => self::previews($theme['name'])], self::ready());
    }

    public static function active(): string
    {
        $theme = settings('theme');

        return array_key_exists($theme, self::ready()) ? $theme : self::DEFAULT_THEME;
    }

    public static function viewPaths(): array
    {
        $paths =
            [
                self::path(self::active()) . '/views',
                self::path(self::DEFAULT_THEME) . '/views',
            ];

        return array_values(array_unique(array_filter($paths, 'is_dir')));
    }
}
