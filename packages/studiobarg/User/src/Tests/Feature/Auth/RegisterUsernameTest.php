<?php

declare(strict_types=1);

namespace Studiobarg\User\Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Studiobarg\User\Infrastructure\Persistence\Models\User;
use Tests\TestCase;

class RegisterUsernameTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_with_username_and_password(): void
    {
        $response = $this->post(route('register.username'), [
            'name' => 'Test User',
            'username' => 'testuser',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(url('/'));
        $this->assertDatabaseHas('users', [
            'username' => 'testuser',
            'name' => 'Test User',
        ]);
        $this->assertAuthenticated();
    }

    public function test_user_cannot_register_with_existing_username(): void
    {
        User::factory()->create([
            'username' => 'testuser',
        ]);

        $response = $this->post(route('register.username'), [
            'name' => 'Test User',
            'username' => 'testuser',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('username');
    }

    public function test_user_cannot_register_with_invalid_username(): void
    {
        $response = $this->post(route('register.username'), [
            'name' => 'Test User',
            'username' => '12', // Too short
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('username');
    }

    public function test_user_cannot_register_with_username_containing_special_chars(): void
    {
        $response = $this->post(route('register.username'), [
            'name' => 'Test User',
            'username' => 'test@user', // Contains @
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('username');
    }
}







