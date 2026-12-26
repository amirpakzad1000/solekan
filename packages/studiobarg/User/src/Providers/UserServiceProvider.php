<?php

declare(strict_types=1);

namespace Studiobarg\User\Providers;

use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Studiobarg\User\Application\Contracts\AuthManagerInterface;
use Studiobarg\User\Application\Contracts\ClockInterface;
use Studiobarg\User\Application\Contracts\EventDispatcherInterface;
use Studiobarg\User\Application\Contracts\FrameworkAuthEventDispatcherInterface;
use Studiobarg\User\Application\Contracts\IdGeneratorInterface;
use Studiobarg\User\Application\Contracts\OtpAuthServiceInterface;
use Studiobarg\User\Application\Contracts\PasswordResetBrokerInterface;
use Studiobarg\User\Application\Contracts\TransactionManagerInterface;
use Studiobarg\User\Application\Contracts\UserLoginServiceInterface;
use Studiobarg\User\Application\Contracts\UserRegistrationServiceInterface;
use Studiobarg\User\Application\Handlers\CommandHandlers\LoginUserHandler;
use Studiobarg\User\Application\Handlers\CommandHandlers\RegisterUserHandler;
use Studiobarg\User\Application\Handlers\CreateUserHandler;
use Studiobarg\User\Application\Services\LoginWithOtpService;
use Studiobarg\User\Application\Services\LoginWithUsernameEmailMobileService;
use Studiobarg\User\Application\Services\RegisterUserWithEmailService;
use Studiobarg\User\Application\Services\RegisterUserWithMobileService;
use Studiobarg\User\Application\Services\RegisterUserWithUsernameService;
use Studiobarg\User\Application\Services\ResetPasswordWithOtpService;
use Studiobarg\User\Application\Services\SendOtpForLoginService;
use Studiobarg\User\Application\Services\SendOtpForPasswordResetService;
use Studiobarg\User\Application\Services\SendOtpForRegisterService;
use Studiobarg\User\Application\Services\VerifyOtpService;
use Studiobarg\User\Domain\Contracts\UserRepositoryInterface;
use Studiobarg\User\Domain\Events\AccountLocked;
use Studiobarg\User\Domain\Events\LoginAttempted;
use Studiobarg\User\Domain\Events\LoginFailed;
use Studiobarg\User\Domain\Events\UserRegistered;
use Studiobarg\User\Domain\Events\UserStatusChanged;
use Studiobarg\User\Domain\Ports\OtpSenderPortInterface;
use Studiobarg\User\Domain\Ports\UserNotificationPortInterface;
use Studiobarg\User\Domain\Services\OtpGeneratorInterface;
use Studiobarg\User\Domain\Services\PasswordHasherInterface;
use Studiobarg\User\Domain\Services\RateLimiterInterface;
use Studiobarg\User\Infrastructure\Adapters\LaravelUserNotificationAdapter;
use Studiobarg\User\Infrastructure\Adapters\LogOtpSenderAdapter;
use Studiobarg\User\Infrastructure\Adapters\NotificationOtpSenderAdapter;
use Studiobarg\User\Infrastructure\Events\EnforceUserStatusSecurityListener;
use Studiobarg\User\Infrastructure\Events\HandleAccountLockedListener;
use Studiobarg\User\Infrastructure\Events\HandleLoginFailedListener;
use Studiobarg\User\Infrastructure\Events\LogUserActivityListener;
use Studiobarg\User\Infrastructure\Persistence\Mappers\UserMapper;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Studiobarg\User\Infrastructure\Persistence\Repositories\EloquentUserRepository;
use Studiobarg\User\Infrastructure\Services\AuthService;
use Studiobarg\User\Infrastructure\Services\BcryptPasswordHasher;
use Studiobarg\User\Infrastructure\Services\LaravelAuthManager;
use Studiobarg\User\Infrastructure\Services\LaravelEventDispatcher;
use Studiobarg\User\Infrastructure\Services\LaravelFrameworkAuthEventDispatcher;
use Studiobarg\User\Infrastructure\Services\LaravelPasswordResetBroker;
use Studiobarg\User\Infrastructure\Services\LaravelTransactionManager;
use Studiobarg\User\Infrastructure\Services\LoginService;
use Studiobarg\User\Infrastructure\Services\OtpAuthService;
use Studiobarg\User\Infrastructure\Services\RandomOtpGenerator;
use Studiobarg\User\Infrastructure\Services\RedisRateLimiter;
use Studiobarg\User\Infrastructure\Services\RegisterUserService;
use Studiobarg\User\Infrastructure\Services\SystemClock;
use Studiobarg\User\Infrastructure\Services\UlidGenerator;
use Studiobarg\User\Presentation\Policies\UserPolicy;

class UserServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->registerConfig();
        $this->registerBindings();
        $this->registerApplicationServices();
        $this->registerAliases();
    }

    public function boot(Router $router): void
    {
        $this->registerPublishables();
        $this->registerRoutes();
        $this->registerResources();
        $this->registerAuth();
        $this->registerEventListeners();
        $this->registerOptionalIntegrations();
    }

    private function registerAliases(): void
    {
        if (!class_exists('Studiobarg\User\Infrastructure\Persistence\Models\User')) {
            class_alias(UserModel::class, 'Studiobarg\User\Infrastructure\Persistence\Models\User');
        }

        if (!class_exists('Studiobarg\User\Infrastructure\Repositories\UserRepository')) {
            class_alias(EloquentUserRepository::class, 'Studiobarg\User\Infrastructure\Repositories\UserRepository');
        }

        if (!class_exists('Studiobarg\User\Infrastructure\Providers\UserServiceProvider')) {
            class_alias(self::class, 'Studiobarg\User\Infrastructure\Providers\UserServiceProvider');
        }
    }

    private function registerConfig(): void
    {
        $userConfig = __DIR__ . '/../config/user.php';
        if (file_exists($userConfig)) {
            $this->mergeConfigFrom($userConfig, 'user');
        }

        $smsConfig = __DIR__ . '/../Infrastructure/Config/sms.php';
        if (file_exists($smsConfig)) {
            $this->mergeConfigFrom($smsConfig, 'sms');
        }

        $cacheConfig = __DIR__ . '/../config/cache.php';
        if (file_exists($cacheConfig)) {
            $this->mergeConfigFrom($cacheConfig, 'user.cache');
        }

        $rateLimitConfig = __DIR__ . '/../config/rate-limiting.php';
        if (file_exists($rateLimitConfig)) {
            $this->mergeConfigFrom($rateLimitConfig, 'user.rate_limiting');
        }
    }

    private function registerBindings(): void
    {
        // Hexagonal Output Ports
        $this->app->singletonIf(OtpSenderPortInterface::class, function ($app) {
            if (
                interface_exists(\Studiobarg\Notification\Domain\Contracts\SmsServiceInterface::class)
                && $app->bound(\Studiobarg\Notification\Domain\Contracts\SmsServiceInterface::class)
            ) {
                return new NotificationOtpSenderAdapter(
                    $app->make(\Studiobarg\Notification\Domain\Contracts\SmsServiceInterface::class)
                );
            }

            return new LogOtpSenderAdapter();
        });

        $this->app->singletonIf(UserNotificationPortInterface::class, LaravelUserNotificationAdapter::class);

        // Application Layer Contracts
        $this->app->singleton(EventDispatcherInterface::class, LaravelEventDispatcher::class);
        $this->app->singleton(TransactionManagerInterface::class, LaravelTransactionManager::class);
        $this->app->singleton(AuthManagerInterface::class, LaravelAuthManager::class);
        $this->app->singleton(ClockInterface::class, SystemClock::class);
        $this->app->singleton(IdGeneratorInterface::class, UlidGenerator::class);
        $this->app->singleton(FrameworkAuthEventDispatcherInterface::class, LaravelFrameworkAuthEventDispatcher::class);
        $this->app->singleton(PasswordResetBrokerInterface::class, LaravelPasswordResetBroker::class);

        // Core Port Interfaces for Application Services
        $this->app->singleton(OtpAuthServiceInterface::class, OtpAuthService::class);
        $this->app->singleton(UserLoginServiceInterface::class, LoginService::class);
        $this->app->singleton(UserRegistrationServiceInterface::class, RegisterUserService::class);

        // Domain Layer Contracts
        $this->app->singleton(UserMapper::class);
        $this->app->bind(UserRepositoryInterface::class, EloquentUserRepository::class);
        $this->app->bind(CreateUserHandler::class);
        $this->app->bind(RegisterUserHandler::class);
        $this->app->bind(LoginUserHandler::class);

        $this->app->singleton(PasswordHasherInterface::class, BcryptPasswordHasher::class);
        $this->app->singleton(OtpGeneratorInterface::class, RandomOtpGenerator::class);
        $this->app->singleton(RateLimiterInterface::class, RedisRateLimiter::class);

        // Infrastructure Services
        $this->app->singleton(AuthService::class);
        $this->app->singleton(LoginService::class);
        $this->app->singleton(OtpAuthService::class);
        $this->app->singleton(RegisterUserService::class);
    }

    private function registerApplicationServices(): void
    {
        $this->app->bind(SendOtpForLoginService::class);
        $this->app->bind(SendOtpForRegisterService::class);
        $this->app->bind(SendOtpForPasswordResetService::class);
        $this->app->bind(VerifyOtpService::class);
        $this->app->bind(LoginWithUsernameEmailMobileService::class);
        $this->app->bind(LoginWithOtpService::class);
        $this->app->bind(RegisterUserWithMobileService::class);
        $this->app->bind(RegisterUserWithEmailService::class);
        $this->app->bind(RegisterUserWithUsernameService::class);
        $this->app->bind(ResetPasswordWithOtpService::class);
    }

    private function registerPublishables(): void
    {
        if (!$this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__ . '/../config/user.php' => config_path('user.php'),
        ], 'user-config');

        $this->publishes([
            __DIR__ . '/../Infrastructure/Database/Migrations' => database_path('migrations'),
        ], 'user-migrations');

        $this->publishes([
            __DIR__ . '/../Presentation/Resources/Views' => resource_path('views/vendor/user'),
        ], 'user-views');

        $langPath = is_dir(__DIR__ . '/../Presentation/Resources/Lang')
            ? __DIR__ . '/../Presentation/Resources/Lang'
            : __DIR__ . '/../Presentation/lang';

        $this->publishes([
            $langPath => lang_path('vendor/user'),
        ], 'user-lang');
    }

    private function registerRoutes(): void
    {
        if (config('user.routes.web', false)) {
            $file = config('user.legacy_web_routes', false) ? 'web.php' : 'standalone.php';
            $this->loadRoutesFrom(__DIR__ . '/../Presentation/Http/Routes/' . $file);
        }

        if (config('user.routes.admin', false)) {
            $this->loadRoutesFrom(__DIR__ . '/../Presentation/Http/Routes/admin.php');
        }

        if (config('user.routes.api', false)) {
            Route::prefix('api')->middleware('api')
                ->group(fn () => $this->loadRoutesFrom(__DIR__ . '/../Presentation/Http/Routes/api.php'));
        }
    }

    private function registerResources(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../Presentation/Resources/Views', 'User');

        // Old optional profile/admin views are compiled by view:cache even with routes disabled.
        // Register fallbacks only when no host component exists; StudioBarg keeps its own components.
        if (!config('user.legacy_web_routes', false)) {
            foreach (['input', 'text-input', 'input-label', 'input-error', 'primary-button', 'validation-error'] as $name) {
                if (isset(Blade::getClassComponentAliases()[$name])
                    || view()->exists('components.' . $name)
                    || class_exists('App\\View\\Components\\' . Str::studly($name))) {
                    continue;
                }

                Blade::component('User::components.' . $name, $name);
            }
        }
        if (config('user.load_migrations', false)) {
            $this->loadMigrationsFrom(__DIR__ . '/../Infrastructure/Database/Migrations');
        }

        $langPath = is_dir(__DIR__ . '/../Presentation/Resources/Lang')
            ? __DIR__ . '/../Presentation/Resources/Lang'
            : __DIR__ . '/../Presentation/lang';

        if (is_dir($langPath)) {
            $this->loadTranslationsFrom($langPath, 'User');
        }
    }

    private function registerAuth(): void
    {
        Gate::policy(UserModel::class, UserPolicy::class);

        if (class_exists('Studiobarg\User\Infrastructure\Persistence\Models\User')) {
            Gate::policy('Studiobarg\User\Infrastructure\Persistence\Models\User', UserPolicy::class);
        }
    }

    private function registerEventListeners(): void
    {
        Event::listen(UserRegistered::class, [LogUserActivityListener::class, 'handleUserRegistered']);
        Event::listen(LoginFailed::class, HandleLoginFailedListener::class);
        Event::listen(UserStatusChanged::class, EnforceUserStatusSecurityListener::class);
        Event::listen(AccountLocked::class, HandleAccountLockedListener::class);
        Event::listen(LoginAttempted::class, [LogUserActivityListener::class, 'handleLoginAttempted']);
    }

    private function registerOptionalIntegrations(): void
    {
        if (
            interface_exists(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class)
            && $this->app->bound(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class)
        ) {
            $registry = $this->app->make(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class);
            $registry->registerGroup('users', 'مدیریت کاربران و دسترسی‌ها', 'dw-user1');
            $registry->registerMany([
                (string) config('user.permissions.manage', 'manage users') => ['group' => 'users', 'label' => 'مدیریت کاربران'],
                (string) config('user.permissions.view', 'view users')     => ['group' => 'users', 'label' => 'مشاهده کاربران'],
            ], 'users');
        }

        if (
            interface_exists(\Studiobarg\Dashboard\Domain\Contracts\DashboardMetricRegistryInterface::class)
            && $this->app->bound(\Studiobarg\Dashboard\Domain\Contracts\DashboardMetricRegistryInterface::class)
        ) {
            $this->app->make(\Studiobarg\Dashboard\Domain\Contracts\DashboardMetricRegistryInterface::class)
                ->registerProvider($this->app->make(\Studiobarg\User\Infrastructure\Adapters\UserDashboardMetricProvider::class));
        }

        if (
            config('user.routes.admin', false)
            && interface_exists(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)
            && class_exists(\Studiobarg\Common\Application\DTO\SidebarMenuItemDto::class)
            && $this->app->bound(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)
        ) {
            $provider = new \Studiobarg\User\Infrastructure\Sidebar\UserSidebarMenuProvider();
            $this->app->make(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)
                ->register($provider->getMenuItem());
        }
    }
}
