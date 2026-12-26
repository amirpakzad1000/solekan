<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Domain\Events;

use DateTimeImmutable;
use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;

/**
 * RolePermissionsSynced Domain Event
 * 
 * Dispatched synchronously when permissions of a role are synchronized.
 * Serves as the domain trigger for surgical cache invalidation,
 * guaranteeing Immediate Consistency for security/ACL.
 */
final class RolePermissionsSynced
{
    public readonly DateTimeImmutable $occurredOn;

    /**
     * @param string $roleId
     * @param string $roleName
     * @param array<string> $permissionNames
     * @param AuthContext|null $context
     */
    public function __construct(
        public readonly string $roleId,
        public readonly string $roleName,
        public readonly array $permissionNames,
        public readonly ?AuthContext $context = null
    ) {
        $this->occurredOn = new DateTimeImmutable();
    }
}

