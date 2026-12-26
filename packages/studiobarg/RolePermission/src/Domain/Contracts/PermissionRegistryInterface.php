<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Domain\Contracts;

/**
 * Open-Closed Principle (OCP) Permission Registry Port.
 *
 * Host applications and feature modules register their domain permissions
 * here without modifying the core RolePermission package.
 */
interface PermissionRegistryInterface
{
    public function register(
        string $name,
        string $group = 'general',
        ?string $label = null,
        ?string $guard = null
    ): void;

    /**
     * @param array<int|string, string|array{group?: string, label?: string, guard?: string}> $permissions
     */
    public function registerMany(
        array $permissions,
        string $group = 'general',
        ?string $guard = null
    ): void;

    public function registerGroup(string $group, string $title, string $icon = 'dw-folder'): void;

    /**
     * @return array<int, string>
     */
    public function all(?string $guard = null): array;

    /**
     * @return array<string, array{name: string, group: string, label: ?string, guard: string}>
     */
    public function definitions(?string $guard = null): array;

    /**
     * @return array<string, array{title: string, icon: string}>
     */
    public function groups(): array;

    public function groupFor(string $permissionName): string;

    public function labelFor(string $permissionName): ?string;
}
