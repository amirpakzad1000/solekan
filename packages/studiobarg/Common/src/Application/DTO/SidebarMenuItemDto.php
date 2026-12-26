<?php

declare(strict_types=1);

namespace Studiobarg\Common\Application\DTO;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Route;

final class SidebarMenuItemDto
{
    /**
     * @param string $key Unique identifier for the menu item
     * @param string $title Display title (e.g. 'مقالات')
     * @param string $icon Icon class (e.g. 'micon dw dw-article')
     * @param string|null $route Named route for navigation
     * @param string|null $url Explicit URL path
     * @param string|array<int, string>|null $permission Required permission(s)
     * @param int $order Sort priority index (ascending)
     * @param array<int, SidebarMenuItemDto|array<string, mixed>> $children Sub-menu items
     * @param string|null $badge Optional notification or status badge
     * @param array<string, mixed> $extra Arbitrary extra metadata
     */
    public function __construct(
        public readonly string $key,
        public readonly string $title,
        public readonly string $icon = 'micon dw dw-dot',
        public readonly ?string $route = null,
        public readonly ?string $url = null,
        public readonly string|array|null $permission = null,
        public readonly int $order = 0,
        public readonly array $children = [],
        public readonly ?string $badge = null,
        public readonly array $extra = []
    ) {}

    /**
     * Safely resolve the final URL for this menu item.
     */
    public function resolveUrl(): string
    {
        if (!empty($this->route) && Route::has($this->route)) {
            try {
                return route($this->route);
            } catch (\Throwable) {
                return '#';
            }
        }

        if (!empty($this->url)) {
            return $this->url;
        }

        return '#';
    }

    /**
     * Determine if this menu item has child submenu items.
     */
    public function hasChildren(): bool
    {
        return !empty($this->children);
    }

    /**
     * Get typed child submenu items.
     *
     * @return array<SidebarMenuItemDto>
     */
    public function getChildren(): array
    {
        $result = [];
        foreach ($this->children as $key => $child) {
            if ($child instanceof self) {
                $result[] = $child;
            } elseif (is_array($child)) {
                $result[] = self::fromArray($child, is_string($key) ? $key : null);
            }
        }
        return $result;
    }

    /**
     * Determine if this item or any of its children are currently active.
     */
    public function isActive(?string $currentUrl = null): bool
    {
        $currentUrl ??= url()->current();

        $finalUrl = $this->resolveUrl();
        if ($finalUrl !== '#' && \Illuminate\Support\Str::startsWith($currentUrl, $finalUrl)) {
            return true;
        }

        if (!empty($this->route) && request()->routeIs($this->route)) {
            return true;
        }

        if (!empty($this->extra['active_patterns']) && is_array($this->extra['active_patterns'])) {
            foreach ($this->extra['active_patterns'] as $pattern) {
                if (request()->routeIs((string) $pattern)) {
                    return true;
                }
            }
        }

        foreach ($this->getChildren() as $child) {
            if ($child->isActive($currentUrl)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine if a user is authorized to view this menu item.
     * Decoupled from any concrete user model: accepts any Authenticatable or null.
     * Checks permissions safely per string, catching missing-permission exceptions (fail-closed).
     */
    public function isAccessibleBy(mixed $user = null): bool
    {
        if ($this->permission === null || $this->permission === [] || $this->permission === '') {
            return true;
        }

        if (!$user instanceof Authenticatable && !is_object($user)) {
            return false;
        }

        $superAdminRoles = (array) config('common.sidebar.super_admin_roles', ['super-admin', 'super admin']);
        $superAdminPermissions = (array) config('common.sidebar.super_admin_permissions', ['super admin', 'Super-Admin']);

        // 1. Super-admin bypass: if user has super admin permission or role, grant access
        if (method_exists($user, 'hasPermissionTo')) {
            foreach ($superAdminPermissions as $perm) {
                try {
                    if ($user->hasPermissionTo((string) $perm)) {
                        return true;
                    }
                } catch (\Throwable) {
                    // Ignore missing permission
                }
            }
        }

        if (method_exists($user, 'hasRole')) {
            foreach ($superAdminRoles as $role) {
                try {
                    if ($user->hasRole((string) $role)) {
                        return true;
                    }
                } catch (\Throwable) {
                    // Ignore missing role
                }
            }
        }

        $permissions = is_array($this->permission) ? $this->permission : [$this->permission];

        // 2. Safe per-permission check: iterate each string safely (fail-closed per string)
        foreach ($permissions as $perm) {
            if (!is_string($perm) || trim($perm) === '') {
                continue;
            }

            if (method_exists($user, 'hasAnyPermission')) {
                try {
                    if ($user->hasAnyPermission([$perm])) {
                        return true;
                    }
                } catch (\Throwable) {
                    // Ignore missing permission in database or guard mismatch
                }
            }

            if (method_exists($user, 'hasPermissionTo')) {
                try {
                    if ($user->hasPermissionTo($perm)) {
                        return true;
                    }
                } catch (\Throwable) {
                    // Ignore missing permission in database or guard mismatch
                }
            }

            if (method_exists($user, 'can')) {
                try {
                    if ($user->can($perm)) {
                        return true;
                    }
                } catch (\Throwable) {
                    // Ignore exception
                }
            }
        }

        return false;
    }

    /**
     * Convert DTO to standard sidebar array structure.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'title' => $this->title,
            'icon' => $this->icon,
            'route' => $this->route,
            'url' => $this->url,
            'permission' => $this->permission,
            'order' => $this->order,
            'badge' => $this->badge,
            'children' => array_map(
                static fn (mixed $child): array => $child instanceof self ? $child->toArray() : (array) $child,
                $this->children
            ),
            'extra' => $this->extra,
        ];
    }

    /**
     * Construct DTO from array definition.
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data, ?string $key = null): self
    {
        $children = [];
        if (!empty($data['children']) && is_array($data['children'])) {
            foreach ($data['children'] as $childKey => $child) {
                if ($child instanceof self) {
                    $children[] = $child;
                } elseif (is_array($child)) {
                    $children[] = self::fromArray($child, is_string($childKey) ? $childKey : null);
                }
            }
        }

        $resolvedKey = $key
            ?? (isset($data['key']) ? (string) $data['key'] : null)
            ?? (isset($data['route']) ? (string) $data['route'] : null)
            ?? (isset($data['url']) ? (string) $data['url'] : null)
            ?? uniqid('menu_');

        return new self(
            key: $resolvedKey,
            title: (string) ($data['title'] ?? 'Menu Item'),
            icon: (string) ($data['icon'] ?? 'micon dw dw-dot'),
            route: isset($data['route']) && $data['route'] !== '#' ? (string) $data['route'] : null,
            url: isset($data['url']) ? (string) $data['url'] : null,
            permission: $data['role_permission'] ?? $data['permission'] ?? null,
            order: (int) ($data['order'] ?? 0),
            children: $children,
            badge: isset($data['badge']) ? (string) $data['badge'] : null,
            extra: (array) ($data['extra'] ?? [])
        );
    }
}
