<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Domain\Exceptions;

use Exception;

/**
 * PermissionNotFoundException
 * 
 * Thrown when a permission cannot be found.
 */
class PermissionNotFoundException extends Exception
{
    public static function byId(string $id): self
    {
        return new self("Permission with ID '{$id}' not found.");
    }

    public static function byName(string $name, string $guardName = 'web'): self
    {
        return new self("Permission '{$name}' with guard '{$guardName}' not found.");
    }
}

