<?php

namespace Studiobarg\Article\Application\Services;

interface EventDispatcherInterface
{
    public function dispatch(object $event): void;
}
