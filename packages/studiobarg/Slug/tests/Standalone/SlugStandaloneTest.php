<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Tests\Standalone;

use Composer\InstalledVersions;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Studiobarg\Slug\Application\DTOs\SlugDTO;
use Studiobarg\Slug\Application\Services\SlugServiceInterface;
use Studiobarg\Slug\Domain\Entities\SlugHistory;
use Studiobarg\Slug\Domain\Repositories\SlugHistoryRepositoryInterface;
use Studiobarg\Slug\Infrastructure\Jobs\GenerateSlugJob;
use Studiobarg\Slug\Presentation\Http\Middleware\SlugRedirectMiddleware;
use Studiobarg\Slug\Providers\SlugServiceProvider;

/**
 * Run from a disposable Laravel application with only the Slug package installed.
 * The StudioBarg application and its autoloader must not be used by this test.
 */
final class SlugStandaloneTest extends TestCase
{
    private bool $enableAdminRoutes = false;

    public function createApplication(): Application
    {
        $otherPackages = array_filter(
            InstalledVersions::getInstalledPackages(),
            static fn (string $package): bool => str_starts_with($package, 'studiobarg/')
                && $package !== 'studiobarg/slug',
        );

        if (!InstalledVersions::isInstalled('studiobarg/slug')
            || $otherPackages !== []
            || class_exists('Studiobarg\\Common\\Providers\\CommonServiceProvider')) {
            throw new RuntimeException('Run this test only in a clean Laravel Slug fixture.');
        }

        $app = require getcwd() . '/bootstrap/app.php';
        $this->traitsUsedByTest = array_flip(class_uses_recursive(static::class));

        $app->afterBootstrapping(LoadConfiguration::class, function (Application $app): void {
            $app['config']->set('database.default', 'sqlite');
            $app['config']->set('database.connections.sqlite.database', ':memory:');
            $app['config']->set('cache.default', 'array');
            $app['config']->set('session.driver', 'array');
            $app['config']->set('queue.default', 'sync');

            if ($this->enableAdminRoutes) {
                $app['config']->set('slug.admin_routes_enabled', true);
                $app['config']->set('slug.admin_middleware', ['web', 'auth']);
            }
        });

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    public function test_composer_discovers_the_package_without_host_modules(): void
    {
        self::assertCount(1, $this->app->getProviders(SlugServiceProvider::class));
        self::assertSame(['fa', 'en'], config('slug.locales'));
        self::assertFalse(Route::has('admin.slug.check'));
        self::assertInstanceOf(SlugServiceInterface::class, $this->app->make(SlugServiceInterface::class));
        self::assertContains(
            config_path('slug.php'),
            SlugServiceProvider::pathsToPublish(SlugServiceProvider::class, 'slug-config'),
        );
    }

    public function test_fresh_migrations_slug_generation_history_and_redirect(): void
    {
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        self::assertTrue(Schema::hasTable('slugs'));
        self::assertTrue(Schema::hasTable('slug_histories'));

        $service = $this->app->make(SlugServiceInterface::class);
        $id = (string) Str::uuid();
        $first = $service->generate(new SlugDTO('Hello World', 'en', 'portable', $id, 'default'));
        self::assertSame('en/hello-world', $first->getValue()->toString());
        self::assertSame($id, $first->getModelId());

        $other = $service->generate(new SlugDTO('Hello World', 'en', 'portable', (string) Str::uuid(), 'default'));
        self::assertSame('en/hello-world-1', $other->getValue()->toString());
        $fa = $service->generate(new SlugDTO('سلام', 'fa', 'portable', $id, 'default'));
        self::assertSame('fa/slam', $fa->getValue()->toString());

        $updated = $service->update(new SlugDTO('New Title', 'en', 'portable', $id, 'default'));
        self::assertSame('en/new-title', $updated->getValue()->toString());
        self::assertSame('en/new-title', $service->resolveRedirect('en/hello-world'));
        $this->assertDatabaseHas('slug_histories', [
            'slug_id' => $first->getId(),
            'old_path' => 'en/hello-world',
            'new_path' => 'en/new-title',
        ]);

        Route::get('/en/hello-world', static fn () => response('', 404))
            ->middleware(SlugRedirectMiddleware::class);
        $this->get('/en/hello-world')->assertStatus(301)->assertRedirect('/en/new-title');

        $this->app->make(SlugHistoryRepositoryInterface::class)->save(
            SlugHistory::record((string) $first->getId(), 'en/poisoned', 'https://example.invalid/', 'en'),
        );
        self::assertNull($service->resolveRedirect('en/poisoned'));

        // The existing queued job must also work in a clean Laravel installation.
        $jobId = (string) Str::uuid();
        GenerateSlugJob::dispatchSync(new SlugDTO('Queued Title', 'en', 'portable', $jobId, 'default'));
        self::assertSame(
            'en/queued-title',
            $service->findByModel('portable', $jobId, 'en')?->getValue()->toString(),
        );

        $service->deleteByModel('portable', $id);
        self::assertNull($service->findByModel('portable', $id, 'en'));
        self::assertNull($service->findByModel('portable', $id, 'fa'));
    }

    public function test_admin_route_is_opt_in_and_requires_native_gate_authorization(): void
    {
        // Configure the host before booting the service provider, not after routes are loaded.
        $this->enableAdminRoutes = true;
        $this->refreshApplication();
        self::assertTrue(Route::has('admin.slug.check'));
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);

        $this->app->make(SlugServiceInterface::class)->generate(
            new SlugDTO('Used Slug', 'en', 'portable', (string) Str::uuid(), 'default'),
        );

        $url = route('admin.slug.check', ['entity_type' => 'portable', 'lang' => 'en', 'slug' => 'used-slug']);
        $this->getJson($url)->assertUnauthorized();

        Gate::define('manage slugs', static fn (User $user): bool => (int) $user->getAuthIdentifier() === 2);
        $this->actingAs((new User())->forceFill(['id' => 1]))
            ->getJson($url)->assertForbidden();
        $this->actingAs((new User())->forceFill(['id' => 2]))
            ->getJson($url)->assertOk()->assertJson(['available' => false]);

        config(['slug.permissions.manage' => []]);
        $this->getJson($url)->assertForbidden();
    }
}
