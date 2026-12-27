<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Sidebar;

use Studiobarg\Common\Application\DTO\SidebarMenuItemDto;

/**
 * Notification Module Sidebar Menu Provider (Optional Integration).
 * Registered only when Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface is bound.
 */
final class NotificationSidebarMenuProvider
{
    public function getMenuItem(): SidebarMenuItemDto
    {
        return new SidebarMenuItemDto(
            key: 'notifications',
            title: 'اعلان‌ها',
            icon: 'micon dw dw-notification',
            permission: ['manage notifications', 'manage-notifications', 'admin'],
            order: 85,
            children: [
                new SidebarMenuItemDto(
                    key: 'admin.notifications.index',
                    title: 'لیست اعلان‌ها',
                    route: 'admin.notifications.index',
                    icon: 'micon dw dw-list',
                    permission: ['manage notifications', 'manage-notifications', 'admin']
                ),
                new SidebarMenuItemDto(
                    key: 'admin.notifications.create',
                    title: 'ارسال اعلان جدید',
                    route: 'admin.notifications.create',
                    icon: 'micon dw dw-paper-plane',
                    permission: ['manage notifications', 'manage-notifications', 'admin']
                ),
                new SidebarMenuItemDto(
                    key: 'admin.notifications.templates.index',
                    title: 'قالب‌های اعلان',
                    route: 'admin.notifications.templates.index',
                    icon: 'micon dw dw-file',
                    permission: ['manage notifications', 'manage-notifications', 'admin']
                ),
            ]
        );
    }
}
