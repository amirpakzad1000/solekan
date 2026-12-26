<?php

declare(strict_types=1);

namespace Studiobarg\Common\Tests\Unit;

use Illuminate\Container\Container;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Studiobarg\Common\Application\Bus\CommandHandlerInterface;
use Studiobarg\Common\Application\Bus\CommandInterface;
use Studiobarg\Common\Application\Bus\LaravelCommandBus;

final class LaravelCommandBusTest extends TestCase
{
    #[Test]
    public function it_dispatches_command_to_registered_handler(): void
    {
        $container = new Container();
        $bus = new LaravelCommandBus($container);

        $command = new class implements CommandInterface {};
        $handler = new class implements CommandHandlerInterface {
            public function handle(CommandInterface $command): string
            {
                return 'handled_successfully';
            }
        };

        $container->instance($handler::class, $handler);
        $bus->register($command::class, $handler::class);

        $result = $bus->dispatch($command);

        $this->assertSame('handled_successfully', $result);
    }

    #[Test]
    public function it_rejects_handler_that_does_not_implement_expected_interface(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $container = new Container();
        $bus = new LaravelCommandBus($container);

        $command = new class implements CommandInterface {};
        $invalidHandler = new class {};

        $bus->register($command::class, $invalidHandler::class);
    }

    #[Test]
    public function it_throws_runtime_exception_when_dispatching_unregistered_command(): void
    {
        $this->expectException(RuntimeException::class);

        $container = new Container();
        $bus = new LaravelCommandBus($container);

        $unregisteredCommand = new class implements CommandInterface {};

        $bus->dispatch($unregisteredCommand);
    }
}
