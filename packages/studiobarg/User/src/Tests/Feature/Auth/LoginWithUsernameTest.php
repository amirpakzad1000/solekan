<?php

declare(strict_types=1);

namespace Studiobarg\User\Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Studiobarg\User\Infrastructure\Persistence\Models\User;
use Tests\TestCase;

class LoginWithUsernameTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_with_username_and_password(): void
    {
        $user = User::factory()->create([
            'username' => 'testuser',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post(route('login.store'), [
            'identifier' => 'testuser',
            'password' => 'password123',
            'remember' => false,
        ]);

        $response->assertRedirect(url('/'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_cannot_login_with_wrong_password(): void
    {
        $user = User::factory()->create([
            'username' => 'testuser',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post(route('login.store'), [
            'identifier' => 'testuser',
            'password' => 'wrongpassword',
        ]);

        $response->assertSessionHasErrors('identifier');
        $this->assertGuest();
    }

    public function test_user_cannot_login_with_nonexistent_username(): void
    {
        $response = $this->post(route('login.store'), [
            'identifier' => 'nonexistent',
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors('identifier');
        $this->assertGuest();
    }
}







