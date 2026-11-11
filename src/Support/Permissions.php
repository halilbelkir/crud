<?php

namespace crudPackage\Support;

use crudPackage\Models\Crud;
use crudPackage\Models\MenuItem;
use crudPackage\Models\RoleGroup;
use crudPackage\Models\User;
use Illuminate\Support\Str;

class Permissions
{
    public static function allows(string $routeName): bool
    {
        $user = auth()->user();

        if (! $user)
        {
            return false;
        }

        return $user->roleGroup?->id == 1 || $user->hasPermission($routeName);
    }

    public static function authorize(string $routeName): void
    {
        abort_unless(static::allows($routeName), 403);
    }

    public static function requested(?string $routeName): ?array
    {
        if (blank($routeName))
        {
            return null;
        }

        $prefix = Str::before($routeName, '.');
        $module = Crud::where('slug', $prefix)->value('title')
            ?? MenuItem::where('route', $routeName)->orWhere('route', 'like', $prefix . '.%')->value('title');

        return
            [
                'module' => $module ?? Str::headline($prefix),
                'action' => config('crudPanel.logs.fields.' . User::getPermissionTypeFromRoute($routeName)),
            ];
    }

    public static function coverage(?RoleGroup $roleGroup): array
    {
        $columns = ['browse', 'read', 'edit', 'add', 'delete'];
        $cruds   = once(fn () => Crud::where('status', 1)->orderBy('main')->pluck('title', 'id'));
        $menus   = once(fn () => MenuItem::where('special', 1)->orderBy('title')->pluck('title', 'id'));
        $admin   = (int) $roleGroup?->getKey() === 1;
        $roles   = $roleGroup ? ($roleGroup->relationLoaded('roles') ? $roleGroup->roles : $roleGroup->roles()->get()) : collect();

        $modules     = $cruds->count() + $menus->count();
        $permissions = $cruds->count() * count($columns) + $menus->count();

        if ($admin)
        {
            return compact('admin', 'modules', 'permissions') +
                [
                    'grantedModules'     => $modules,
                    'grantedPermissions' => $permissions,
                    'reached'            => $cruds->values()->merge($menus->values())->all(),
                ];
        }

        $crudFlags = $cruds->map(fn ($title, $id) => collect($columns)->filter(fn ($column) => (bool) $roles->firstWhere('crud_id', $id)?->{$column})->count());
        $menuFlags = $menus->map(fn ($title, $id) => (int) (bool) $roles->firstWhere('menu_item_id', $id)?->browse);

        return compact('admin', 'modules', 'permissions') +
            [
                'grantedModules'     => $crudFlags->filter()->count() + $menuFlags->filter()->count(),
                'grantedPermissions' => $crudFlags->sum() + $menuFlags->sum(),
                'reached'            => $cruds->only($crudFlags->filter()->keys())->values()->merge($menus->only($menuFlags->filter()->keys())->values())->all(),
            ];
    }
}
