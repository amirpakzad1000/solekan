<?php

declare(strict_types=1);

namespace Studiobarg\Common\Tests\Unit;

use Illuminate\Container\Container;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Studiobarg\Common\Application\Bus\LaravelQueryBus;
use Studiobarg\Common\Application\Bus\QueryHandlerInterface;
use Studiobarg\Common\Application\Bus\QueryInterface;

final class LaravelQueryBusTest extends TestCase
{
    #[Test]
    public function it_dispatches_query_to_registered_handler(): void
    {
        $container = new Container();
        $bus = new LaravelQueryBus($container);

        $query = new class implements QueryInterface {};
        $handler = new class implements QueryHandlerInterface {
            public function handle(QueryInterface $query): string
            {
                return 'query_result';
            }
        };

        $container->instance($handler::class, $handler);
        $bus->register($query::class, $handler::class);

        $result = $bus->dispatch($query);

        $this->assertSame('query_result', $result);
    }

    #[Test]
    public function it_rejects_handler_that_does_not_implement_query_handler_interface(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $container = new Container();
        $bus = new LaravelQueryBus($container);

        $query = new class implements QueryInterface {};
        $invalidHandler = new class {};

        $bus->register($query::class, $invalidHandler::class);
    }

    #[Test]
    public function it_throws_runtime_exception_when_dispatching_unregistered_query(): void
    {
        $this->expectException(RuntimeException::class);

        $container = new Container();
        $bus = new LaravelQueryBus($container);

        $unregisteredQuery = new class implements QueryInterface {};

        $bus->dispatch($unregisteredQuery);
    }
}
