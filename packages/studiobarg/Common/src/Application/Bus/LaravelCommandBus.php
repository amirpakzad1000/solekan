<?php


namespace Studiobarg\Common\Application\Bus;

use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;
use RuntimeException;

final class LaravelCommandBus implements CommandBusInterface
{
    private array $handlers = [];

    public function __construct(private readonly Container $container)
    {
    }

    public function register(string $commandClass, string $handlerClass): void
    {
        if (!is_subclass_of($handlerClass, CommandHandlerInterface::class)
            && !is_subclass_of($handlerClass, \Studiobarg\Common\Application\Bus\QueryHandlerInterface::class)) {
            throw new InvalidArgumentException(
                "Handler [{$handlerClass}] must implement " . CommandHandlerInterface::class . " or QueryHandlerInterface"
            );
        }

        $this->handlers[$commandClass] = $handlerClass;
    }


    public function dispatch(CommandInterface $command): mixed
    {
        $commandClass = get_class($command);

        if (!isset($this->handlers[$commandClass])) {
            throw new RuntimeException(
                "No handler registered for command: [{$commandClass}]"
            );
        }

        $handler = $this->container->make($this->handlers[$commandClass]);

        return $handler->handle($command);
    }
}
