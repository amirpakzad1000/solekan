<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Services;

use Illuminate\Support\Facades\Hash;
use Studiobarg\User\Domain\Services\PasswordHasherInterface;

/**
 * Infrastructure Service: Bcrypt Password Hasher
 * 
 * Implements password hashing using Laravel's Hash facade (Bcrypt).
 */
final class BcryptPasswordHasher implements PasswordHasherInterface
{
    public function hash(string $plainPassword): string
    {
        return Hash::make($plainPassword);
    }

    public function verify(string $plainPassword, string $hash): bool
    {
        return Hash::check($plainPassword, $hash);
    }
}

