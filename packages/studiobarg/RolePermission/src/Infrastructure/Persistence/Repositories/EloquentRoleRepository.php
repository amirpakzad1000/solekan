<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Infrastructure\Persistence\Repositories;

use Studiobarg\RolePermission\Domain\Contracts\RoleRepositoryInterface;
use Studiobarg\RolePermission\Domain\Entities\Role;
use Studiobarg\RolePermission\Domain\ValueObjects\RoleName;
use Studiobarg\RolePermission\Domain\ValueObjects\AuthContext;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\RoleModel;
use Studiobarg\RolePermission\Infrastructure\Persistence\Mappers\RoleMapper;

/** Guard is the persisted authorization boundary; request context type is presentation metadata. */
final class EloquentRoleRepository implements RoleRepositoryInterface
{
    public function __construct(
        private readonly RoleModel $model,
        private readonly RoleMapper $mapper
    ) {}

    public function all(): array
    {
        return $this->model->newQuery()->with('permissions')->get()
            ->map(fn ($model) => $this->mapper->toDomain($model))->all();
    }

    public function allForContext(AuthContext $context): array
    {
        return $this->model->newQuery()->where('guard_name', $context->getGuardName())
            ->with('permissions')->get()
            ->map(fn ($model) => $this->mapper->toDomain($model, $context))->all();
    }

    public function findById(string $id): ?Role
    {
        $model = $this->model->newQuery()->with('permissions')->find($id);
        return $model ? $this->mapper->toDomain($model) : null;
    }

    public function findByName(RoleName|string $name, string $guardName): ?Role
    {
        return $this->findByNameForContext($name, AuthContext::fromGuard($guardName));
    }

    public function findByNameForContext(RoleName|string $name, AuthContext $context): ?Role
    {
        $model = $this->model->newQuery()->with('permissions')
            ->where('name', $name instanceof RoleName ? $name->getValue() : $name)
            ->where('guard_name', $context->getGuardName())->first();

        return $model ? $this->mapper->toDomain($model, $context) : null;
    }

    public function save(Role $role): Role
    {
        $model = $this->model->newQuery()->find($role->getId()) ?? new RoleModel();
        $model = $this->mapper->toModel($role, $model);
        $model->save();

        return $this->mapper->toDomain($model->load('permissions'), $role->getContext());
    }

    public function delete(string $id): void
    {
        $this->model->destroy($id);
    }

    public function syncPermissions(string $roleId, array $permissionNames): void
    {
        $this->model->newQuery()->findOrFail($roleId)->syncPermissions($permissionNames);
    }

    public function nameExistsForContext(RoleName|string $name, AuthContext $context, ?string $excludeId = null): bool
    {
        return $this->model->newQuery()
            ->where('name', $name instanceof RoleName ? $name->getValue() : $name)
            ->where('guard_name', $context->getGuardName())
            ->when($excludeId !== null, fn ($query) => $query->whereKeyNot($excludeId))
            ->exists();
    }

    public function hasUsers(string $roleId): bool
    {
        // Check assignments across all authenticatable models, not a particular User class.
        return $this->model->getConnection()
            ->table(config('permission.table_names.model_has_roles'))
            ->where(config('permission.column_names.role_pivot_key') ?: 'role_id', $roleId)
            ->exists();
    }
}
