<?php

declare(strict_types=1);

namespace Studiobarg\Common\Tests\Unit;

use Illuminate\Contracts\Auth\Authenticatable;
use PHPUnit\Framework\Attributes\Test;
use Studiobarg\Common\Application\DTO\SidebarMenuItemDto;
use Studiobarg\Common\Application\Services\SidebarMenuRegistry;
use Tests\TestCase;

final class SidebarMenuRegistryTest extends TestCase
{
    #[Test]
    public function it_registers_and_sorts_items_by_order_ascending(): void
    {
        $registry = new SidebarMenuRegistry();

        $registry->register(new SidebarMenuItemDto(
            key: 'second',
            title: 'Second',
            order: 20
        ));

        $registry->register([
            'key' => 'first',
            'title' => 'First',
            'order' => 10,
        ]);

        $registry->register(new SidebarMenuItemDto(
            key: 'third',
            title: 'Third',
            order: 30
        ));

        $items = $registry->getItems();

        $this->assertCount(3, $items);
        $this->assertSame('first', $items[0]->key);
        $this->assertSame('second', $items[1]->key);
        $this->assertSame('third', $items[2]->key);
    }

    #[Test]
    public function it_filters_items_based_on_user_permissions(): void
    {
        $registry = new SidebarMenuRegistry();

        $registry->register(new SidebarMenuItemDto(
            key: 'public_item',
            title: 'Public Item',
            permission: null
        ));

        $registry->register(new SidebarMenuItemDto(
            key: 'restricted_item',
            title: 'Restricted Item',
            permission: 'manage_system'
        ));

        // When no user is authenticated, restricted item is excluded
        $anonymousItems = $registry->getFilteredItems(null);
        $this->assertCount(1, $anonymousItems);
        $this->assertSame('public_item', $anonymousItems[0]->key);

        // Mock user with permission
        $authorizedUser = new class implements Authenticatable {
            public function getAuthIdentifierName(): string { return 'id'; }
            public function getAuthIdentifier(): mixed { return 1; }
            public function getAuthPassword(): string { return ''; }
            public function getAuthPasswordName(): string { return 'password'; }
            public function getRememberToken(): ?string { return null; }
            public function setRememberToken($value): void {}
            public function getRememberTokenName(): string { return ''; }
            public function hasAnyPermission(array $permissions): bool {
                return in_array('manage_system', $permissions, true);
            }
        };

        $userItems = $registry->getFilteredItems($authorizedUser);
        $this->assertCount(2, $userItems);
    }

    #[Test]
    public function it_resolves_urls_safely_without_throwing_when_route_is_missing(): void
    {
        $dto = new SidebarMenuItemDto(
            key: 'test',
            title: 'Test',
            route: 'non.existent.route.name'
        );

        $this->assertSame('#', $dto->resolveUrl());
    }
}
