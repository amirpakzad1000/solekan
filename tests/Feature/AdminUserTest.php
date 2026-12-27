<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\RoleModel;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Tests\TestCase;

class AdminUserTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $email, string $role = 'user'): UserModel
    {
        $account = new UserModel([
            'name' => 'Fixture Account',
            'email' => $email,
            'password' => Hash::make('Fixture-Current42!'),
        ]);
        $account->forceFill(['status' => 'active', 'email_verified_at' => now()])->save();
        $account->assignRole(RoleModel::findOrCreate($role, 'web'));

        return $account;
    }

    public function test_auth_pages_use_metronic_views_without_enabling_registration(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('ورود به سیستم')->assertSee('id="kt_body"', false)->assertSee('id="auth"', false)->assertSee('name="identifier"', false);
        $this->get(route('password.request'))->assertOk()->assertSee('بازیابی رمز عبور');
        $this->get(route('password.reset', ['token' => 'test-token', 'email' => 'fixture@example.test']))
            ->assertOk()->assertSee('name="token"', false);
        $this->get(route('register'))->assertNotFound();
    }

    public function test_theme_uses_local_bundle_pair_and_prefers_complete_rtl_pair(): void
    {
        $originalPublic = public_path();
        $fixture = storage_path('framework/testing/admin-theme-'.uniqid('', true));
        $this->app->usePublicPath($fixture);
        $root = $fixture.'/backend/assets/';
        $write = static function (string $path) use ($root): void {
            File::ensureDirectoryExists(dirname($root.$path));
            File::put($root.$path, 'test placeholder');
        };

        try {
            $this->get(route('login'))->assertOk()->assertDontSee('style.bundle.css', false);
            foreach (['plugins/global/plugins.bundle.css', 'css/style.bundle.css', 'plugins/global/plugins.bundle.js', 'js/scripts.bundle.js'] as $path) {
                $write($path);
            }
            $write('css/style.bundle.rtl.css');
            $this->get(route('login'))->assertOk()
                ->assertSee('backend/assets/plugins/global/plugins.bundle.css', false)
                ->assertSee('backend/assets/css/style.bundle.css', false)
                ->assertDontSee('style.bundle.rtl.css', false)
                ->assertSeeInOrder(['backend/assets/plugins/global/plugins.bundle.js', 'backend/assets/js/scripts.bundle.js'], false);
            $write('plugins/global/plugins.bundle.rtl.css');
            $this->get(route('login'))->assertOk()
                ->assertSee('backend/assets/plugins/global/plugins.bundle.rtl.css', false)
                ->assertSee('backend/assets/css/style.bundle.rtl.css', false)
                ->assertDontSee('backend/assets/css/style.bundle.css', false)
                ->assertDontSee('compiled/js/app.js', false);
            File::delete($root.'js/scripts.bundle.js');
            $this->get(route('login'))->assertOk()->assertDontSee('plugins.bundle.js', false);
        } finally {
            $this->app->usePublicPath($originalPublic);
            File::deleteDirectory($fixture);
        }
    }

    public function test_admin_is_guarded_and_only_owner_can_manage_users(): void
    {
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
        $regular = $this->account('regular@example.test');
        $this->actingAs($regular)->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->post(route('admin.users.store'), [])->assertForbidden();

        $manager = $this->account('manager@example.test', 'admin');
        $this->actingAs($manager)->get(route('admin.dashboard'))->assertOk()->assertDontSee('href="'.route('admin.users.index').'"', false);
        $this->get(route('admin.users.index'))->assertForbidden();
        $owner = $this->account('owner@example.test', 'super admin');
        $this->actingAs($owner)->get(route('admin.dashboard'))->assertOk()->assertSee('href="'.route('admin.users.index').'"', false)
            ->assertSee('id="kt_aside"', false)->assertSee('id="kt_wrapper"', false)->assertSee('id="kt_aside_toggle"', false);
        $this->get(route('admin.users.index'))->assertOk()->assertSee('regular@example.test');
        $this->get(route('admin.users.create'))->assertOk()->assertSee('افزودن کاربر');
        $this->get(route('admin.users.edit', $owner->id))->assertForbidden();
        $this->put(route('admin.users.update', $owner->id), ['status' => 'inactive'])->assertForbidden();
        $this->assertSame('active', $owner->fresh()->status);
        $this->assertFalse(Route::has('admin.users.show'));
        $owner->forceFill(['status' => 'inactive'])->save();
        $this->actingAs($owner->fresh())->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_admin_can_create_update_verify_and_delete_users_using_package_actions(): void
    {
        $owner = $this->account('owner@example.test', 'super admin');
        $this->seed();
        $this->actingAs($owner);
        $this->post(route('admin.users.store'), [
            'name' => 'Created Account',
            'email' => 'created@example.test',
            'password' => 'Fixture-Strong42!',
            'password_confirmation' => 'Fixture-Strong42!',
            'status' => 'active',
            'roles' => ['user'],
        ])->assertRedirect(route('admin.users.index'))->assertSessionHas('success');
        $created = UserModel::where('email', 'created@example.test')->firstOrFail();
        $this->assertTrue($created->hasRole('user'));
        $this->assertTrue(Hash::check('Fixture-Strong42!', $created->password));
        $this->get(route('admin.users.edit', $created->id))->assertOk()->assertSee('Created Account');
        $this->put(route('admin.users.update', $created->id), [
            'name' => 'Updated Account',
            'email' => 'created@example.test',
            'status' => 'inactive',
            'roles' => ['user'],
            'bio' => 'Fixture profile',
        ])->assertRedirect(route('admin.users.index'))->assertSessionHas('success');
        $this->assertDatabaseHas('users', ['id' => $created->id, 'name' => 'Updated Account', 'status' => 'inactive', 'bio' => 'Fixture profile']);
        $this->from(route('admin.users.index'))->patch(route('admin.users.manualVerify', $created->id))->assertRedirect(route('admin.users.index'));
        $this->assertNotNull($created->fresh()->email_verified_at);
        $this->delete(route('admin.users.destroy', $created->id))->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseMissing('users', ['id' => $created->id]);
    }

    public function test_invalid_roles_and_passwords_are_rejected_without_writing(): void
    {
        $owner = $this->account('owner@example.test', 'super admin');
        $this->actingAs($owner)->from(route('admin.users.create'))->post(route('admin.users.store'), [
            'name' => 'Invalid Account', 'email' => 'invalid@example.test',
            'status' => 'active', 'roles' => ['not-a-real-role'],
            'password' => 'weakpass', 'password_confirmation' => 'weakpass',
        ])->assertSessionHasErrors(['roles.0', 'password'])->assertSessionMissing('_old_input.password');
        $this->assertDatabaseMissing('users', ['email' => 'invalid@example.test']);
    }

    public function test_profile_photo_uses_existing_media_collection(): void
    {
        Storage::fake('public');
        $owner = $this->account('owner@example.test', 'super admin');
        $this->actingAs($owner)->from(route('admin.users.profile'))->patch(route('admin.users.photo'), [
            'avatar' => UploadedFile::fake()->image('fixture.png', 100, 100),
        ])->assertRedirect(route('admin.users.profile'))->assertSessionHas('success');
        $this->assertTrue($owner->fresh()->hasMedia('avatar'));
    }

    public function test_profile_settings_ignore_privileged_fields_and_password_requires_current_password(): void
    {
        $owner = $this->account('owner@example.test', 'super admin');
        $this->actingAs($owner)->get(route('admin.users.profile'))->assertOk()->assertSee('تغییر رمز عبور');
        $this->from(route('admin.users.profile'))->post(route('admin.users.profile.update'), [
            'name' => 'Updated Owner', 'username' => 'owner-safe',
            'email' => 'spoofed@example.test', 'status' => 'ban', 'roles' => ['user'], 'bio' => 'About owner',
        ])->assertRedirect(route('admin.users.profile'))->assertSessionHas('success');
        $this->assertDatabaseHas('users', ['id' => $owner->id, 'name' => 'Updated Owner', 'email' => 'owner@example.test', 'status' => 'active']);
        $this->assertTrue($owner->fresh()->hasRole('super admin'));

        $this->from(route('admin.users.profile'))->put(route('admin.users.profile.password'), [
            'current_password' => 'wrong', 'password' => 'Fixture-New42!', 'password_confirmation' => 'Fixture-New42!',
        ])->assertSessionHasErrorsIn('updatePassword', 'current_password');
        $this->from(route('admin.users.profile'))->put(route('admin.users.profile.password'), [
            'current_password' => 'Fixture-Current42!', 'password' => 'Fixture-New42!', 'password_confirmation' => 'Fixture-New42!',
        ])->assertRedirect(route('admin.users.profile'))->assertSessionHas('status', 'password-updated');
        $this->assertTrue(Hash::check('Fixture-New42!', $owner->fresh()->password));
    }
}
