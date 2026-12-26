<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Domain\Exceptions;

use Exception;

/**
 * RoleNotFoundException
 * 
 * Thrown when a role cannot be found.
 */
class RoleNotFoundException extends Exception
{
    public static function byId(string $id): self
    {
        return new self("Role with ID '{$id}' not found.");
    }

    public static function byName(string $name, string $guardName = 'web'): self
    {
        return new self("Role '{$name}' with guard '{$guardName}' not found.");
    }
}

