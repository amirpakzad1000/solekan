<?php

declare(strict_types=1);

namespace Studiobarg\Common\Application\Services;

use Illuminate\Support\Facades\Route;
use Studiobarg\Common\Application\DTO\SidebarMenuItemDto;
use Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface;

/**
 * Central registry for dynamic admin sidebar menu items (Open-Closed Principle).
 * Fully decoupled from concrete User models and domain modules.
 */
class SidebarMenuRegistry implements SidebarMenuRegistryInterface
{
    /**
     * @var array<string, SidebarMenuItemDto>
     */
    protected array $items = [];

    /**
     * Register a menu item or hierarchy into the registry.
     *
     * @param SidebarMenuItemDto|array<string, mixed> $item
     * @param string|null $key
     */
    public function register(SidebarMenuItemDto|array $item, ?string $key = null): void
    {
        $dto = $item instanceof SidebarMenuItemDto ? $item : SidebarMenuItemDto::fromArray($item, $key);
        $this->items[$dto->key] = $dto;
    }

    /**
     * Retrieve all items sorted by order index ascending.
     *
     * @return array<SidebarMenuItemDto>
     */
    public function getItems(): array
    {
        $items = array_values($this->items);

        usort($items, static fn (SidebarMenuItemDto $a, SidebarMenuItemDto $b): int => $a->order <=> $b->order);

        return $items;
    }

    /**
     * Retrieve items filtered by authorization permissions and valid routes.
     *
     * @param mixed $user Authenticatable user or null
     * @return array<SidebarMenuItemDto>
     */
    public function getFilteredItems(mixed $user = null): array
    {
        $filtered = [];

        foreach ($this->getItems() as $item) {
            // Check permission
            if (!$item->isAccessibleBy($user)) {
                continue;
            }

            // Check parent route validity (if route specified and not '#')
            if (!empty($item->route) && $item->route !== '#' && !Route::has($item->route)) {
                continue;
            }

            // Filter children if present
            $filteredChildren = [];
            if (!empty($item->children)) {
                foreach ($item->children as $child) {
                    $childDto = $child instanceof SidebarMenuItemDto ? $child : SidebarMenuItemDto::fromArray($child);

                    if (!$childDto->isAccessibleBy($user)) {
                        continue;
                    }

                    if (!empty($childDto->route) && $childDto->route !== '#' && !Route::has($childDto->route)) {
                        continue;
                    }

                    $filteredChildren[] = $childDto;
                }

                // If all children were filtered out, only keep parent if parent has its own valid route/url
                if (empty($filteredChildren)) {
                    $hasOwnRoute = !empty($item->route) && $item->route !== '#' && Route::has($item->route);
                    $hasOwnUrl = !empty($item->url) && $item->url !== '#';

                    if (!$hasOwnRoute && !$hasOwnUrl) {
                        continue;
                    }
                }
            }

            // Create new DTO copy with filtered children
            $filtered[] = new SidebarMenuItemDto(
                key: $item->key,
                title: $item->title,
                icon: $item->icon,
                route: $item->route,
                url: $item->url,
                permission: $item->permission,
                order: $item->order,
                children: $filteredChildren,
                badge: $item->badge,
                extra: $item->extra
            );
        }

        return $filtered;
    }

    /**
     * Reset all registered items.
     */
    public function clear(): void
    {
        $this->items = [];
    }
}
