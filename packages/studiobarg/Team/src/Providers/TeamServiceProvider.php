<?php

declare(strict_types=1);

namespace Studiobarg\Team\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Studiobarg\Team\Domain\Ports\TeamAuthorArticlesPortInterface;
use Studiobarg\Team\Domain\Ports\TeamEventPublisherInterface;
use Studiobarg\Team\Domain\Ports\TeamInquiryPortInterface;
use Studiobarg\Team\Domain\Ports\TeamMediaPortInterface;
use Studiobarg\Team\Domain\Ports\TeamQueryPortInterface;
use Studiobarg\Team\Domain\Ports\TeamSeoPortInterface;
use Studiobarg\Team\Domain\Ports\TeamSlugPortInterface;
use Studiobarg\Team\Domain\Repositories\TeamMemberRepositoryInterface;
use Studiobarg\Team\Domain\Services\TeamCacheManagerInterface;
use Studiobarg\Team\Infrastructure\Adapters\ArticleModuleTeamAuthorArticlesAdapter;
use Studiobarg\Team\Infrastructure\Adapters\EventingTeamEventPublisher;
use Studiobarg\Team\Infrastructure\Adapters\FormModuleTeamInquiryAdapter;
use Studiobarg\Team\Infrastructure\Adapters\FrontTeamQueryAdapter;
use Studiobarg\Team\Infrastructure\Adapters\LaravelTeamEventPublisher;
use Studiobarg\Team\Infrastructure\Adapters\MediaModuleTeamMediaAdapter;
use Studiobarg\Team\Infrastructure\Adapters\NullTeamAuthorArticlesAdapter;
use Studiobarg\Team\Infrastructure\Adapters\NullTeamInquiryAdapter;
use Studiobarg\Team\Infrastructure\Adapters\NullTeamMediaAdapter;
use Studiobarg\Team\Infrastructure\Adapters\NullTeamSeoAdapter;
use Studiobarg\Team\Infrastructure\Adapters\NullTeamSlugAdapter;
use Studiobarg\Team\Infrastructure\Adapters\SeoModuleTeamSeoAdapter;
use Studiobarg\Team\Infrastructure\Adapters\SlugModuleTeamSlugAdapter;
use Studiobarg\Team\Infrastructure\Adapters\TeamDashboardMetricProvider;
use Studiobarg\Team\Infrastructure\Adapters\TeamQueryAdapter;
use Studiobarg\Team\Infrastructure\Adapters\TeamSitemapUrlResolver;
use Studiobarg\Team\Infrastructure\Cache\TeamCacheService;
use Studiobarg\Team\Infrastructure\Models\TeamMemberModel;
use Studiobarg\Team\Infrastructure\Repositories\EloquentTeamMemberRepository;
use Studiobarg\Team\Presentation\Http\Middleware\SetTeamLocale;
use Studiobarg\Team\Presentation\Policies\TeamPolicy;

final class TeamServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/team.php', 'team');

        $this->app->bind(TeamMemberRepositoryInterface::class, EloquentTeamMemberRepository::class);
        $this->app->singleton(TeamCacheManagerInterface::class, TeamCacheService::class);
        $this->app->bind(TeamQueryPortInterface::class, TeamQueryAdapter::class);

        $this->bindPorts();

        if (interface_exists(\Studiobarg\Service\Application\Contracts\ServiceTeamMembersQueryInterface::class)) {
            $this->app->bind(
                \Studiobarg\Service\Application\Contracts\ServiceTeamMembersQueryInterface::class,
                \Studiobarg\Team\Infrastructure\Adapters\ServiceTeamMembersQuery::class
            );
        }

        if (interface_exists(\Studiobarg\Front\Application\Contracts\TeamQueryPortInterface::class)) {
            $this->app->bind(
                \Studiobarg\Front\Application\Contracts\TeamQueryPortInterface::class,
                FrontTeamQueryAdapter::class
            );
        }

        $this->loadMigrationsFrom(__DIR__ . '/../Infrastructure/Database/Migrations');
        $this->loadViewsFrom(__DIR__ . '/../Presentation/Resources/views', 'team');
        $this->loadTranslationsFrom(__DIR__ . '/../Presentation/Resources/lang', 'team');
    }

    public function boot(): void
    {
        $this->bootRateLimiters();
        if (config('team.admin_routes_enabled', false)) {
            $this->loadRoutesFrom(__DIR__ . '/../Presentation/Routes/admin.php');
        }

        if (! $this->app->routesAreCached()) {
            Route::prefix('{locale}')
                ->whereIn('locale', (array) config('team.locales', ['fa', 'en']))
                ->middleware(array_values(array_unique(array_merge(
                    ['web'],
                    (array) config('team.front_middleware', ['web', SetTeamLocale::class]),
                ))))
                ->group(__DIR__ . '/../Presentation/Routes/front.php');
        }

        Gate::policy(TeamMemberModel::class, TeamPolicy::class);

        $this->registerPublishables();
        $this->registerOptionalIntegrations();
    }

    private function bindPorts(): void
    {
        $this->app->bind(TeamSlugPortInterface::class, function ($app): TeamSlugPortInterface {
            if (
                class_exists(\Studiobarg\Slug\Application\Services\EntitySlugSyncService::class)
                && interface_exists(\Studiobarg\Slug\Domain\Repositories\SlugRepositoryInterface::class)
                && $app->bound(\Studiobarg\Slug\Domain\Repositories\SlugRepositoryInterface::class)
            ) {
                return $app->make(SlugModuleTeamSlugAdapter::class);
            }

            return $app->make(NullTeamSlugAdapter::class);
        });

        $this->app->bind(TeamSeoPortInterface::class, function ($app): TeamSeoPortInterface {
            if (
                interface_exists(\Studiobarg\Seo\Domain\Contracts\SeoRepositoryInterface::class)
                && class_exists(\Studiobarg\Seo\Application\Handlers\CreateSeoHandler::class)
                && $app->bound(\Studiobarg\Seo\Domain\Contracts\SeoRepositoryInterface::class)
            ) {
                return $app->make(SeoModuleTeamSeoAdapter::class);
            }

            return $app->make(NullTeamSeoAdapter::class);
        });

        $this->app->bind(TeamMediaPortInterface::class, function ($app): TeamMediaPortInterface {
            if (
                interface_exists(\Studiobarg\Media\Application\Services\PublicMediaUrlResolverInterface::class)
                && $app->bound(\Studiobarg\Media\Application\Services\PublicMediaUrlResolverInterface::class)
            ) {
                return $app->make(MediaModuleTeamMediaAdapter::class);
            }

            return $app->make(NullTeamMediaAdapter::class);
        });

        $this->app->bind(TeamInquiryPortInterface::class, function ($app): TeamInquiryPortInterface {
            if (
                class_exists(\Studiobarg\Form\Application\Handlers\SubmitFormHandler::class)
                && interface_exists(\Studiobarg\Form\Domain\Repositories\FormCacheRepositoryInterface::class)
                && $app->bound(\Studiobarg\Form\Domain\Repositories\FormCacheRepositoryInterface::class)
            ) {
                return $app->make(FormModuleTeamInquiryAdapter::class);
            }

            return $app->make(NullTeamInquiryAdapter::class);
        });

        $this->app->bind(TeamEventPublisherInterface::class, function ($app): TeamEventPublisherInterface {
            if (
                interface_exists(\Eventing\Contracts\EventBusInterface::class)
                && $app->bound(\Eventing\Contracts\EventBusInterface::class)
            ) {
                return $app->make(EventingTeamEventPublisher::class);
            }

            return $app->make(LaravelTeamEventPublisher::class);
        });

        $this->app->bind(TeamAuthorArticlesPortInterface::class, function ($app): TeamAuthorArticlesPortInterface {
            if (class_exists(\Studiobarg\Article\Infrastructure\Models\ArticleModel::class)) {
                return $app->make(ArticleModuleTeamAuthorArticlesAdapter::class);
            }

            return $app->make(NullTeamAuthorArticlesAdapter::class);
        });
    }

    private function bootRateLimiters(): void
    {
        RateLimiter::for('team-admin', function (Request $request): Limit {
            $max = max(1, (int) config('team.rate_limits.admin.max_attempts', 60));
            $decay = max(1, (int) config('team.rate_limits.admin.decay_minutes', 1));
            $key = $request->user()?->getAuthIdentifier()
                ? 'user:' . (string) $request->user()->getAuthIdentifier()
                : 'ip:' . ($request->ip() ?? '127.0.0.1');

            return Limit::perMinutes($decay, $max)->by($key);
        });

        RateLimiter::for('team-inquiry', function (Request $request): Limit {
            $max = max(1, (int) config('team.rate_limits.inquiry.max_attempts', 10));
            $decay = max(1, (int) config('team.rate_limits.inquiry.decay_minutes', 1));

            return Limit::perMinutes($decay, $max)->by('team-inquiry:' . ($request->ip() ?? '127.0.0.1'));
        });
    }

    private function registerPublishables(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__ . '/../../config/team.php' => config_path('team.php'),
        ], 'team-config');

        $this->publishes([
            __DIR__ . '/../Infrastructure/Database/Migrations' => database_path('migrations'),
        ], 'team-migrations');

        $this->publishes([
            __DIR__ . '/../Presentation/Resources/views' => resource_path('views/vendor/team'),
        ], 'team-views');

        $this->publishes([
            __DIR__ . '/../Presentation/Resources/lang' => lang_path('vendor/team'),
        ], 'team-translations');
    }

    private function registerOptionalIntegrations(): void
    {
        if (
            interface_exists(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class)
            && $this->app->bound(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class)
        ) {
            $registry = $this->app->make(\Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface::class);
            $registry->registerGroup('team', 'مدیریت تیم', 'dw-user-11');
            $registry->registerMany([
                'manage team' => ['group' => 'team', 'label' => 'مدیریت کامل اعضای تیم'],
                'view team'   => ['group' => 'team', 'label' => 'مشاهده اعضای تیم'],
                'create team' => ['group' => 'team', 'label' => 'ایجاد عضو تیم'],
                'update team' => ['group' => 'team', 'label' => 'ویرایش عضو تیم'],
                'delete team' => ['group' => 'team', 'label' => 'حذف عضو تیم'],
            ], 'team');
        }

        if (
            config('team.admin_routes_enabled', false)
            && interface_exists(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)
            && class_exists(\Studiobarg\Common\Application\DTO\SidebarMenuItemDto::class)
            && $this->app->bound(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)
        ) {
            $this->app->make(\Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface::class)->register(
                new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                    key: 'team',
                    title: 'اعضای تیم',
                    icon: 'micon dw dw-user-11',
                    permission: ['manage team', 'view team', 'manage content'],
                    order: 45,
                    children: [
                        new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                            key: 'admin.team.index',
                            title: 'لیست اعضای تیم',
                            route: 'admin.team.index',
                            permission: ['manage team', 'view team', 'manage content']
                        ),
                        new \Studiobarg\Common\Application\DTO\SidebarMenuItemDto(
                            key: 'admin.team.create',
                            title: 'افزودن عضو جدید',
                            route: 'admin.team.create',
                            permission: ['manage team', 'create team', 'manage content']
                        ),
                    ]
                )
            );
        }

        if (
            interface_exists(\Studiobarg\Dashboard\Domain\Contracts\DashboardMetricRegistryInterface::class)
            && class_exists(\Studiobarg\Dashboard\Application\DTO\DashboardMetricDto::class)
            && $this->app->bound(\Studiobarg\Dashboard\Domain\Contracts\DashboardMetricRegistryInterface::class)
        ) {
            $this->app->make(\Studiobarg\Dashboard\Domain\Contracts\DashboardMetricRegistryInterface::class)
                ->registerProvider($this->app->make(TeamDashboardMetricProvider::class));
        }

        if (
            class_exists(\Studiobarg\Seo\Infrastructure\Services\SitemapContextRegistry::class)
            && interface_exists(\Studiobarg\Seo\Application\Contracts\SitemapUrlResolverInterface::class)
            && $this->app->bound(\Studiobarg\Seo\Infrastructure\Services\SitemapContextRegistry::class)
        ) {
            $this->app->make(\Studiobarg\Seo\Infrastructure\Services\SitemapContextRegistry::class)->register(
                'team',
                $this->app->make(TeamSitemapUrlResolver::class),
                0.7,
                'monthly'
            );
        }

        if (
            interface_exists(\Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSourceRegistryInterface::class)
            && class_exists(\Studiobarg\SeoMonitor\Application\DTOs\AuditableContentSource::class)
            && $this->app->bound(\Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSourceRegistryInterface::class)
        ) {
            $this->app->make(\Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorSourceRegistryInterface::class)->register(
                new \Studiobarg\SeoMonitor\Application\DTOs\AuditableContentSource(
                    context: 'team',
                    label: 'اعضای تیم',
                )
            );
        }

        if (
            class_exists(\Studiobarg\Settings\Infrastructure\Providers\SettingsServiceProvider::class)
            && interface_exists(\Studiobarg\Settings\Domain\Repositories\SettingRepositoryInterface::class)
            && $this->app->bound(\Studiobarg\Settings\Domain\Repositories\SettingRepositoryInterface::class)
        ) {
            $groups = (array) config('settings.groups', []);
            if (! array_key_exists('team', $groups)) {
                $groups['team'] = 'صفحه تیم و بنرها';
                config(['settings.groups' => $groups]);
            }
        }

        if (
            interface_exists(\Studiobarg\Settings\Domain\Ports\SettingsSelectableOptionsPortInterface::class)
            && $this->app->bound(\Studiobarg\Settings\Domain\Ports\SettingsSelectableOptionsPortInterface::class)
        ) {
            $this->app->make(\Studiobarg\Settings\Domain\Ports\SettingsSelectableOptionsPortInterface::class)
                ->registerSource('team_members', static function (): array {
                    $options = [];
                    foreach (TeamMemberModel::query()->active()->with('translations')->orderBy('sort_order')->get() as $member) {
                        $options[] = [
                            'id'       => (string) $member->id,
                            'label'    => $member->name,
                            'featured' => (bool) $member->is_featured,
                        ];
                    }

                    return $options;
                });
        }
    }
}
