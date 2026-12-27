<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Tests\Standalone;

use App\Models\User;
use Composer\InstalledVersions;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Studiobarg\Settings\Application\Contracts\SettingCacheInterface;
use Studiobarg\Settings\Application\DTOs\SettingDTO;
use Studiobarg\Settings\Application\UseCases\StoreSetting;
use Studiobarg\Settings\Application\UseCases\UpdateSetting;
use Studiobarg\Settings\Domain\Enums\SettingType;
use Studiobarg\Settings\Domain\Ports\SettingsMediaPortInterface;
use Studiobarg\Settings\Domain\Repositories\SettingRepositoryInterface;
use Studiobarg\Settings\Domain\Services\SettingDomainService;
use Studiobarg\Settings\Infrastructure\Adapters\StorageSettingsMediaAdapter;
use Studiobarg\Settings\Infrastructure\Persistence\Models\SettingModel;
use Studiobarg\Settings\Infrastructure\Providers\SettingsServiceProvider;

final class SettingsPackageTest extends TestCase
{
    private bool $routes = false;

    public function createApplication(): Application
    {
        $app = require getcwd() . '/bootstrap/app.php';
        $this->traitsUsedByTest = array_flip(class_uses_recursive(static::class));
        $app->afterBootstrapping(LoadConfiguration::class, function (Application $app): void {
            $config = $app['config'];
            $config->set('database.default', 'sqlite');
            $config->set('database.connections.sqlite.database', ':memory:');
            $config->set('cache.default', 'array');
            $config->set('session.driver', 'array');
            $config->set('app.locale', 'de');
            $config->set('app.fallback_locale', 'en');
            $config->set('settings.locales', ['de', 'en']);
            $config->set('settings.default_locale', 'en');
            $config->set('settings.admin_routes_enabled', $this->routes);
            $config->set('settings.route_prefix', 'manage/preferences');
            $config->set('settings.route_name_prefix', 'preferences.');
        });
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    private function migrate(): void
    {
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        Cache::flush();
    }

    private function makeSetting(string $key, mixed $payload, string $type = 'text', bool $translated = false, bool $autoload = true): SettingModel
    {
        return SettingModel::create([
            'key' => $key, 'group' => 'general', 'type' => $type,
            'payload' => $payload, 'is_translatable' => $translated, 'autoload' => $autoload,
        ]);
    }

    public function test_install_is_independent_and_loading_is_lazy_with_localized_cache(): void
    {
        $installed = array_values(array_filter(InstalledVersions::getInstalledPackages(), static fn ($p) => str_starts_with($p, 'studiobarg/')));
        self::assertSame(['studiobarg/settings'], $installed);
        self::assertCount(1, $this->app->getProviders(SettingsServiceProvider::class));
        self::assertFalse(Route::has('preferences.index'));
        self::assertInstanceOf(StorageSettingsMediaAdapter::class, app(SettingsMediaPortInterface::class));
        self::assertSame('before migrations', setting('missing', 'before migrations'));
        $this->migrate();
        self::assertSame(0, SettingModel::count());

        $name = $this->makeSetting('name', ['de' => 'Name DE', 'en' => 'Name EN'], translated: true);
        $this->makeSetting('enabled', ['value' => false], 'boolean');
        $this->makeSetting('cold', ['value' => 'cold-value'], autoload: false);
        $this->makeSetting('sentinel', ['value' => '__STUDIOBARG_SETTING_MISS__']);
        DB::enableQueryLog();
        DB::flushQueryLog();
        self::assertSame('Name DE', setting('name'));
        self::assertSame('Name EN', setting('name', null, 'en'));
        self::assertSame('Name EN', setting('name', null, 'fr'));
        self::assertFalse(setting('enabled', true));
        self::assertTrue(app(SettingCacheInterface::class)->has('sentinel'));
        self::assertCount(1, DB::getQueryLog());
        self::assertArrayNotHasKey('cold', app(SettingCacheInterface::class)->load());
        self::assertSame('cold-value', setting('cold'));
        self::assertSame('cold-value', setting('cold', null, 'en'));
        self::assertCount(2, DB::getQueryLog());
        self::assertSame('fallback A', setting('absent', 'fallback A'));
        self::assertSame('fallback B', setting('absent', 'fallback B'));
        self::assertCount(3, DB::getQueryLog());
        // A new scope reads the shared snapshot, not another database result.
        $this->app->forgetScopedInstances();
        self::assertSame('Name DE', setting('name'));
        self::assertCount(3, DB::getQueryLog());
        $name->update(['payload' => ['de' => 'Neu', 'en' => 'New']]);
        self::assertSame('Neu', setting('general.name'));
        self::assertSame('New', setting('name', null, 'en'));
        $name->delete();
        self::assertNull(setting('name'));
        DB::disableQueryLog();
    }

    public function test_cache_disabled_uses_direct_key_lookups(): void
    {
        $this->migrate();
        $this->makeSetting('name', ['value' => 'First']);
        $this->makeSetting('cold', ['value' => 'Cold'], autoload: false);
        config(['settings.cache.enabled' => false]);
        DB::enableQueryLog();
        DB::flushQueryLog();
        self::assertSame('First', setting('name'));
        self::assertSame('Cold', setting('cold'));
        $queries = DB::getQueryLog();
        self::assertCount(2, $queries);
        foreach ($queries as $query) {
            self::assertStringNotContainsString('autoload', strtolower($query['query']));
        }
        DB::disableQueryLog();
    }

    public function test_defaults_autoload_and_transaction_rollback(): void
    {
        $this->migrate();
        config(['settings.definitions' => [[
            'key' => 'brand', 'group' => 'general', 'type' => 'text',
            'is_translatable' => false, 'payload' => ['value' => 'Initial'], 'autoload' => false,
        ]]]);
        $this->artisan('settings:install-defaults')->assertSuccessful();
        $row = SettingModel::where('key', 'brand')->firstOrFail();
        $row->update(['payload' => ['value' => 'Edited']]);
        $this->artisan('settings:install-defaults')->assertSuccessful();
        self::assertSame('Edited', setting('brand'));
        self::assertFalse(app(SettingRepositoryInterface::class)->findByKey('brand')->isAutoload());
        self::assertSame([], app(SettingRepositoryInterface::class)->findAutoload());

        app(StoreSetting::class)->handle(new SettingDTO(
            key: 'brand', value: ['de' => false, 'en' => true], type: SettingType::BOOLEAN,
            group: 'general', autoload: true, isTranslatable: true
        ));
        self::assertFalse(setting('brand', true, 'de'));
        self::assertTrue(setting('brand', false, 'en'));
        DB::beginTransaction();
        SettingModel::where('key', 'brand')->firstOrFail()->update(['payload' => ['de' => true]]);
        self::assertTrue(setting('brand'));
        DB::rollBack();
        self::assertFalse(setting('brand'));
    }

    public function test_admin_is_opt_in_authorized_and_updates_only_submitted_fields(): void
    {
        $this->routes = true;
        $this->refreshApplication();
        $this->migrate();
        $this->makeSetting('message', ['de' => 'Alt', 'en' => 'Keep'], translated: true);
        $this->makeSetting('enabled', ['value' => true], 'boolean');
        $this->makeSetting('brand.url', ['value' => 'https://example.test']);
        $this->makeSetting('options', ['value' => []], 'json');
        $this->makeSetting('raw', ['value' => '<b>Raw</b>']);
        config(['settings.raw_html_keys' => ['raw']]);
        Gate::define('manage settings', fn (User $user) => $user->email === 'manager@example.test');
        $this->getJson(route('preferences.index'))->assertUnauthorized();
        $other = User::factory()->create();
        $this->actingAs($other)->get(route('preferences.index'))->assertForbidden();
        $manager = User::factory()->create(['email' => 'manager@example.test']);
        $this->actingAs($manager)->get(route('preferences.index'))->assertOk()
            ->assertSee('settings[message][de]', false)->assertSee('settings[message][en]', false);
        $this->patchJson(route('preferences.update', 'message'), ['value' => ['de' => 'Neu']])->assertOk();
        $this->postJson(route('preferences.group.update', 'general'), ['settings' => ['message' => ['de' => 'Grüße']]])->assertOk();
        self::assertSame('Grüße', setting('message', null, 'de'));
        self::assertSame('Keep', setting('message', null, 'en'));
        self::assertTrue(setting('enabled'));
        $this->postJson(route('preferences.group.update', 'general'), ['settings' => ['brand.url' => ['bad']]])->assertUnprocessable();
        $this->postJson(route('preferences.group.update', 'general'), ['settings' => ['options' => '{bad']])->assertUnprocessable();
        $this->patchJson(route('preferences.update', 'raw'), ['value' => '<script>alert(1)</script>'])->assertForbidden();
    }

    public function test_storage_and_html_sanitization(): void
    {
        $this->migrate();
        Storage::fake('public');
        $this->makeSetting('logo', null, 'image');
        $update = app(UpdateSetting::class);
        $first = $update->handle('logo', null, UploadedFile::fake()->image('logo.png'));
        $oldPath = $first->getPayload()['path'];
        Storage::disk('public')->assertExists($oldPath);
        try {
            $update->handle('logo', null, UploadedFile::fake()->createWithContent('bad.php', '<?php echo 1;'));
            self::fail('Invalid upload was accepted.');
        } catch (\InvalidArgumentException) {
            Storage::disk('public')->assertExists($oldPath);
        }
        $second = $update->handle('logo', null, UploadedFile::fake()->image('new.png'));
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($second->getPayload()['path']);
        self::assertNotNull(setting('logo'));

        $clean = app(SettingDomainService::class)->sanitizeRichText('<p onclick=x>Safe <a href=javascript:alert(1)>X</a><a href="jav&#x61;script:alert(1)">Y</a><a href="/contact">Contact</a></p>');
        self::assertStringNotContainsString('javascript', $clean);
        self::assertStringNotContainsString('onclick', $clean);
        self::assertStringContainsString('href="/contact"', $clean);
    }
}
