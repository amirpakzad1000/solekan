<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\Contracts;

interface FrameworkAuthEventDispatcherInterface
{
    public function dispatchRegistered(string $userId): void;
}
