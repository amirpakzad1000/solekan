<?php

declare(strict_types=1);

namespace Studiobarg\Common\Domain\Contracts;

use Studiobarg\Common\Application\DTO\SidebarMenuItemDto;

/**
 * Open-Closed Contract for managing admin sidebar navigation items.
 */
interface SidebarMenuRegistryInterface
{
    /**
     * Register a new menu item or group into the registry.
     *
     * @param SidebarMenuItemDto|array<string, mixed> $item
     * @param string|null $key
     */
    public function register(SidebarMenuItemDto|array $item, ?string $key = null): void;

    /**
     * Retrieve all registered items, sorted ascending by order.
     *
     * @return array<SidebarMenuItemDto>
     */
    public function getItems(): array;

    /**
     * Retrieve items filtered by authorization permissions and route validity.
     *
     * @param mixed $user Optional authenticatable user (mixed to remain 100% decoupled)
     * @return array<SidebarMenuItemDto>
     */
    public function getFilteredItems(mixed $user = null): array;

    /**
     * Reset all registered items.
     */
    public function clear(): void;
}
