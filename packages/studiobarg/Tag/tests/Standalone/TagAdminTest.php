<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Tests\Standalone;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class TagAdminTest extends TestCase
{
    public function test_opt_in_admin_is_authenticated_authorized_and_honors_route_prefix(): void
    {
        if (is_dir(base_path('modules/studiobarg'))) {
            self::markTestSkipped('Isolated package fixture only.');
        }

        self::assertTrue(Route::has('taxonomy.tags.index'));
        self::assertFalse(Route::has('admin.tags.index'));
        $this->postJson(route('taxonomy.tags.quick-store'), ['name_fa' => 'guest'])->assertUnauthorized();
        $user = \App\Models\User::factory()->create();
        $this->actingAs($user);
        $this->postJson(route('taxonomy.tags.quick-store'), ['name_fa' => 'denied'])->assertForbidden();

        // Simulates the consuming project's explicitly granted permission.
        Gate::before(static fn ($actor) => $actor->id === $user->id ? true : null);
        $this->get(route('taxonomy.tags.create'))->assertOk();
        $this->postJson(route('taxonomy.tags.store'), ['translations' => ['fa' => 'malformed'], 'name_fa' => 'bad'])
            ->assertUnprocessable();
        $this->postJson(route('taxonomy.tags.store'), ['translations' => ['unsupported' => ['name' => 'bad']]])
            ->assertUnprocessable();
        $response = $this->postJson(route('taxonomy.tags.quick-store'), ['name_fa' => 'برچسب', 'name_en' => 'Tag'])->assertCreated();
        $id = $response->json('id');
        $this->get(route('taxonomy.tags.index'))->assertOk()->assertSee('Tag');
        $this->get(route('taxonomy.tags.edit', $id))->assertOk();
        $this->put(route('taxonomy.tags.update', $id), ['translations' => ['en' => ['name' => 'Updated']]])
            ->assertRedirect(route('taxonomy.tags.index'));
        $this->delete(route('taxonomy.tags.destroy', $id))->assertRedirect(route('taxonomy.tags.index'));
        $this->assertDatabaseMissing('tags', ['id' => $id]);
    }
}
