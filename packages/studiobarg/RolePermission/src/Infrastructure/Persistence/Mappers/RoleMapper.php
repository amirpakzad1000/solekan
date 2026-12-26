<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Infrastructure\Persistence\Mappers;

use Studiobarg\RolePermission\Domain\Entities\Role;
use Studiobarg\RolePermission\Domain\ValueObjects\RoleName;
use Studiobarg\RolePermission\Domain\ValueObjects\GuardName;
use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\RoleModel;

final class RoleMapper
{
    public function toDomain(RoleModel $model, ?AuthContext $context = null): Role
    {
        return Role::reconstitute(
            id: $model->id,
            name: RoleName::fromString($model->name),
            guardName: GuardName::fromString($model->guard_name),
            context: $context ?? AuthContext::fromGuard($model->guard_name),
            permissions: $model->permissions->pluck('name')->toArray(),
            createdAt: $model->created_at,
            updatedAt: $model->updated_at
        );
    }

    public function toModel(Role $role, ?RoleModel $model = null): RoleModel
    {
        $model = $model ?? new RoleModel();
        
        $model->id = $role->getId();
        $model->name = $role->getNameValue();
        $model->guard_name = $role->getGuardNameValue();
        
        return $model;
    }
}
