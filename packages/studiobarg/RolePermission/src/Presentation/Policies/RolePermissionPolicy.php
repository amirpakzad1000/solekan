<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Presentation\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Studiobarg\RolePermission\Domain\Entities\Permission;
use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;
use Studiobarg\RolePermission\Domain\ValueObjects\RoleName;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\RoleModel;
use Studiobarg\RolePermission\Infrastructure\Services\ContextResolver;

/**
 * Role Permission Policy
 *
 * Config-driven & context-aware authorization policy for Role and Permission management.
 */
class RolePermissionPolicy
{
    use HandlesAuthorization;

    private function getContextResolver(): ContextResolver
    {
        return app(ContextResolver::class);
    }

    private function hasAccess(?Authenticatable $user, ?AuthContext $context = null): bool
    {
        if (!$user) {
            return false;
        }

        if ($this->isSuperAdmin($user)) {
            return true;
        }

        $managePermission = (string) config(
            'role-permission.permissions_manage_permission',
            Permission::PERMISSION_MANAGE_ROLE_PERMISSION
        );

        try {
            return Gate::forUser($user)->allows($managePermission);
        } catch (\Throwable) {
            return false;
        }
    }

    private function isSuperAdmin(Authenticatable $user): bool
    {
        $superAdminRole = (string) config('role-permission.super_admin_role', 'super admin');
        $superAdminPermission = (string) config('role-permission.super_admin_permission', Permission::PERMISSION_SUPER_ADMIN);

        if (method_exists($user, 'hasRole')) {
            try {
                if ($user->hasRole($superAdminRole)) {
                    return true;
                }
            } catch (\Throwable) {
            }
        }

        if (method_exists($user, 'hasPermissionTo')) {
            try {
                if ($user->hasPermissionTo($superAdminPermission)) {
                    return true;
                }
            } catch (\Throwable) {
            }
        }

        return false;
    }

    private function isProtectedRole(RoleModel $role): bool
    {
        if (RoleName::fromString($role->name)->isSuperAdmin()) {
            return true;
        }

        $protected = array_map(
            static fn ($r) => strtolower(trim((string) $r)),
            (array) config('role-permission.protected_roles', ['super admin'])
        );

        return in_array(strtolower(trim($role->name)), $protected, true);
    }

    private function resolveContext(): AuthContext
    {
        $request = app(Request::class);

        return $this->getContextResolver()->resolveFromRequest($request);
    }

    public function index(?Authenticatable $user): bool
    {
        return $this->hasAccess($user, $this->resolveContext());
    }

    public function create(?Authenticatable $user): bool
    {
        return $this->hasAccess($user, $this->resolveContext());
    }

    public function edit(?Authenticatable $user, RoleModel $role): bool
    {
        $context = $this->resolveContext();

        if (!$this->hasAccess($user, $context)) {
            return false;
        }

        if ($this->isProtectedRole($role)) {
            return false;
        }

        if ($role->guard_name !== $context->getGuardName()) {
            return $user !== null && $this->isSuperAdmin($user);
        }

        return true;
    }

    public function delete(?Authenticatable $user, RoleModel $role): bool
    {
        $context = $this->resolveContext();

        if (!$this->hasAccess($user, $context)) {
            return false;
        }

        if ($this->isProtectedRole($role)) {
            return false;
        }

        if ($role->guard_name !== $context->getGuardName()) {
            return $user !== null && $this->isSuperAdmin($user);
        }

        return true;
    }
}
