<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\ViewModels;

use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;

/**
 * UserFormViewModel
 *
 * Presentation ViewModel for Admin User Create & Edit views.
 * Integrates optionally with RolePermission when installed and bound,
 * while remaining completely functional standalone.
 */
final class UserFormViewModel
{
    /** @var array<int, object> */
    private array $roles = [];

    /** @var array<int, string> */
    private array $assignedRoleNames = [];

    public function __construct(
        private readonly ?UserModel $user = null,
        private readonly ?object $roleRepository = null
    ) {
        $this->loadRoles();
        $this->loadAssignedRoleNames();
    }

    public function user(): ?UserModel
    {
        return $this->user;
    }

    public function isEdit(): bool
    {
        return $this->user !== null && $this->user->exists;
    }

    /**
     * @return array<int, object>
     */
    public function roles(): array
    {
        return $this->roles;
    }

    public function hasRole(mixed $roleName): bool
    {
        $roleStr = is_object($roleName) && method_exists($roleName, 'getValue')
            ? (string) $roleName->getValue()
            : (string) $roleName;

        if (function_exists('app') && app()->bound('request')) {
            $oldRoles = old('roles');
            if (is_array($oldRoles)) {
                return in_array($roleStr, $oldRoles, true);
            }

            $oldRole = old('role');
            if (is_string($oldRole) && $oldRole !== '') {
                return $oldRole === $roleStr;
            }
        }

        return in_array($roleStr, $this->assignedRoleNames, true);
    }

    /**
     * @return array<string, string>
     */
    public function statuses(): array
    {
        return [
            UserModel::STATUS_ACTIVE   => 'فعال',
            UserModel::STATUS_INACTIVE => 'غیرفعال',
            UserModel::STATUS_BAN      => 'مسدود',
        ];
    }

    public function isStatusSelected(string $status): bool
    {
        if (function_exists('app') && app()->bound('request')) {
            $oldStatus = old('status');
            if ($oldStatus !== null) {
                return $oldStatus === $status;
            }
        }

        if ($this->user !== null) {
            return $this->user->status === $status;
        }

        return $status === UserModel::STATUS_ACTIVE;
    }

    private function loadRoles(): void
    {
        $repo = $this->roleRepository;
        if (
            $repo !== null
            && method_exists($repo, 'all')
            && class_exists(\Studiobarg\RolePermission\Application\DTOs\RoleDTO::class)
        ) {
            $entities = $repo->all();
            $this->roles = array_map(
                static fn ($role) => \Studiobarg\RolePermission\Application\DTOs\RoleDTO::fromEntity($role),
                $entities
            );

            return;
        }

        if (function_exists('app') && app()->bound('config')) {
            // Use the configured Spatie model, without requiring the RolePermission module.
            // Only fetch the columns the form renders, and only roles valid for this guard.
            $model = config('permission.models.role', \Spatie\Permission\Models\Role::class);
            $this->roles = $model::query()
                ->where('guard_name', (string) config('user.guard', 'web'))
                ->orderBy('name')
                ->get(['id', 'name', 'guard_name'])
                ->all();
        }
    }

    private function loadAssignedRoleNames(): void
    {
        if ($this->user && method_exists($this->user, 'getRoleNames')) {
            try {
                $this->assignedRoleNames = $this->user->getRoleNames()->all();
            } catch (\Throwable) {
                if ($this->user->relationLoaded('roles')) {
                    $this->assignedRoleNames = $this->user->roles->pluck('name')->all();
                }
            }
        }
    }
}
