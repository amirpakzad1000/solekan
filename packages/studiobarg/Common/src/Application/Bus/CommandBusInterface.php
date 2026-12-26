<?php

namespace Studiobarg\Common\Application\Bus;

interface CommandBusInterface
{
    public function dispatch(CommandInterface $command): mixed;

    public function register(string $commandClass, string $handlerClass): void;
}
