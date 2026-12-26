<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Application\Queries;

/**
 * Get Permission By ID Query
 * 
 * Query for retrieving a permission by ID.
 */
class GetPermissionByIdQuery
{
    public function __construct(
        public readonly string $permissionId
    ) {}
}

