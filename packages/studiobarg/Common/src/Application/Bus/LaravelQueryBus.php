<?php

declare(strict_types=1);

namespace Studiobarg\Common\Application\Bus;

use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;
use RuntimeException;

final class LaravelQueryBus implements QueryBusInterface
{
    private array $handlers = [];

    public function __construct(private readonly Container $container)
    {
    }

    public function register(string $queryClass, string $handlerClass): void
    {
        if (!is_subclass_of($handlerClass, QueryHandlerInterface::class)) {
            throw new InvalidArgumentException(
                "Handler [{$handlerClass}] must implement " . QueryHandlerInterface::class
            );
        }

        $this->handlers[$queryClass] = $handlerClass;
    }

    public function dispatch(QueryInterface $query): mixed
    {
        $queryClass = get_class($query);

        if (!isset($this->handlers[$queryClass])) {
            throw new RuntimeException(
                "No handler registered for query: [{$queryClass}]"
            );
        }

        $handler = $this->container->make($this->handlers[$queryClass]);

        return $handler->handle($query);
    }
}
