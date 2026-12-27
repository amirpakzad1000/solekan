<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Infrastructure\Sidebar;

use Studiobarg\Common\Application\DTO\SidebarMenuItemDto;

/**
 * Portfolio Module Sidebar Menu Provider
 *
 * Provides sidebar menu items for the Portfolio module.
 */
final class PortfolioSidebarMenuProvider
{
    public const PERMISSION_MANAGE_PORTFOLIOS = 'manage portfolios';

    /**
     * Get sidebar menu item for Portfolio module
     */
    public function getMenuItem(): SidebarMenuItemDto
    {
        return new SidebarMenuItemDto(
            key: 'portfolios',
            title: 'نمونه‌کارها',
            icon: 'micon dw dw-portfolio',
            permission: [self::PERMISSION_MANAGE_PORTFOLIOS, 'manage-portfolios', 'manage content'],
            order: 50,
            children: [
                new SidebarMenuItemDto(
                    key: 'admin.portfolios.index',
                    title: 'لیست نمونه‌کارها',
                    route: 'admin.portfolios.index',
                    icon: 'micon dw dw-list',
                    permission: [self::PERMISSION_MANAGE_PORTFOLIOS, 'manage-portfolios', 'manage content']
                ),
                new SidebarMenuItemDto(
                    key: 'admin.portfolios.create',
                    title: 'افزودن نمونه‌کار',
                    route: 'admin.portfolios.create',
                    icon: 'micon dw dw-add',
                    permission: [self::PERMISSION_MANAGE_PORTFOLIOS, 'manage-portfolios', 'manage content']
                ),
                new SidebarMenuItemDto(
                    key: 'admin.portfolios.trash',
                    title: 'سطل زباله',
                    route: 'admin.portfolios.trash',
                    icon: 'micon dw dw-delete',
                    permission: [self::PERMISSION_MANAGE_PORTFOLIOS, 'manage-portfolios', 'manage content']
                ),
            ]
        );
    }

    /**
     * Get sidebar menu items for Portfolio module (backward compatibility)
     *
     * @return array
     */
    public function getMenuItems(): array
    {
        return [$this->getMenuItem()->toArray()];
    }
}
