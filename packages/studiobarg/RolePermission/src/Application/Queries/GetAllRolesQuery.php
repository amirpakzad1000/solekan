<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Application\Queries;

use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;

/**
 * Get All Roles Query
 * 
 * Query for retrieving all roles.
 * Supports both legacy guard-based and context-aware queries.
 */
class GetAllRolesQuery
{
    public function __construct(
        public readonly ?string $guardName = null,
        public readonly ?AuthContext $context = null
    ) {}
}

