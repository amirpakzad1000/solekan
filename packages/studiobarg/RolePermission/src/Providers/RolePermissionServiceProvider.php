<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Providers;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface;
use Studiobarg\RolePermission\Domain\Contracts\PermissionRepositoryInterface;
use Studiobarg\RolePermission\Domain\Contracts\RolePermissionCacheRepositoryInterface;
use Studiobarg\RolePermission\Domain\Contracts\RoleRepositoryInterface;
use Studiobarg\RolePermission\Domain\Entities\Permission;
use Studiobarg\RolePermission\Infrastructure\Persistence\Mappers\PermissionMapper;
use Studiobarg\RolePermission\Infrastructure\Persistence\Mappers\RoleMapper;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\PermissionModel;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\RoleModel;
use Studiobarg\RolePermission\Infrastructure\Persistence\Repositories\EloquentPermissionRepository;
use Studiobarg\RolePermission\Infrastructure\Persistence\Repositories\EloquentRoleRepository;
use Studiobarg\RolePermission\Infrastructure\Persistence\Repositories\RolePermissionCacheRepository;
use Studiobarg\RolePermission\Infrastructure\Providers\RolePermissionEventServiceProvider;
use Studiobarg\RolePermission\Infrastructure\Services\CachePermissionService;
use Studiobarg\RolePermission\Infrastructure\Services\ConfigPermissionRegistry;
use Studiobarg\RolePermission\Infrastructure\Services\ContextAwareCacheService;
use Studiobarg\RolePermission\Presentation\Policies\RolePermissionPolicy;

class RolePermissionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->registerConfig();
        $this->registerBindings();
        $this->registerAliases();
        $this->registerProviders();
    }

    public function boot(): void
    {
        $this->registerPublishables();
        $this->registerRoutes();
        $this->registerResources();
        $this->registerPolicies();
        $this->registerSuperAdminBypass();
        $this->registerOptionalIntegrations();
    }

    private function registerConfig(): void
    {
        $configDir = __DIR__ . '/../Config';
        if (file_exists($configDir . '/role-permission.php')) {
            $this->mergeConfigFrom($configDir . '/role-permission.php', 'role-permission');
        }
        if (config('role-permission.use_uuid_models', false)) {
            $this->mergeConfigFrom($configDir . '/permission.php', 'permission');
            // Opt-in only: the package's migrations and repositories use string UUID IDs.
            $this->app['config']->set('permission.models.role', RoleModel::class);
            $this->app['config']->set('permission.models.permission', PermissionModel::class);
        }
        if (file_exists($configDir . '/permissions.php')) {
            $this->mergeConfigFrom($configDir . '/permissions.php', 'permissions');
        }
        if (file_exists($configDir . '/roles.php')) {
            $this->mergeConfigFrom($configDir . '/roles.php', 'roles');
        }
    }

    private function registerBindings(): void
    {
        $this->app->singleton(RoleMapper::class);
        $this->app->singleton(PermissionMapper::class);

        $this->app->bind(RoleRepositoryInterface::class, EloquentRoleRepository::class);
        $this->app->bind(PermissionRepositoryInterface::class, EloquentPermissionRepository::class);

        $this->app->singleton(PermissionRegistryInterface::class, function ($app) {
            return new ConfigPermissionRegistry(
                defaultGuard: (string) config('role-permission.guard_name', 'web'),
                defaultPermissions: (array) config('role-permission.default_permissions', []),
                configuredPermissions: (array) config('role-permission.permissions', []),
                groups: (array) config('role-permission.groups', [])
            );
        });

        $this->app->singleton(RolePermissionCacheRepositoryInterface::class, RolePermissionCacheRepository::class);
        $this->app->singleton(CachePermissionService::class);
        $this->app->singleton(ContextAwareCacheService::class);
    }

    private function registerProviders(): void
    {
        $this->app->register(RolePermissionEventServiceProvider::class);
    }

    private function registerAliases(): void
    {
        if (!class_exists('Studiobarg\RolePermission\Infrastructure\Persistence\Eloquent\Models\RoleModel')) {
            class_alias(RoleModel::class, 'Studiobarg\RolePermission\Infrastructure\Persistence\Eloquent\Models\RoleModel');
        }
        if (!class_exists('Studiobarg\RolePermission\Infrastructure\Persistence\Eloquent\Models\PermissionModel')) {
            class_alias(PermissionModel::class, 'Studiobarg\RolePermission\Infrastructure\Persistence\Eloquent\Models\PermissionModel');
        }
        if (!class_exists('Studiobarg\RolePermission\Infrastructure\Providers\RolePermissionServiceProvider')) {
            class_alias(self::class, 'Studiobarg\RolePermission\Infrastructure\Providers\RolePermissionServiceProvider');
        }
        if (!interface_exists('Studiobarg\RolePermission\Domain\Repositories\RoleRepositoryInterface')) {
            class_alias(RoleRepositoryInterface::class, 'Studiobarg\RolePermission\Domain\Repositories\RoleRepositoryInterface');
        }
    }

    private function registerPublishables(): void
    {
        if (!$this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__ . '/../Config/role-permission.php' => config_path('role-permission.php'),
            __DIR__ . '/../Config/permission.php'      => config_path('permission.php'),
        ], 'role-permission-config');

        $this->publishes([
            __DIR__ . '/../Infrastructure/Database/Migrations' => database_path('migrations'),
        ], 'role-permission-migrations');

        $this->publishes([
            __DIR__ . '/../Presentation/Resources/Views' => resource_path('views/vendor/role-permission'),
        ], 'role-permission-views');

        $this->publishes([
            __DIR__ . '/../Presentation/Resources/Lang' => lang_path('vendor/role-permission'),
        ], 'role-permission-lang');
    }

    private function registerRoutes(): void
    {
        if (!config('role-permission.routes_enabled', false)) {
            return;
        }
        $middleware = (array) config('role-permission.admin_middleware', ['web', 'auth']);

        Route::middleware($middleware)
            ->group(fn () => $this->loadRoutesFrom(__DIR__ . '/../Presentation/Http/Routes/web.php'));
    }

    private function registerResources(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../Presentation/Resources/Views', 'RolePermissions');
        if (config('role-permission.load_migrations', false)) {
            $this->loadMigrationsFrom(__DIR__ . '/../Infrastructure/Database/Migrations');
        }

        $langPath = __DIR__ . '/../Presentation/Resources/Lang';
        if (is_dir($langPath)) {
            $this->loadTranslationsFrom($langPath, 'RolePermission');
        }
    }

    private function registerPolicies(): void
    {
        Gate::policy(RoleModel::class, RolePermissionPolicy::class);
    }

    private function registerSuperAdminBypass(): void
    {
        if (!config('role-permission.super_admin_bypass', false)) {
            return;
        }

        Gate::before(static function (?Authenticatable $user, string $ability): ?bool {
            if (!$user || !method_exists($user, 'hasRole')) {
                return null;
            }

            $superAdminRole = (string) config('role-permission.super_admin_role', 'super admin');

            try {
                if ($user->hasRole($superAdminRole)) {
                    return true;
                }
            } catch (\Throwable) {
                return null;
            }

            return null;
        });
    }

    private function registerOptionalIntegrations(): void
    {
        if (
            config('role-permission.routes_enabled', false)
            && interface_exists(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)
            && class_exists(\Studiobarg\Common\Application\DTO\SidebarMenuItemDto::class)
            && $this->app->bound(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)
        ) {
            $managePermission = (string) config(
                'role-permission.permissions_manage_permission',
                Permission::PERMISSION_MANAGE_ROLE_PERMISSION
            );

            $this->app->make(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)->register(
                new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                    key: 'role-permissions',
                    title: 'نقش‌های کاربری',
                    icon: 'micon dw dw-shield1',
                    permission: [$managePermission, 'manage-role-permissions'],
                    order: 100,
                    children: [
                        new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                            key: 'role-permissions.index',
                            title: 'مشاهده نقش ها و مجوز ها',
                            route: 'role-permissions.index',
                            permission: [$managePermission, 'manage-role-permissions']
                        ),
                    ]
                )
            );
        }
    }
}
