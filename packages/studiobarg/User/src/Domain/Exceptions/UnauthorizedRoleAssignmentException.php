<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\Exceptions;

use DomainException;

/**
 * UnauthorizedRoleAssignmentException
 * 
 * Domain Exception thrown when an unauthorized user attempts Privilege Escalation
 * by assigning or revoking protected roles like 'Super Admin'.
 */
final class UnauthorizedRoleAssignmentException extends DomainException
{
    public function __construct(int $code = 403, string $message = '')
    {
        parent::__construct($message, $code);
    }

    public function getStatusCode(): int
    {
        return (int) $this->getCode();
    }

    public static function forSuperAdminAssignment(): self
    {
        return new self(
            403,
            "Privilege Escalation Protection: You are not authorized to assign or revoke the 'Super Admin' role."
        );
    }

    public static function forRole(string $action, string $roleName): self
    {
        return new self(
            403,
            sprintf("Privilege Escalation Protection: You are not authorized to %s the '%s' role.", $action, $roleName)
        );
    }
}

