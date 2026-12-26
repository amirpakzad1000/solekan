<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Domain\Exceptions;

use Spatie\Permission\Exceptions\UnauthorizedException as SpatieUnauthorizedException;

/**
 * UnauthorizedException
 * 
 * Thrown when an unauthorized domain or application operation is attempted,
 * specifically hardcoded security rules such as Privilege Escalation attempts
 * on protected roles (e.g., 'Super Admin').
 * 
 * Extends Spatie's UnauthorizedException to maintain full interoperability with
 * Laravel's HTTP exception handling (rendering 403 Forbidden).
 */
class UnauthorizedException extends SpatieUnauthorizedException
{
    /**
     * Create an exception for tampering with a protected role.
     */
    public static function forProtectedRole(string $action, string $roleName = 'Super Admin'): self
    {
        return new self(
            403,
            sprintf("Privilege Escalation Protection: You are not authorized to %s the '%s' role.", $action, $roleName)
        );
    }

    /**
     * Create an exception with a custom authorization message.
     */
    public static function custom(string $message): self
    {
        return new self(403, $message);
    }
}

