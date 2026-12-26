<?php

declare(strict_types=1);

namespace Studiobarg\Media\Tests\Standalone;

use Composer\InstalledVersions;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Studiobarg\Media\Application\Services\PublicMediaUrlResolverInterface;
use Studiobarg\Media\Domain\Contracts\MediaStorageInterface;
use Studiobarg\Media\Infrastructure\Jobs\ProcessMediaJob;
use Studiobarg\Media\Infrastructure\Persistence\Models\MediaModel;
use Studiobarg\Media\Infrastructure\Providers\MediaServiceProvider;

final class MediaPackageTest extends TestCase
{
    private bool $enableRoutes = false;

    public function createApplication(): Application
    {
        $allowed = getenv('MEDIA_TEST_WITH_TEAM') === '1' ? ['studiobarg/media', 'studiobarg/team'] : ['studiobarg/media'];
        $installed = array_values(array_filter(InstalledVersions::getInstalledPackages(), static fn ($p) => str_starts_with($p, 'studiobarg/')));
        sort($allowed);
        sort($installed);
        if ($installed !== $allowed) {
            throw new RuntimeException('Run this test only inside the isolated Media fixture.');
        }

        $app = require getcwd() . '/bootstrap/app.php';
        $this->traitsUsedByTest = array_flip(class_uses_recursive(static::class));
        $app->afterBootstrapping(LoadConfiguration::class, function (Application $app): void {
            $config = $app['config'];
            $config->set('database.default', 'sqlite');
            $config->set('database.connections.sqlite.database', ':memory:');
            $config->set('cache.default', 'array');
            $config->set('session.driver', 'array');
            $config->set('queue.default', 'sync');
            $config->set('media.dispatch_after_response', false);
            $config->set('media.disk', 'media_fixture');
            $config->set('filesystems.disks.media_fixture', [
                'driver' => 'local', 'root' => storage_path('app/media-fixture'), 'url' => 'http://localhost/fixture-media', 'visibility' => 'public',
            ]);
            if ($this->enableRoutes) {
                $config->set('media.admin_routes_enabled', true);
                $config->set('media.api_routes_enabled', true);
            }
        });
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    public function test_standalone_discovery_core_defaults_and_static_image(): void
    {
        self::assertCount(1, $this->app->getProviders(MediaServiceProvider::class));
        self::assertFalse(Route::has('admin.media.index'));
        self::assertFalse(Route::has('api.media.upload'));
        self::assertSame(MediaModel::class, config('media-library.media_model'));
        self::assertInstanceOf(MediaStorageInterface::class, app(MediaStorageInterface::class));
        $this->migrateFixture();
        self::assertStringStartsWith('data:image/', media_url('missing'));
        $html = Blade::render('<x-media-image src="/static/photo.jpg" alt="Photo" width="100" height="80" />');
        self::assertStringContainsString('/static/photo.jpg', $html);
        self::assertStringNotContainsString('/static/photo.webp', $html);
        self::assertStringContainsString('loading="lazy"', $html);
    }

    public function test_opt_in_routes_and_queue_dispatch_are_protected(): void
    {
        $this->bootRoutes();
        $this->getJson('/api/media')->assertUnauthorized();
        $this->getJson('/admin/media')->assertUnauthorized();
        $this->actingAs(\App\Models\User::factory()->create())->getJson('/api/media')->assertForbidden();
        $this->loginManager();
        $this->get('/admin/media')->assertOk()->assertSee('گالری رسانه');
        $this->get('/admin/media/upload')->assertOk()->assertSee('آپلود');
        Queue::fake();
        $id = $this->postJson('/api/media/upload', [
            'file' => UploadedFile::fake()->image('queued.jpg', 64, 64),
            'collection' => 'gallery',
        ])->assertAccepted()->json('data.id');
        $media = MediaModel::findOrFail($id);
        self::assertSame('pending', $media->status);
        Queue::assertPushed(ProcessMediaJob::class, fn ($job) => $job->media->id === $id && $job->queue === config('media.processing_queue'));
        Storage::disk('local')->assertExists($media->getCustomProperty('temp_path'));
    }

    public function test_real_pipeline_on_configured_disk_with_native_laravel_user(): void
    {
        $this->bootRoutes();
        $this->loginManager();
        $id = $this->postJson('/api/media/upload', [
            'file' => UploadedFile::fake()->image('portrait.jpg', 128, 96),
            'collection' => 'gallery',
            'alt_text' => 'Portable image',
        ])->assertAccepted()->json('data.id');

        $media = MediaModel::findOrFail($id);
        self::assertSame('ready', $media->status);
        self::assertSame('media_fixture', $media->disk);
        self::assertNull($media->getCustomProperty('temp_path'));
        Storage::disk('media_fixture')->assertExists($media->getPathRelativeToRoot());
        self::assertTrue($media->hasGeneratedConversion('webp'));
        self::assertTrue($media->hasGeneratedConversion('public'));
        Storage::disk('media_fixture')->assertExists($media->getPathRelativeToRoot('public'));
        self::assertStringEndsWith('-public.webp', app(PublicMediaUrlResolverInterface::class)->resolve($media));
        self::assertStringEndsWith('-thumb.webp', $media->getWebpUrl('thumb'));
        $this->get('/admin/media')->assertOk()->assertSee('portrait');
        $this->getJson('/api/media?per_page=100000')->assertOk()->assertJsonPath('pagination.per_page', 100);
        $this->getJson('/api/media/' . $id)->assertOk()->assertJsonPath('data.status', 'ready');
        $this->putJson('/api/media/' . $id, [
            'name' => 'Portable portrait',
            'alt' => ['fa' => 'تصویر', 'en' => 'Portrait'],
        ])->assertOk();
        self::assertSame('Portrait', $media->fresh()->getCustomProperty('alt.en'));

        // An actual rendered component uses the real conversion and original source.
        $html = Blade::render('<x-media-image :media="$media" conversion="public" />', ['media' => $media->fresh()]);
        self::assertStringContainsString('-public.webp', $html);
        $secondId = $this->postJson('/api/media/upload', [
            'file' => UploadedFile::fake()->image('other.jpg', 130, 100),
            'collection' => 'gallery',
        ])->assertAccepted()->json('data.id');
        $second = MediaModel::findOrFail($secondId);
        $original = $media->getPathRelativeToRoot();
        $variant = $media->getPathRelativeToRoot('public');
        $this->deleteJson('/api/media/' . $id)->assertOk();
        $this->assertDatabaseMissing('media', ['id' => $id]);
        Storage::disk('media_fixture')->assertMissing([$original, $variant]);
        Storage::disk('media_fixture')->assertExists($second->getPathRelativeToRoot());
        Storage::disk('media_fixture')->assertExists($second->getPathRelativeToRoot('public'));
        // The original schema permits a null conversions_disk on historical media.
        $second->update(['conversions_disk' => null]);
        self::assertSame('media_fixture', $second->fresh()->conversions_disk);
        $secondOriginal = $second->getPathRelativeToRoot();
        $secondVariant = $second->getPathRelativeToRoot('public');
        $this->deleteJson('/api/media/' . $secondId)->assertOk();
        Storage::disk('media_fixture')->assertMissing([$secondOriginal, $secondVariant]);
    }

    public function test_team_can_share_the_same_media_table_when_installed(): void
    {
        if (getenv('MEDIA_TEST_WITH_TEAM') !== '1') {
            // The very same fixture must first pass without Team installed.
            self::assertFalse(class_exists(\Studiobarg\Team\Providers\TeamServiceProvider::class));
            return;
        }
        $this->migrateFixture();
        Storage::fake('public');
        $port = app(\Studiobarg\Team\Domain\Ports\TeamMediaPortInterface::class);
        self::assertInstanceOf(\Studiobarg\Team\Infrastructure\Adapters\MediaModuleTeamMediaAdapter::class, $port);
        $member = app(\Studiobarg\Team\Application\Handlers\CreateTeamMemberHandler::class)->handle(
            new \Studiobarg\Team\Application\Commands\CreateTeamMemberCommand(
                userId: null, department: 'design', experienceYears: 3, email: null, phone: null,
                socialLinks: [], isFeatured: false, isActive: true, sortOrder: 1,
                translations: ['en' => ['name' => 'Media Member', 'position' => 'Designer']],
                portraitImage: UploadedFile::fake()->image('member.jpg', 80, 80),
            )
        );
        $model = \Studiobarg\Team\Infrastructure\Models\TeamMemberModel::findOrFail($member->id->value);
        $media = $model->getFirstMedia('portrait_image');
        self::assertInstanceOf(MediaModel::class, $media);
        self::assertTrue($media->hasGeneratedConversion('public'));
        self::assertStringEndsWith('.webp', $port->resolvePortraitImageUrl($model));
        $this->get('/en/team/media-member')->assertOk()->assertSee('Media Member');
    }

    private function migrateFixture(): void
    {
        // Media supplies its own string-ID schema. Never publish Spatie's competing migration.
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        self::assertTrue(Schema::hasColumns('media', ['status', 'content_hash', 'cdn_url']));
    }

    private function bootRoutes(): void
    {
        $this->enableRoutes = true;
        $this->refreshApplication();
        $this->migrateFixture();
        Storage::fake('local');
        Storage::fake('media_fixture');
    }

    private function loginManager(): void
    {
        Gate::define('manage media', static fn ($user): bool => $user->email === 'manager@example.com');
        $this->actingAs(\App\Models\User::factory()->create(['email' => 'manager@example.com']));
    }
}
