<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Infrastructure\Persistence\Repositories;

use Studiobarg\RolePermission\Domain\Contracts\PermissionRepositoryInterface;
use Studiobarg\RolePermission\Domain\Entities\Permission;
use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;
use Studiobarg\RolePermission\Domain\ValueObjects\PermissionName;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\PermissionModel;
use Studiobarg\RolePermission\Infrastructure\Persistence\Mappers\PermissionMapper;

final class EloquentPermissionRepository implements PermissionRepositoryInterface
{
    public function __construct(
        private readonly PermissionModel $model,
        private readonly PermissionMapper $mapper
    ) {}

    public function all(): array
    {
        return $this->model->all()->map(fn($m) => $this->mapper->toDomain($m))->toArray();
    }

    public function allForContext(AuthContext $context): array
    {
        $guardName = $context->getGuardName();
        $query = $this->model->newQuery();

        if ($guardName !== null) {
            $query->where('guard_name', $guardName);
        }

        return $query->get()->map(fn($m) => $this->mapper->toDomain($m))->toArray();
    }

    public function findById(string $id): ?Permission
    {
        $permissionModel = $this->model->find($id);
        return $permissionModel ? $this->mapper->toDomain($permissionModel) : null;
    }

    public function findByName(PermissionName $name, string $guardName): ?Permission
    {
        $permissionModel = $this->model->where('name', $name->getValue())->where('guard_name', $guardName)->first();
        return $permissionModel ? $this->mapper->toDomain($permissionModel) : null;
    }

    public function save(Permission $permission): void
    {
        $permissionModel = $this->model->find($permission->getId()) ?? new PermissionModel();
        $permissionModel = $this->mapper->toModel($permission, $permissionModel);
        $permissionModel->save();
    }

    public function delete(string $id): void
    {
        $this->model->destroy($id);
    }
}
