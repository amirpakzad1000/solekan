<?php

namespace Studiobarg\Portfolio\Application\Services;

interface EventDispatcherInterface
{
    public function dispatch(object $event): void;
}
