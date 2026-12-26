<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\Contracts;

interface EventDispatcherInterface
{
    public function dispatch(object $event): void;
}
