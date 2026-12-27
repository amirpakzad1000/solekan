<?php

declare(strict_types=1);

namespace Studiobarg\Form\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Studiobarg\Form\Application\Listeners\InvalidateFormCacheListener;
use Studiobarg\Form\Domain\Events\FormCreated;
use Studiobarg\Form\Domain\Events\FormUpdated;
use Studiobarg\Form\Domain\Ports\FormCaptchaPortInterface;
use Studiobarg\Form\Domain\Ports\FormEventPublisherInterface;
use Studiobarg\Form\Domain\Ports\FormNotificationPortInterface;
use Studiobarg\Form\Domain\Ports\FormSubmitterResolverInterface;
use Studiobarg\Form\Domain\Repositories\FormCacheRepositoryInterface;
use Studiobarg\Form\Domain\Repositories\FormFieldRepositoryInterface;
use Studiobarg\Form\Domain\Repositories\FormRepositoryInterface;
use Studiobarg\Form\Domain\Repositories\FormSubmissionRepositoryInterface;
use Studiobarg\Form\Infrastructure\Adapters\AuthFormSubmitterResolver;
use Studiobarg\Form\Infrastructure\Adapters\EventingFormEventPublisher;
use Studiobarg\Form\Infrastructure\Adapters\HttpCaptchaAdapter;
use Studiobarg\Form\Infrastructure\Adapters\LaravelFormEventPublisher;
use Studiobarg\Form\Infrastructure\Adapters\LaravelMailFormNotificationAdapter;
use Studiobarg\Form\Infrastructure\Adapters\NotificationModuleFormAdapter;
use Studiobarg\Form\Infrastructure\Adapters\NullCaptchaAdapter;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Repositories\CachedFormRepository;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Repositories\EloquentFormFieldRepository;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Repositories\EloquentFormRepository;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Repositories\EloquentFormSubmissionRepository;
use Studiobarg\Form\Presentation\Policies\FormPolicy;

/**
 * Form Service Provider
 *
 * Registers Hexagonal ports/adapters, repositories, policies, rate limiters,
 * routes, views, translations, migrations, and optional host integrations.
 */
class FormServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $configPath = __DIR__ . '/../../config/form.php';
        if (file_exists($configPath)) {
            $this->mergeConfigFrom($configPath, 'form');
        }

        $this->registerBladeComponents();

        // Repositories
        $this->app->bind(FormRepositoryInterface::class, EloquentFormRepository::class);
        $this->app->bind(FormFieldRepositoryInterface::class, EloquentFormFieldRepository::class);
        $this->app->bind(FormSubmissionRepositoryInterface::class, EloquentFormSubmissionRepository::class);
        $this->app->scoped(FormCacheRepositoryInterface::class, CachedFormRepository::class);

        // Hexagonal Ports -> Adapters
        $this->app->singleton(FormSubmitterResolverInterface::class, AuthFormSubmitterResolver::class);

        $this->app->bind(FormCaptchaPortInterface::class, function ($app) {
            if ((bool) config('form.captcha.enabled', false) && config('form.captcha.driver', 'null') !== 'null') {
                return $app->make(HttpCaptchaAdapter::class);
            }

            return $app->make(NullCaptchaAdapter::class);
        });

        $this->app->bind(FormEventPublisherInterface::class, function ($app) {
            if (
                interface_exists(\Eventing\Contracts\EventBusInterface::class)
                && class_exists(\Eventing\Support\BaseDomainEvent::class)
                && $app->bound(\Eventing\Contracts\EventBusInterface::class)
            ) {
                return $app->make(EventingFormEventPublisher::class);
            }

            return $app->make(LaravelFormEventPublisher::class);
        });

        $this->app->bind(FormNotificationPortInterface::class, function ($app) {
            if (
                class_exists(\Studiobarg\Notification\Providers\NotificationEventServiceProvider::class)
                && class_exists(\Studiobarg\Notification\Infrastructure\Mail\FormSubmissionMail::class)
            ) {
                return $app->make(NotificationModuleFormAdapter::class);
            }

            return $app->make(LaravelMailFormNotificationAdapter::class);
        });

        Gate::policy(EloquentForm::class, FormPolicy::class);

    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../Infrastructure/Database/Migrations');
        $this->loadViewsFrom(__DIR__ . '/../Presentation/Resources/views', 'form');
        $this->loadTranslationsFrom(__DIR__ . '/../Presentation/Resources/Lang', 'form');

        $this->registerPublishables();
        $this->bootRateLimiters();
        if (config('form.admin_routes_enabled', false)) {
            $this->loadRoutesFrom(__DIR__ . '/../Presentation/Routes/admin.php');
        }
        if (config('form.public_routes_enabled', false)) {
            $this->loadRoutesFrom(__DIR__ . '/../Presentation/Routes/standalone.php');
        }
        $this->bootEventListeners();
        $this->bootOptionalIntegrations();
    }

    private function registerPublishables(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__ . '/../../config/form.php' => config_path('form.php'),
        ], 'form-config');

        $this->publishes([
            __DIR__ . '/../Infrastructure/Database/Migrations' => database_path('migrations'),
        ], 'form-migrations');

        $this->publishes([
            __DIR__ . '/../Presentation/Resources/views' => resource_path('views/vendor/form'),
        ], 'form-views');

        $this->publishes([
            __DIR__ . '/../Presentation/Resources/assets' => public_path(config('form.assets_path', 'vendor/form')),
        ], 'form-assets');

        $this->publishes([
            __DIR__ . '/../Presentation/Resources/Lang' => lang_path('vendor/form'),
        ], 'form-translations');
    }

    private function bootRateLimiters(): void
    {
        RateLimiter::for('form-submit', function (Request $request): Limit {
            $max = (int) config('form.rate_limits.submit.max_attempts', 5);
            $decayMinutes = (int) config('form.rate_limits.submit.decay_minutes', 60);
            $slug = (string) ($request->route('slug') ?? 'default');

            return Limit::perMinutes(max(1, $decayMinutes), max(1, $max))
                ->by(($request->ip() ?? '127.0.0.1') . '|' . $slug);
        });
    }

    private function bootEventListeners(): void
    {
        Event::listen(FormCreated::class, InvalidateFormCacheListener::class);
        Event::listen(FormUpdated::class, InvalidateFormCacheListener::class);
    }

    private function bootOptionalIntegrations(): void
    {
        if (
            interface_exists(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class)
            && $this->app->bound(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class)
        ) {
            $registry = $this->app->make(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class);
            $registry->registerGroup('forms', 'مدیریت فرم‌ها', 'dw-file-text');
            $registry->registerMany([
                'manage forms' => ['group' => 'forms', 'label' => 'مدیریت فرم‌ها و ارسال‌ها'],
            ], 'forms');
        }

        if (
            config('form.admin_routes_enabled', false)
            && interface_exists(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)
            && class_exists(\Studiobarg\Common\Application\DTO\SidebarMenuItemDto::class)
            && $this->app->bound(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)
        ) {
            $this->app->make(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)->register(
                new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                    key: 'forms',
                    title: 'فرم‌ها',
                    icon: 'micon dw dw-file-text',
                    permission: ['manage forms', 'manage-forms'],
                    order: 110,
                    children: [
                        new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                            key: 'admin.forms.index',
                            title: 'مشاهده همه فرم ها',
                            route: 'admin.forms.index',
                            permission: ['manage forms', 'manage-forms']
                        ),
                        new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                            key: 'admin.forms.create',
                            title: 'ایجاد فرم جدید',
                            route: 'admin.forms.create',
                            permission: ['manage forms', 'manage-forms']
                        ),
                    ]
                )
            );
        }

        if (
            interface_exists(\Studiobarg\Dashboard\Domain\Contracts\DashboardMetricRegistryInterface::class)
            && class_exists(\Studiobarg\Dashboard\Application\DTO\DashboardMetricDto::class)
            && class_exists(\Studiobarg\Form\Infrastructure\Adapters\FormDashboardMetricProvider::class)
            && $this->app->bound(\Studiobarg\Dashboard\Domain\Contracts\DashboardMetricRegistryInterface::class)
        ) {
            $this->app->make(\Studiobarg\Dashboard\Domain\Contracts\DashboardMetricRegistryInterface::class)
                ->registerProvider($this->app->make(\Studiobarg\Form\Infrastructure\Adapters\FormDashboardMetricProvider::class));
        }
    }

    protected function registerBladeComponents(): void
    {
        Blade::component(
            \Studiobarg\Form\Presentation\View\Components\FormComponent::class,
            'form-form'
        );

        Blade::componentNamespace(
            'Studiobarg\\Form\\Presentation\\View\\Components',
            'form'
        );
    }
}
