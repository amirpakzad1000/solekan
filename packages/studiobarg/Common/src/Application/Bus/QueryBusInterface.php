<?php

declare(strict_types=1);

namespace Studiobarg\Common\Application\Bus;

interface QueryBusInterface
{
    public function dispatch(QueryInterface $query): mixed;

    public function register(string $queryClass, string $handlerClass): void;
}
