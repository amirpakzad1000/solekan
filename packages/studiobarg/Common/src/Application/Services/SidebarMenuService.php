<?php

declare(strict_types=1);

namespace Studiobarg\Common\Application\Services;

/**
 * Backward-compatibility wrapper for SidebarMenuService.
 * Inherits the Open-Closed SidebarMenuRegistry without any hardcoded User or Role imports.
 */
class SidebarMenuService extends SidebarMenuRegistry
{
    /**
     * Backward-compatible helper method.
     *
     * @param array<string, mixed> $menus
     * @param mixed $user
     * @return array<SidebarMenuItemDto>
     */
    public function filterMenus(array $menus, mixed $user = null): array
    {
        $this->clear();
        foreach ($menus as $key => $menu) {
            $this->register($menu, is_string($key) ? $key : null);
        }

        return $this->getFilteredItems($user);
    }
}
