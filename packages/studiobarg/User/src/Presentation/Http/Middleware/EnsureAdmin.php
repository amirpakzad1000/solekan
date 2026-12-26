<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ensure Admin Middleware
 *
 * Config-driven admin gate: checks configured admin_roles / super_admin_role
 * (across user & role-permission configs, with safe name normalization) and
 * management permissions without hard-coupling to RolePermission models.
 */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = (string) config('user.guard', 'web');
        $user = Auth::guard($guard)->user() ?? Auth::user();

        if (!$user) {
            abort(403, 'Unauthenticated');
        }

        try {
            if (!self::isAuthorized($user, $guard)) {
                Log::warning('EnsureAdmin: User lacks required admin role or permission, aborting 403', [
                    'user_id' => $user->getAuthIdentifier(),
                ]);
                abort(403, 'Access denied. Admin privileges required.');
            }
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('EnsureAdmin: Authorization check exception', [
                'exception' => get_class($e),
                'message'   => $e->getMessage(),
                'user_id'   => $user->getAuthIdentifier(),
            ]);
            abort(403, 'Access denied. Admin privileges required.');
        }

        return $next($request);
    }

    /**
     * Determine if the given user is authorized for admin/dashboard access.
     */
    public static function isAuthorized(?Authenticatable $user, ?string $guard = null): bool
    {
        if ($user === null) {
            return false;
        }

        $guard ??= (string) config('user.guard', 'web');
        $configuredRoles = array_filter(array_unique(array_merge(
            [(string) config('user.super_admin_role', 'super admin')],
            (array) config('user.admin_roles', ['super admin', 'admin']),
            (array) config('user.panel_roles', [
                'super admin',
                'super-admin',
                'admin',
                'content admin',
                'editor',
                'author',
                'seo manager',
            ]),
            [(string) config('role-permission.super_admin_role', 'super admin')],
            (array) config('role-permission.admin_roles', []),
            (array) config('role-permission.protected_roles', []),
            (array) config('media.admin_roles', []),
            (array) config('media.browse_roles', []),
        )), static fn ($role): bool => is_string($role) && trim($role) !== '');

        $normalizedTargetRoles = array_values(array_unique(array_map(
            static fn (string $role): string => self::normalizeRoleName($role),
            $configuredRoles
        )));

        $roleVariants = [];
        foreach ($configuredRoles as $role) {
            $trimmed = trim($role);
            $normalized = self::normalizeRoleName($trimmed);
            $roleVariants[] = $trimmed;
            $roleVariants[] = $normalized;
            $roleVariants[] = str_replace(' ', '-', $normalized);
            $roleVariants[] = str_replace(' ', '_', $normalized);
        }
        $roleVariants = array_values(array_unique(array_filter($roleVariants)));

        if (method_exists($user, 'hasRole')) {
            foreach ($roleVariants as $candidateRole) {
                if ($user->hasRole($candidateRole, $guard)) {
                    return true;
                }
            }
        }

        if (method_exists($user, 'getRoleNames')) {
            foreach ($user->getRoleNames() as $assignedRole) {
                if (in_array(self::normalizeRoleName((string) $assignedRole), $normalizedTargetRoles, true)) {
                    return true;
                }
            }
        }

        $permissions = array_values(array_unique(array_filter(array_merge([
            (string) config('user.permissions.manage', 'manage users'),
            (string) config('user.permissions.view', 'view users'),
            (string) config('user.permissions.super_admin', 'super admin'),
            (string) config('role-permission.super_admin_permission', 'super admin'),
            (string) config('media.permissions.manage', 'manage media'),
            'access dashboard',
            'view dashboard',
            'manage content',
            'manage articles',
            'manage own post',
            'manage categories',
            'manage tags',
            'manage pages',
            'manage comments',
            'manage portfolios',
            'manage team',
            'view team',
            'services',
            'manage services',
            'view services',
            'manage forms',
            'manage settings',
            'manage seo',
            'manage-seo-monitor',
            'view analytics',
            'upload media',
            'view media',
        ], (array) config('user.panel_permissions', [])))));

        if (method_exists($user, 'can')) {
            foreach ($permissions as $permission) {
                if ($user->can($permission)) {
                    return true;
                }
            }
        }

        // Legacy morph fallback: handle existing DB rows saved under User alias before morph unification
        try {
            $pivotTable = (string) config('permission.table_names.model_has_roles', 'model_has_roles');
            $rolesTable = (string) config('permission.table_names.roles', 'roles');
            $morphKey = (string) config('permission.column_names.model_morph_key', 'model_id');
            $userId = (string) $user->getAuthIdentifier();

            if ($userId !== '' && Schema::hasTable($pivotTable) && Schema::hasTable($rolesTable)) {
                $assignedRoles = DB::table($pivotTable)
                    ->join($rolesTable, "{$rolesTable}.id", '=', "{$pivotTable}.role_id")
                    ->where("{$pivotTable}.{$morphKey}", $userId)
                    ->whereIn("{$pivotTable}.model_type", [
                        'Studiobarg\User\Infrastructure\Persistence\Models\UserModel',
                        'Studiobarg\User\Infrastructure\Persistence\Models\User',
                    ])
                    ->where("{$rolesTable}.guard_name", $guard)
                    ->pluck("{$rolesTable}.name");

                foreach ($assignedRoles as $assignedRole) {
                    if (in_array(self::normalizeRoleName((string) $assignedRole), $normalizedTargetRoles, true)) {
                        return true;
                    }
                }
            }
        } catch (\Throwable) {
            // Permission tables may not exist in standalone contexts without RolePermission
        }

        return false;
    }

    private static function normalizeRoleName(string $role): string
    {
        return strtolower(trim((string) preg_replace('/[\s_-]+/', ' ', $role)));
    }
}
