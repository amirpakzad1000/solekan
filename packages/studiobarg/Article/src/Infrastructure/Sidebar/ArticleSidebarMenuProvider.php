<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Sidebar;

use Studiobarg\Common\Application\DTO\SidebarMenuItemDto;

/**
 * Article Module Sidebar Menu Provider
 * 
 * Provides sidebar menu items for the Article module.
 */
final class ArticleSidebarMenuProvider
{
    /**
     * Get sidebar menu item for Article module
     */
    public function getMenuItem(): SidebarMenuItemDto
    {
        return new SidebarMenuItemDto(
            key: 'articles',
            title: 'مقالات',
            icon: 'micon dw dw-article',
            permission: ['manage articles', 'manage-articles', 'manage content', 'manage own post'],
            order: 20,
            children: [
                new SidebarMenuItemDto(
                    key: 'admin.articles.index',
                    title: 'لیست مقالات',
                    route: 'admin.articles.index',
                    icon: 'micon dw dw-list',
                    permission: ['manage articles', 'manage-articles', 'manage content', 'manage own post', 'view-articles']
                ),
                new SidebarMenuItemDto(
                    key: 'admin.articles.health.index',
                    title: 'سلامت محتوای مقالات',
                    route: 'admin.articles.health.index',
                    icon: 'micon dw dw-list',
                    permission: ['manage articles', 'manage-articles', 'manage content', 'manage own post', 'view-articles']
                ),
                new SidebarMenuItemDto(
                    key: 'admin.articles.workflow.index',
                    title: 'گردش کار و انتشار',
                    route: 'admin.articles.workflow.index',
                    icon: 'micon dw dw-list',
                    permission: ['manage articles', 'manage content', 'manage own post']
                ),
                new SidebarMenuItemDto(
                    key: 'admin.articles.create',
                    title: 'افزودن مقاله',
                    route: 'admin.articles.create',
                    icon: 'micon dw dw-add',
                    permission: ['manage articles', 'manage-articles', 'manage content', 'manage own post', 'create-articles']
                ),
                new SidebarMenuItemDto(
                    key: 'admin.articles.tags.index',
                    title: 'برچسب‌های مقالات',
                    route: 'admin.articles.tags.index',
                    icon: 'micon dw dw-tag',
                    permission: ['manage articles', 'manage-articles', 'manage content']
                ),
                new SidebarMenuItemDto(
                    key: 'admin.articles.trash',
                    title: 'سطل زباله',
                    route: 'admin.articles.trash',
                    icon: 'micon dw dw-delete',
                    permission: ['manage articles', 'manage-articles', 'manage content', 'delete-articles']
                ),
                new SidebarMenuItemDto(
                    key: 'admin.missing-translations.index',
                    title: 'گزارش ترجمه‌های مفقود EN',
                    route: 'admin.missing-translations.index',
                    icon: 'micon dw dw-translate',
                    permission: ['manage articles', 'manage-articles', 'manage content']
                ),
            ]
        );
    }

    /**
     * Legacy array format for backward compatibility
     */
    public function getMenuItems(): array
    {
        return [$this->getMenuItem()->toArray()];
    }
}
