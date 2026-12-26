<?php

declare(strict_types=1);

namespace Studiobarg\Common\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use Studiobarg\Common\Application\Bus\CommandBusInterface;
use Studiobarg\Common\Application\Bus\QueryBusInterface;
use Studiobarg\Common\Domain\Contracts\SidebarMenuRegistryInterface;
use Tests\TestCase;

final class CommandBusSingletonTest extends TestCase
{
    #[Test]
    public function command_bus_is_bound_as_singleton(): void
    {
        $a = app(CommandBusInterface::class);
        $b = app(CommandBusInterface::class);

        $this->assertSame($a, $b);
    }

    #[Test]
    public function query_bus_is_bound_as_singleton(): void
    {
        $a = app(QueryBusInterface::class);
        $b = app(QueryBusInterface::class);

        $this->assertSame($a, $b);
    }

    #[Test]
    public function sidebar_menu_registry_is_bound_as_singleton(): void
    {
        $a = app(SidebarMenuRegistryInterface::class);
        $b = app(SidebarMenuRegistryInterface::class);

        $this->assertSame($a, $b);
    }
}
