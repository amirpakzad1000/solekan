<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Infrastructure\Persistence\Mappers;

use Studiobarg\RolePermission\Domain\Entities\Permission;
use Studiobarg\RolePermission\Domain\ValueObjects\PermissionName;
use Studiobarg\RolePermission\Domain\ValueObjects\GuardName;
use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\PermissionModel;

final class PermissionMapper
{
    public function toDomain(PermissionModel $model): Permission
    {
        return Permission::reconstitute(
            id: $model->id,
            name: PermissionName::fromString($model->name),
            guardName: GuardName::fromString($model->guard_name),
            context: AuthContext::fromGuard($model->guard_name),
            createdAt: $model->created_at,
            updatedAt: $model->updated_at
        );
    }

    public function toModel(Permission $permission, ?PermissionModel $model = null): PermissionModel
    {
        $model = $model ?? new PermissionModel();
        
        $model->id = $permission->getId();
        $model->name = $permission->getNameValue();
        $model->guard_name = $permission->getGuardNameValue();
        
        return $model;
    }
}
