<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Application\Rules;

use Illuminate\Validation\Rule;

final class RoleValidationRules
{
    public static function create(): array
    {
        return self::rules();
    }

    public static function update(string $roleId): array
    {
        return self::rules($roleId);
    }

    private static function rules(?string $roleId = null): array
    {
        $guard = auth()->getDefaultDriver();
        $name = Rule::unique(config('permission.table_names.roles', 'roles'), 'name')->where('guard_name', $guard);
        if ($roleId !== null) {
            $name->ignore($roleId);
        }

        return [
            'name' => ['required', 'string', 'between:2,100', $name],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', 'string', 'distinct', Rule::exists(config('permission.table_names.permissions', 'permissions'), 'name')->where('guard_name', $guard)],
        ];
    }
}
