<?php

declare(strict_types=1);

namespace Studiobarg\Form\Tests\Unit\Presentation\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;
use Studiobarg\Form\Presentation\Policies\FormPolicy;
use Tests\TestCase;

final class FormPolicyTest extends TestCase
{
    public function test_denies_user_without_has_permission_to_method(): void
    {
        $user = new class implements Authenticatable {
            public function getAuthIdentifierName(): string { return 'id'; }
            public function getAuthIdentifier(): mixed { return 1; }
            public function getAuthPasswordName(): string { return 'password'; }
            public function getAuthPassword(): string { return ''; }
            public function getRememberToken(): ?string { return null; }
            public function setRememberToken($value): void {}
            public function getRememberTokenName(): string { return 'remember_token'; }
        };

        $policy = new FormPolicy();
        $form = new EloquentForm();

        $this->assertFalse($policy->viewAny($user));
        $this->assertFalse($policy->view($user, $form));
        $this->assertFalse($policy->create($user));
        $this->assertFalse($policy->update($user, $form));
        $this->assertFalse($policy->delete($user, $form));
        $this->assertFalse($policy->manageFields($user, $form));
        $this->assertFalse($policy->manageSubmissions($user, $form));
    }

    public function test_denies_when_permission_check_throws_and_allows_when_permission_matches(): void
    {
        $throwingUser = new class implements Authenticatable {
            public function getAuthIdentifierName(): string { return 'id'; }
            public function getAuthIdentifier(): mixed { return 1; }
            public function getAuthPasswordName(): string { return 'password'; }
            public function getAuthPassword(): string { return ''; }
            public function getRememberToken(): ?string { return null; }
            public function setRememberToken($value): void {}
            public function getRememberTokenName(): string { return 'remember_token'; }
            public function hasPermissionTo(string $permission): bool
            {
                throw new \RuntimeException('Permission missing');
            }
        };

        $allowedUser = new class implements Authenticatable {
            public function getAuthIdentifierName(): string { return 'id'; }
            public function getAuthIdentifier(): mixed { return 2; }
            public function getAuthPasswordName(): string { return 'password'; }
            public function getAuthPassword(): string { return ''; }
            public function getRememberToken(): ?string { return null; }
            public function setRememberToken($value): void {}
            public function getRememberTokenName(): string { return 'remember_token'; }
            public function hasPermissionTo(string $permission): bool
            {
                return $permission === 'manage forms';
            }
        };

        $policy = new FormPolicy();
        $form = new EloquentForm();

        $this->assertFalse($policy->viewAny($throwingUser));
        $this->assertTrue($policy->viewAny($allowedUser));
        $this->assertTrue($policy->manageSubmissions($allowedUser, $form));
    }
}
