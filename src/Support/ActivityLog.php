<?php

namespace crudPackage\Support;

use crudPackage\Library\Theme\ThemeManager;
use crudPackage\Models\Crud;
use crudPackage\Models\CrudItem;
use crudPackage\Models\DataTranslate;
use crudPackage\Models\Language;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

class ActivityLog
{
    public static function events(): array
    {
        return config('crudPanel.logs.events', []);
    }

    public static function label(?string $event): string
    {
        return config('crudPanel.logs.events.' . $event . '.label', $event ?? '—');
    }

    public static function tone(?string $event): string
    {
        return config('crudPanel.logs.events.' . $event . '.tone', 'neutral');
    }

    public static function mark(?string $event): string
    {
        return config('crudPanel.logs.events.' . $event . '.mark', 'muted');
    }

    public static function updated(?string $event): bool
    {
        return $event === config('crudPanel.logs.updated');
    }

    public static function deleted(?string $event): bool
    {
        return $event === config('crudPanel.logs.deleted');
    }

    public static function rows(Activity $activity): array
    {
        $properties = $activity->properties?->toArray() ?? [];
        $before     = static::before($properties) ?? [];
        $after      = static::after($properties) ?? [];
        $columns    = static::columns($activity->log_name);
        $rows       = [];

        foreach (array_unique(array_merge(array_keys($after), array_keys($before))) as $key)
        {
            if (in_array($key, config('crudPanel.logs.skipped', []), true))
            {
                continue;
            }

            $column = $columns[$key] ?? static::configured($activity->log_name, $key);
            $both   = array_key_exists($key, $before) && array_key_exists($key, $after);

            $rows[$key] =
                [
                    'label'   => static::field($activity->log_name, $key),
                    'old'     => array_key_exists($key, $before) ? static::value($key, $before[$key], $column) : null,
                    'new'     => array_key_exists($key, $after) ? static::value($key, $after[$key], $column) : null,
                    'changed' => $both && static::attributes([$key => $before[$key]]) !== static::attributes([$key => $after[$key]]),
                ];
        }

        return $rows;
    }

    public static function link(Activity $activity): ?string
    {
        if (static::deleted($activity->description) || blank($activity->subject_id) || blank($activity->log_name))
        {
            return null;
        }

        $slug  = Crud::where('table_name', static::normalize($activity->log_name))->value('slug');
        $route = $slug . '.show';

        if (! $slug || ! Route::has($route) || ! Permissions::allows($route) || ! $activity->subject)
        {
            return null;
        }

        return route($route, $activity->subject_id);
    }

    protected static function value(string $key, $value, ?CrudItem $column): array
    {
        if (static::isHidden($key))
        {
            return ['type' => 'text', 'text' => '••••••••'];
        }

        $decoded = is_string($value) && (in_array($column?->form_type_id, [1, 6], true) || Str::startsWith(ltrim($value), ['[', '{'])) ? json_decode($value, true) ?? $value : $value;

        if ($column?->form_type_id == 9 && is_string($decoded))
        {
            $decoded = trim(html_entity_decode(strip_tags(preg_replace('/<\/p>|<br\s*\/?>/i', "$0\n", $decoded))));
        }

        if (blank($decoded))
        {
            return ['type' => 'empty'];
        }

        if ($column && filled($labels = FieldValue::labels($column, $decoded)))
        {
            return is_array($decoded) ? ['type' => 'list', 'items' => array_map('strval', $labels)] : ['type' => 'text', 'text' => (string) $labels[0]];
        }

        if ($column && is_string($decoded) && $format = FieldValue::dateFormat($column))
        {
            try
            {
                return ['type' => 'text', 'text' => Carbon::parse($decoded)->format($format)];
            }
            catch (\Exception $e)
            {
                return ['type' => 'text', 'text' => $decoded];
            }
        }

        if ($column?->form_type_id == 15)
        {
            $details = json_decode((string) $column->detail, true) ?? [];

            return ['type' => 'state', 'on' => $decoded == 1, 'text' => $decoded == 1 ? ($details['on'] ?? 'Aktif') : ($details['off'] ?? 'Pasif')];
        }

        if ($column?->form_type_id == 6)
        {
            return ['type' => 'images', 'items' => array_map('uploadUrl', is_array($decoded) ? array_values($decoded) : [$decoded])];
        }

        if (is_array($decoded) && array_is_list($decoded) && collect($decoded)->every(fn ($item) => is_scalar($item) || (is_array($item) && collect($item)->every(fn ($cell) => is_scalar($cell) || $cell === null))))
        {
            return ['type' => 'list', 'items' => array_map(fn ($item) => is_array($item) ? implode(' · ', $column?->form_type_id == 17 || array_is_list($item) ? array_filter(array_map('strval', $item), 'strlen') : static::pairs($item)) : (string) $item, $decoded)];
        }

        if (is_array($decoded) && ! array_is_list($decoded) && collect($decoded)->every(fn ($item) => is_scalar($item) || $item === null))
        {
            return ['type' => 'list', 'items' => static::pairs($decoded)];
        }

        return ['type' => 'text', 'text' => static::plain($decoded)];
    }

    protected static function pairs(array $values): array
    {
        return collect($values)->map(fn ($item, $name) => static::field(null, (string) $name) . ': ' . static::text(static::value((string) $name, $item, static::configured(null, (string) $name))))->values()->all();
    }

    protected static function text(array $value): string
    {
        return match ($value['type'])
        {
            'empty' => '—',
            'list'  => implode(', ', $value['items']),
            default => $value['text'] ?? '—',
        };
    }

    protected static function configured(?string $table, string $key): ?CrudItem
    {
        $values = once(fn () => config('crudPanel.logs.values', [])
            + ['settings.theme' => ['items' => collect(ThemeManager::all())->mapWithKeys(fn ($theme) => [$theme['name'] => $theme['title']])->all()]]
            + ['mail_templates.key' => ['items' => collect(config('crudPanel.mail_templates', []))->map(fn ($template) => $template['title'])->all()]]
            + collect(ThemeManager::settingFields())->mapWithKeys(fn ($label, $name) => ['settings.' . $name => 'image'])->all());

        $entry = $values[static::normalize((string) $table) . '.' . $key] ?? $values[$key] ?? null;

        if ($entry === null)
        {
            return null;
        }

        $type  = is_string($entry) ? ['state' => 15, 'image' => 6, 'editor' => 9][$entry] : (isset($entry['model']) ? 12 : (isset($entry['items']) ? 8 : 15));
        $entry = is_string($entry) ? ($entry === 'state' ? ['on' => 'Evet', 'off' => 'Hayır'] : []) : $entry;

        return (new CrudItem)->forceFill(
            [
                'column_name'  => $key,
                'form_type_id' => $type,
                'relationship' => isset($entry['model']) ? 1 : 0,
                'detail'       => json_encode(isset($entry['model']) ? ['type' => 'belongsTo', 'show_column' => 'title'] + $entry : $entry),
            ]
        );
    }

    protected static function columns(?string $table): array
    {
        $columns = once(fn () => Crud::query()
            ->with('items:id,crud_id,column_name,form_type_id,detail,relationship')
            ->get(['id', 'table_name'])
            ->mapWithKeys(fn (Crud $crud) => [static::normalize($crud->table_name) => $crud->items->keyBy('column_name')->all()])
            ->all());

        return $columns[static::normalize((string) $table)] ?? [];
    }

    public static function field(?string $table, string $key): string
    {
        $labels = once(fn () => Crud::query()
            ->with('items:id,crud_id,title,column_name')
            ->get(['id', 'table_name'])
            ->mapWithKeys(fn (Crud $crud) => [static::normalize($crud->table_name) => $crud->items->pluck('title', 'column_name')->all()])
            ->all());

        $label = $labels[static::normalize((string) $table)][$key] ?? null;

        if (filled($label) && $label !== $key)
        {
            return $label;
        }

        $fields = once(fn () => ThemeManager::labels() + config('crudPanel.logs.fields', []) + collect(ThemeManager::settingFields())->mapWithKeys(fn ($label, $name) => ['settings.' . $name => $label])->all());

        return $fields[static::normalize((string) $table) . '.' . $key] ?? $fields[$key] ?? Str::ucfirst(str_replace('_', ' ', $key));
    }

    public static function table(?string $name): string
    {
        if ($name === null)
        {
            return '—';
        }

        $titles = once(fn () => Crud::query()
            ->get(['title', 'table_name'])
            ->mapWithKeys(fn (Crud $crud) => [static::normalize($crud->table_name) => $crud->title])
            ->all());

        return $titles[static::normalize($name)] ?? config('crudPanel.logs.tables.' . $name, Str::headline($name));
    }

    public static function tables($query = null): array
    {
        return ($query ?? Activity::query())
            ->distinct()
            ->orderBy('log_name')
            ->pluck('log_name')
            ->filter()
            ->mapWithKeys(fn ($name) => [$name => static::table($name)])
            ->all();
    }

    public static function subject(Activity $activity, bool $fallback = true): ?string
    {
        $properties = $activity->properties?->toArray() ?? [];
        $values     = static::after($properties) ?? static::before($properties) ?? [];

        if ($activity->subject_type === DataTranslate::class && isset($values['model'], $values['locale']))
        {
            return static::translation($values);
        }

        return static::title($values) ?? ($fallback ? static::table($activity->log_name) . ' #' . ($activity->subject_id ?? '—') : null);
    }

    protected static function title(array $values): ?string
    {
        foreach (['title', 'name', 'name_surname', 'label', 'email', 'key'] as $field)
        {
            if (filled($values[$field] ?? null) && is_scalar($values[$field]))
            {
                return (string) $values[$field];
            }
        }

        return null;
    }

    protected static function translation(array $values): string
    {
        $model    = $values['model'];
        $known    = class_exists($model) && is_subclass_of($model, Model::class);
        $record   = $known ? $model::find($values['foreign_key'] ?? null) : null;
        $language = once(fn () => Language::orderByDesc('id')->pluck('title', 'code')->all())[$values['locale']] ?? Str::upper($values['locale']);

        $table = $known ? (new $model)->getTable() : null;
        $title = $record ? static::title($record->getAttributes()) : null;
        $title = $title ?? ($table ? static::table($table) : class_basename($model)) . ' #' . ($values['foreign_key'] ?? '—');

        if (filled($values['column_name'] ?? null))
        {
            $title .= ' · ' . static::field($table, $values['column_name']);
        }

        return $title . ' · ' . $language;
    }

    public static function before(array $properties): ?array
    {
        return $properties['old'] ?? null;
    }

    public static function after(array $properties): ?array
    {
        return $properties['new'] ?? $properties['attributes'] ?? null;
    }

    public static function isHidden(string $key): bool
    {
        return Str::is(config('crudPanel.logs.hidden', []), $key);
    }

    public static function attributes(?array $values): array
    {
        $clean = [];

        foreach ((array) $values as $key => $value)
        {
            if (in_array($key, config('crudPanel.logs.skipped', []), true))
            {
                continue;
            }

            $clean[$key] = static::isHidden($key) ? '••••••••' : static::plain($value);
        }

        return $clean;
    }

    public static function changes(?array $old, ?array $new): array
    {
        $before = static::attributes($old);
        $after  = static::attributes($new);
        $diff   = [];

        foreach ($after as $key => $value)
        {
            if (! array_key_exists($key, $before) || $before[$key] === $value)
            {
                continue;
            }

            $diff[$key] = [
                'old' => $before[$key],
                'new' => $value,
            ];
        }

        return $diff;
    }

    protected static function normalize(string $table): string
    {
        return str_replace('-', '_', $table);
    }

    protected static function plain($value): string
    {
        if (is_array($value) || is_object($value))
        {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        }

        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}/', $value))
        {
            return Carbon::parse($value)->format('d.m.Y H:i:s');
        }

        if (is_bool($value))
        {
            return $value ? '1' : '0';
        }

        return (string) ($value ?? '—');
    }
}
