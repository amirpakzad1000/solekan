<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Presentation\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Studiobarg\Settings\Infrastructure\Persistence\Models\SettingModel;

/**
 * Fail-closed authorization policy for managing Settings.
 * Regular admins with `manage settings` can edit standard settings, while
 * `raw_html_keys` modifications are restricted to super-admin roles.
 */
final class SettingsPolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        return $this->canManageSettings($user);
    }

    public function view(Authenticatable $user, ?SettingModel $setting = null): bool
    {
        return $this->canManageSettings($user);
    }

    public function update(Authenticatable $user, ?SettingModel $setting = null): bool
    {
        if (! $this->canManageSettings($user)) {
            return false;
        }

        if ($setting !== null && $this->isRawHtmlKey((string) $setting->key)) {
            return $this->updateRawHtml($user);
        }

        return true;
    }

    public function updateRawHtml(Authenticatable $user): bool
    {
        foreach ((array) config('settings.permissions.raw_html', []) as $permission) {
            if (Gate::forUser($user)->allows($permission)) {
                return true;
            }
        }

        return $this->isSuperAdmin($user);
    }

    private function isSuperAdmin(Authenticatable $user): bool
    {
        if (! method_exists($user, 'hasRole')) {
            return false;
        }

        foreach ($this->superAdminRoles() as $role) {
            try {
                if ($user->hasRole($role)) {
                    return true;
                }
            } catch (\Throwable) {
                // Fail-closed when role does not exist or guard mismatches
            }
        }

        return false;
    }

    private function canManageSettings(Authenticatable $user): bool
    {
        if ($this->isSuperAdmin($user)) {
            return true;
        }

        $permissions = (array) config('settings.permissions.manage', ['manage settings', 'manage-settings']);

        foreach ($permissions as $permission) {
            if (! is_string($permission) || $permission === '') {
                continue;
            }

            try {
                if (Gate::forUser($user)->allows($permission) || (method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo($permission))) {
                    return true;
                }
            } catch (\Throwable) {
                // Fail-closed when permission does not exist or guard mismatches
            }
        }

        return false;
    }

    private function isRawHtmlKey(string $key): bool
    {
        $rawHtmlKeys = (array) config('settings.raw_html_keys', []);

        return in_array($key, $rawHtmlKeys, true);
    }

    /**
     * @return list<string>
     */
    private function superAdminRoles(): array
    {
        $roles = (array) config('settings.super_admin_roles', ['super admin', 'super-admin']);

        $singleRole = config('settings.super_admin_role');
        if (is_string($singleRole) && $singleRole !== '') {
            $roles[] = $singleRole;
        }

        $rolePermissionSuperAdmin = config('role-permission.super_admin_role');
        if (is_string($rolePermissionSuperAdmin) && $rolePermissionSuperAdmin !== '') {
            $roles[] = $rolePermissionSuperAdmin;
        }

        return array_values(array_unique(array_filter(array_map('strval', $roles))));
    }
}
