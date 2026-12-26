<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Sidebar;

use Studiobarg\Common\Application\DTO\SidebarMenuItemDto;

/**
 * User Module Sidebar Menu Provider
 * 
 * Provides sidebar menu items for the User module.
 */
final class UserSidebarMenuProvider
{
    /**
     * Get sidebar menu item for User module
     */
    public function getMenuItem(): SidebarMenuItemDto
    {
        return new SidebarMenuItemDto(
            key: 'users',
            title: 'کاربران',
            icon: 'micon dw dw-user',
            permission: ['manage users', 'manage-users'],
            order: 90,
            children: [
                new SidebarMenuItemDto(
                    key: 'admin.users.index',
                    title: 'لیست کاربران',
                    route: 'admin.users.index',
                    icon: 'micon dw dw-list',
                    permission: ['manage users', 'manage-users', 'view users']
                ),
                new SidebarMenuItemDto(
                    key: 'admin.users.create',
                    title: 'افزودن کاربر',
                    route: 'admin.users.create',
                    icon: 'micon dw dw-add',
                    permission: ['manage users', 'manage-users', 'create users']
                ),
            ]
        );
    }

    /**
     * Get sidebar menu items for User module (backward compatibility)
     * 
     * @return array
     */
    public function getMenuItems(): array
    {
        return [$this->getMenuItem()->toArray()];
    }
}
