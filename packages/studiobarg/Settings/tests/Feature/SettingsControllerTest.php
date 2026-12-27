<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Studiobarg\RolePermission\Infrastructure\Database\Seeders\RolePermissionTableSeeder;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\PermissionModel;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\RoleModel;
use Studiobarg\Settings\Application\DTOs\HomepageBlockSettingsDTO;
use Studiobarg\Settings\Domain\Enums\SettingType;
use Studiobarg\Settings\Infrastructure\Database\Seeders\SettingsSeeder;
use Studiobarg\Settings\Infrastructure\Persistence\Models\SettingModel;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Tests\TestCase;

final class SettingsControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('auth.providers.users.model', UserModel::class);
        config()->set('auth.defaults.guard', 'web');

        if (class_exists(RolePermissionTableSeeder::class)) {
            $this->seed(RolePermissionTableSeeder::class);
        }
    }

    #[Test]
    public function guest_is_denied_access_to_settings_routes(): void
    {
        $response = $this->get(route('settings.index'));
        $this->assertContains($response->getStatusCode(), [302, 403]);
    }

    #[Test]
    public function regular_user_is_denied_even_when_app_debug_is_enabled(): void
    {
        config()->set('app.debug', true);
        $user = UserModel::factory()->create();

        $this->actingAs($user, 'web')
            ->get(route('settings.index'))
            ->assertStatus(403);

        $this->actingAs($user, 'web')
            ->postJson(route('settings.group.update', 'general'), [
                'settings' => ['site_name' => ['fa' => 'Hacked', 'en' => 'Hacked']],
            ])
            ->assertStatus(403);
    }

    #[Test]
    public function authorized_admin_can_view_and_update_normal_settings_with_xss_sanitization(): void
    {
        $this->seed(SettingsSeeder::class);
        $admin = $this->createSettingsAdmin();

        $this->actingAs($admin, 'web')
            ->get(route('settings.index'))
            ->assertOk();

        $response = $this->actingAs($admin, 'web')
            ->postJson(route('settings.group.update', 'general'), [
                'settings' => [
                    'site_name' => [
                        'fa' => 'استودیو <script>alert(1)</script>برگ',
                        'en' => '<b>Studio</b> Barg',
                    ],
                    'contact_email' => 'hello@studiobarg.com',
                ],
            ]);

        $response->assertOk()->assertJson(['success' => true]);

        $siteName = SettingModel::where('key', 'site_name')->firstOrFail();
        $this->assertSame('استودیو برگ', $siteName->payload['fa']);
        $this->assertSame('Studio Barg', $siteName->payload['en']);
        $this->assertSame((string) $admin->getAuthIdentifier(), $siteName->updated_by);
    }

    #[Test]
    public function regular_admin_cannot_modify_raw_html_keys_but_super_admin_can(): void
    {
        $this->seed(SettingsSeeder::class);

        SettingModel::create([
            'group' => 'header',
            'key' => 'header_analytics_script',
            'type' => SettingType::TEXTAREA->value,
            'is_translatable' => false,
            'payload' => ['value' => ''],
        ]);

        config()->set('settings.raw_html_keys', ['header_analytics_script']);

        $regularAdmin = $this->createSettingsAdmin();

        // Regular admin must be rejected with 403 when touching raw_html_keys
        $this->actingAs($regularAdmin, 'web')
            ->postJson(route('settings.group.update', 'header'), [
                'settings' => [
                    'header_analytics_script' => '<script>evil()</script>',
                ],
            ])
            ->assertStatus(403);

        $this->actingAs($regularAdmin, 'web')
            ->putJson(route('settings.update', 'header_analytics_script'), [
                'value' => '<script>evil()</script>',
            ])
            ->assertStatus(403);

        // Super admin ('super admin' role) can update raw_html_keys
        $superAdmin = UserModel::factory()->create();
        RoleModel::firstOrCreate(['name' => 'super admin', 'guard_name' => 'web']);
        $superAdmin->assignRole('super admin');

        $script = '<script src="https://example.com/tag.js"></script>';
        $this->actingAs($superAdmin, 'web')
            ->putJson(route('settings.update', 'header_analytics_script'), [
                'value' => $script,
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $saved = SettingModel::where('key', 'header_analytics_script')->firstOrFail();
        $this->assertSame($script, $saved->getValue());
    }

    #[Test]
    public function unsafe_svg_or_script_uploads_are_rejected_and_valid_png_uses_ulid_filename(): void
    {
        Storage::fake('public');
        $this->seed(SettingsSeeder::class);
        $admin = $this->createSettingsAdmin();

        $svgUpload = UploadedFile::fake()->create('evil.svg', 10, 'image/svg+xml');
        $this->actingAs($admin, 'web')
            ->postJson(route('settings.group.update', 'general'), [
                'files' => ['logo' => $svgUpload],
            ])
            ->assertStatus(422);

        $pngUpload = UploadedFile::fake()->image('brand-logo.png', 120, 40);
        $this->actingAs($admin, 'web')
            ->postJson(route('settings.group.update', 'general'), [
                'files' => ['logo' => $pngUpload],
            ])
            ->assertOk();

        $logo = SettingModel::where('key', 'logo')->firstOrFail();
        $this->assertIsArray($logo->payload);
        $this->assertNotSame('brand-logo.png', $logo->payload['file_name'] ?? '');
        $this->assertStringEndsWith('.png', (string) ($logo->payload['file_name'] ?? ''));
        Storage::disk('public')->assertExists((string) ($logo->payload['path'] ?? ''));
    }

    #[Test]
    public function unsafe_javascript_url_is_rejected_by_validation(): void
    {
        $this->seed(SettingsSeeder::class);
        $admin = $this->createSettingsAdmin();

        $this->actingAs($admin, 'web')
            ->postJson(route('settings.group.update', 'footer'), [
                'settings' => [
                    'social_instagram' => 'javascript:alert(document.cookie)',
                ],
            ])
            ->assertStatus(422);
    }

    public function test_selected_categories_parsed_from_settings_group(): void
    {
        $blockAIds = ['cat-sale-1', 'cat-sale-2'];
        $blockBIds = ['cat-rent-1'];
        $blockCIds = ['cat-sale-tab-1'];

        $group = [
            'homepage.block_a_category_ids' => ['value' => json_encode($blockAIds), 'type' => 'string'],
            'homepage.block_b_category_ids' => ['value' => json_encode($blockBIds), 'type' => 'string'],
            'homepage.block_c_category_ids' => ['value' => json_encode($blockCIds), 'type' => 'string'],
            'homepage.block_a_limit' => ['value' => '10', 'type' => 'number'],
            'homepage.block_b_limit' => ['value' => '10', 'type' => 'number'],
            'homepage.block_c_per_tab_limit' => ['value' => '6', 'type' => 'number'],
        ];

        $dto = HomepageBlockSettingsDTO::fromSettingsGroup($group);

        $this->assertSame($blockAIds, $dto->blockACategoryIds);
        $this->assertSame($blockBIds, $dto->blockBCategoryIds);
        $this->assertSame($blockCIds, $dto->blockCCategoryIds);
    }

    private function createSettingsAdmin(): UserModel
    {
        $user = UserModel::factory()->create();
        RoleModel::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $user->assignRole('admin');
        PermissionModel::firstOrCreate(['name' => 'manage settings', 'guard_name' => 'web']);
        $user->givePermissionTo('manage settings');

        return $user;
    }
}
