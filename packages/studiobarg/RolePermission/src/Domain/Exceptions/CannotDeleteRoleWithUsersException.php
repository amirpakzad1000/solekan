<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Domain\Exceptions;

use Exception;

/**
 * CannotDeleteRoleWithUsersException
 * 
 * Thrown when trying to delete a role that has users assigned.
 */
class CannotDeleteRoleWithUsersException extends Exception
{
    public function __construct(string $roleName, int $userCount)
    {
        parent::__construct(
            "Cannot delete role '{$roleName}' because it has {$userCount} user(s) assigned."
        );
    }
}

