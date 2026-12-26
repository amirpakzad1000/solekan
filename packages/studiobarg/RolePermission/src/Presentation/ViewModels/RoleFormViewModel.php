<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Presentation\ViewModels;

use Studiobarg\RolePermission\Application\DTOs\PermissionDTO;
use Studiobarg\RolePermission\Application\DTOs\RoleDTO;
use Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface;
use Studiobarg\RolePermission\Domain\ValueObjects\PermissionName;

/**
 * Role Form View Model
 *
 * Aggregates permissions, groups them via PermissionRegistryInterface / config,
 * resolves localized UI labels, and determines selection state.
 */
final class RoleFormViewModel
{
    private const DEFAULT_GROUPS = [
        'security' => ['title' => 'امنیت و دسترسی‌های کلیدی', 'icon' => 'dw-shield'],
        'users'    => ['title' => 'مدیریت کاربران و دسترسی‌ها', 'icon' => 'dw-user1'],
        'general'  => ['title' => 'عمومی و سایر امکانات', 'icon' => 'dw-folder'],
    ];

    /**
     * @param RoleDTO|null $role
     * @param array<PermissionDTO|string> $permissions
     */
    public function __construct(
        public readonly ?RoleDTO $role = null,
        public readonly array $permissions = [],
        private readonly ?PermissionRegistryInterface $registry = null
    ) {
    }

    public static function forCreate(array $permissions, ?PermissionRegistryInterface $registry = null): self
    {
        return new self(role: null, permissions: $permissions, registry: $registry);
    }

    public static function forEdit(RoleDTO $role, array $permissions, ?PermissionRegistryInterface $registry = null): self
    {
        return new self(role: $role, permissions: $permissions, registry: $registry);
    }

    public function isEdit(): bool
    {
        return $this->role !== null;
    }

    public function getRoleName(): string
    {
        return $this->role?->getNameValue() ?? '';
    }

    public function getRoleId(): string
    {
        return $this->role?->id ?? '';
    }

    public function isSuperAdmin(): bool
    {
        return $this->role !== null && $this->role->getName()->isSuperAdmin();
    }

    /**
     * Group permissions logically by registered module/group metadata.
     *
     * @return array<string, array{title: string, icon: string, permissions: array<PermissionDTO|string>}>
     */
    public function getGroupedPermissions(): array
    {
        $grouped = [];
        $groupsMeta = $this->resolveGroupsMetadata();

        foreach ($this->permissions as $permission) {
            $permName = $this->extractPermissionName($permission);
            $moduleKey = $this->resolveModuleKey($permName);

            if (!isset($grouped[$moduleKey])) {
                $meta = $groupsMeta[$moduleKey] ?? ['title' => ucfirst($moduleKey), 'icon' => 'dw-folder'];
                $grouped[$moduleKey] = [
                    'title'       => (string) ($meta['title'] ?? $moduleKey),
                    'icon'        => (string) ($meta['icon'] ?? 'dw-folder'),
                    'permissions' => [],
                ];
            }

            $grouped[$moduleKey]['permissions'][] = $permission;
        }

        return $grouped;
    }

    public function hasPermission(string|PermissionDTO|PermissionName $permission): bool
    {
        $name = $this->extractPermissionName($permission);

        if (function_exists('app') && app()->bound('request')) {
            $oldPermissions = old('permissions');
            if (is_array($oldPermissions)) {
                return in_array($name, $oldPermissions, true) || array_key_exists($name, $oldPermissions);
            }
        }

        if ($this->role !== null) {
            return $this->role->hasPermissionTo($name);
        }

        return false;
    }

    public function getPermissionLabel(string|PermissionDTO|PermissionName $permission): string
    {
        $name = $this->extractPermissionName($permission);

        if ($this->registry !== null) {
            $label = $this->registry->labelFor($name);
            if ($label !== null && $label !== '') {
                return $label;
            }
        }

        if (function_exists('trans')) {
            $translationKey = 'RolePermission::permissions.' . $name;
            $translated = trans($translationKey);

            if ($translated !== $translationKey && !empty($translated)) {
                return (string) $translated;
            }
        }

        return $name;
    }

    /**
     * @return array<string, array{title: string, icon: string}>
     */
    private function resolveGroupsMetadata(): array
    {
        $meta = self::DEFAULT_GROUPS;

        if (function_exists('app') && app()->bound('config')) {
            $configured = config('role-permission.groups', []);
            if (is_array($configured)) {
                $meta = array_merge($meta, $configured);
            }
        }

        if ($this->registry !== null) {
            $meta = array_merge($meta, $this->registry->groups());
        }

        return $meta;
    }

    private function resolveModuleKey(string $permissionName): string
    {
        if ($this->registry !== null) {
            $registeredGroup = $this->registry->groupFor($permissionName);
            if ($registeredGroup !== 'general') {
                return $registeredGroup;
            }
        }

        $lower = strtolower(trim($permissionName));

        if ($lower === 'super admin' || str_contains($lower, 'role_permission')) {
            return 'security';
        }

        if (str_contains($lower, 'user')) {
            return 'users';
        }

        if (str_contains($lower, '.')) {
            return explode('.', $lower, 2)[0];
        }

        if (str_starts_with($lower, 'manage ')) {
            return trim(substr($lower, 7));
        }

        if (str_starts_with($lower, 'view ')) {
            return trim(substr($lower, 5));
        }

        return 'general';
    }

    private function extractPermissionName(string|PermissionDTO|PermissionName $permission): string
    {
        if ($permission instanceof PermissionDTO) {
            return $permission->getNameValue();
        }

        if ($permission instanceof PermissionName) {
            return $permission->getValue();
        }

        return $permission;
    }
}
