<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Infrastructure\Services;

use Studiobarg\RolePermission\Domain\Contracts\PermissionRegistryInterface;

final class ConfigPermissionRegistry implements PermissionRegistryInterface
{
    /**
     * @var array<string, array{name: string, group: string, label: ?string, guard: string}>
     */
    private array $definitions = [];

    /**
     * @var array<string, array{title: string, icon: string}>
     */
    private array $groups = [];

    public function __construct(
        private readonly string $defaultGuard = 'web',
        array $defaultPermissions = [],
        array $configuredPermissions = [],
        array $groups = []
    ) {
        foreach ($groups as $key => $meta) {
            if (is_string($key) && is_array($meta)) {
                $this->registerGroup(
                    $key,
                    (string) ($meta['title'] ?? $key),
                    (string) ($meta['icon'] ?? 'dw-folder')
                );
            }
        }

        $this->registerMany($defaultPermissions, 'security', $this->defaultGuard);
        $this->registerMany($configuredPermissions, 'general', $this->defaultGuard);
    }

    public function register(
        string $name,
        string $group = 'general',
        ?string $label = null,
        ?string $guard = null
    ): void {
        $normalized = trim($name);
        if ($normalized === '') {
            return;
        }

        $guardName = $guard ?? $this->defaultGuard;
        $key = "{$guardName}:{$normalized}";

        $this->definitions[$key] = [
            'name'  => $normalized,
            'group' => $group !== '' ? $group : 'general',
            'label' => $label,
            'guard' => $guardName,
        ];
    }

    public function registerMany(
        array $permissions,
        string $group = 'general',
        ?string $guard = null
    ): void {
        foreach ($permissions as $key => $value) {
            if (is_int($key) && is_string($value)) {
                $this->register($value, $group, null, $guard);
            } elseif (is_string($key) && is_string($value)) {
                // Support ['perm.name' => 'group'] or ['perm.name' => 'Label'] cleanly:
                // if $value matches a registered group key or simple word without spaces while $group is 'security'/'general'
                if (isset($this->groups[$value])) {
                    $this->register($key, $value, null, $guard);
                } else {
                    $this->register($key, $group, $value, $guard);
                }
            } elseif (is_string($key) && is_array($value)) {
                $this->register(
                    $key,
                    (string) ($value['group'] ?? $group),
                    isset($value['label']) ? (string) $value['label'] : null,
                    isset($value['guard']) ? (string) $value['guard'] : $guard
                );
            }
        }
    }

    public function registerGroup(string $group, string $title, string $icon = 'dw-folder'): void
    {
        $this->groups[$group] = [
            'title' => $title,
            'icon'  => $icon,
        ];
    }

    public function all(?string $guard = null): array
    {
        return array_values(array_unique(array_map(
            static fn (array $def): string => $def['name'],
            $this->definitions($guard)
        )));
    }

    public function definitions(?string $guard = null): array
    {
        if ($guard === null) {
            return $this->definitions;
        }

        return array_filter(
            $this->definitions,
            static fn (array $def): bool => $def['guard'] === $guard
        );
    }

    public function groups(): array
    {
        return $this->groups;
    }

    public function groupFor(string $permissionName): string
    {
        foreach ($this->definitions as $def) {
            if ($def['name'] === $permissionName) {
                return $def['group'];
            }
        }

        if (str_contains($permissionName, '.')) {
            $prefix = explode('.', $permissionName, 2)[0];
            if (isset($this->groups[$prefix])) {
                return $prefix;
            }
        }

        return 'general';
    }

    public function labelFor(string $permissionName): ?string
    {
        foreach ($this->definitions as $def) {
            if ($def['name'] === $permissionName && $def['label'] !== null) {
                return $def['label'];
            }
        }

        return null;
    }
}
