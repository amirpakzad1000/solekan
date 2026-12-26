<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\Contracts;

use Studiobarg\User\Domain\Entities\User;

interface AuthManagerInterface
{
    public function login(User $user, string $guard = 'web', bool $remember = false): void;
    public function loginById(string $userId, string $guard = 'web', bool $remember = false): void;
    public function logout(string $guard = 'web'): void;
    public function check(string $guard = 'web'): bool;
    public function id(string $guard = 'web'): ?string;
    public function user(string $guard = 'web'): ?User;
}
