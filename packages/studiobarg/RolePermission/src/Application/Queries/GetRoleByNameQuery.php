<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Application\Queries;

/**
 * Get Role By Name Query
 * 
 * Query for retrieving a role by name.
 */
class GetRoleByNameQuery
{
    public function __construct(
        public readonly string $name,
        public readonly string $guardName = 'web'
    ) {}
}

