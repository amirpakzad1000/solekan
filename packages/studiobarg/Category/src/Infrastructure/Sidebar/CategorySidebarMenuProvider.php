<?php

declare(strict_types=1);

namespace Studiobarg\Category\Infrastructure\Sidebar;

use Studiobarg\Common\Application\DTO\SidebarMenuItemDto;

final class CategorySidebarMenuProvider
{
    public function getMenuItem(): SidebarMenuItemDto
    {
        $permissions = (array) config('category.permissions.manage', [
            'manage categories',
            'manage-categories',
            'manage content',
        ]);

        return new SidebarMenuItemDto(
            key: 'categories',
            title: __('category::category.sidebar_title'),
            icon: 'micon dw dw-folder',
            permission: $permissions,
            order: (int) config('category.sidebar.order', 30),
            children: [
                new SidebarMenuItemDto(
                    key: 'admin.category.index',
                    title: __('category::category.list_title'),
                    route: config('category.route_name_prefix', 'admin.category.') . 'index',
                    icon: 'micon dw dw-folder',
                    permission: array_values(array_unique(array_merge($permissions, ['view-categories']))),
                ),
            ]
        );
    }
}
