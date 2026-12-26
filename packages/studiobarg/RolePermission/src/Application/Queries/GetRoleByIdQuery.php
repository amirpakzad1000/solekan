<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Application\Queries;

/**
 * Get Role By ID Query
 * 
 * Query for retrieving a role by ID.
 */
class GetRoleByIdQuery
{
    public function __construct(
        public readonly string $roleId
    ) {}
}

