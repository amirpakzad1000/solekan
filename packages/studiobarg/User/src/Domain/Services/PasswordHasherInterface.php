<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\Services;

/**
 * Domain Service Interface: Password Hasher
 * 
 * Abstraction for password hashing operations.
 */
interface PasswordHasherInterface
{
    /**
     * Hash a plain password
     */
    public function hash(string $plainPassword): string;

    /**
     * Verify a plain password against a hash
     */
    public function verify(string $plainPassword, string $hash): bool;
}

