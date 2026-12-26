<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Domain\Exceptions;

use Exception;

/**
 * PermissionNameAlreadyExistsException
 * 
 * Thrown when trying to create a permission with a name that already exists.
 */
class PermissionNameAlreadyExistsException extends Exception
{
    public function __construct(string $name, string $guardName = 'web')
    {
        parent::__construct("Permission '{$name}' with guard '{$guardName}' already exists.");
    }
}

