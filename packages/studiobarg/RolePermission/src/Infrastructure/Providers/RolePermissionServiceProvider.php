<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Infrastructure\Providers;

use Studiobarg\RolePermission\Providers\RolePermissionServiceProvider as BaseRolePermissionServiceProvider;

/**
 * Backward compatibility alias for RolePermissionServiceProvider
 *
 * @deprecated Use Studiobarg\RolePermission\Providers\RolePermissionServiceProvider instead.
 */
class RolePermissionServiceProvider extends BaseRolePermissionServiceProvider
{
}
