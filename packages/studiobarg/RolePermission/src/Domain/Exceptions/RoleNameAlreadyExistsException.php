<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Domain\Exceptions;

use Exception;

/**
 * RoleNameAlreadyExistsException
 * 
 * Thrown when trying to create a role with a name that already exists.
 */
class RoleNameAlreadyExistsException extends Exception
{
    public function __construct(string $name, string $guardName = 'web')
    {
        parent::__construct("Role '{$name}' with guard '{$guardName}' already exists.");
    }
}

