<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Application\Queries;

use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;

/**
 * Get All Permissions Query
 * 
 * Query for retrieving all permissions.
 * Supports both legacy guard-based and context-aware queries.
 */
class GetAllPermissionsQuery
{
    public function __construct(
        public readonly ?string $guardName = null,
        public readonly ?AuthContext $context = null
    ) {}
}

