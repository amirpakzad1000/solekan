<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_packages_migrate_and_registration_is_closed(): void
    {
        $this->artisan('solekan:check')->assertSuccessful();
        $this->assertSame(UserModel::class, config('auth.providers.users.model'));
        foreach (['users', 'roles', 'permissions', 'articles', 'media', 'slugs', 'tags', 'settings', 'pages', 'team_members', 'forms', 'notification_messages', 'seo_gsc_days'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table: {$table}");
        }
        $this->get('/')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Fixture Guest',
            'email' => 'guest@example.test',
            'password' => 'Fixture-only-passphrase-2026',
            'password_confirmation' => 'Fixture-only-passphrase-2026',
        ])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'guest@example.test']);
    }

    public function test_preflight_rejects_legacy_integer_identity_without_changing_it(): void
    {
        $original = DB::getDefaultConnection();
        config(['database.connections.legacy_identity_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        DB::setDefaultConnection('legacy_identity_test');
        try {
            Schema::create('users', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
            });
            DB::table('users')->insert(['name' => 'Legacy fixture']);
            $this->artisan('solekan:check')->assertFailed();
            $this->assertSame(1, DB::table('users')->count());
        } finally {
            DB::setDefaultConnection($original);
            DB::purge('legacy_identity_test');
        }
    }

    public function test_admin_is_created_with_uuid_and_hashed_password(): void
    {
        $password = 'Fixture-only-passphrase-2026';
        $this->artisan('solekan:admin', ['email' => 'owner@example.test'])
            ->expectsQuestion('Name', 'Fixture Owner')
            ->expectsQuestion('Password (at least 12 characters)', $password)
            ->expectsQuestion('Confirm password', $password)
            ->assertSuccessful();
        $owner = UserModel::query()->where('email', 'owner@example.test')->firstOrFail();
        $this->assertTrue(Str::isUuid($owner->id));
        $this->assertTrue(Hash::check($password, $owner->password));
        $this->assertTrue($owner->hasRole('super admin'));
        $this->assertTrue(Str::isUuid($owner->roles()->firstOrFail()->id));
        $this->post('/login', ['identifier' => $owner->email, 'password' => $password])->assertRedirect();
        $this->assertAuthenticatedAs($owner);
    }
}
