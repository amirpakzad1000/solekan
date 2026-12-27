<?php

declare(strict_types=1);

namespace Studiobarg\Team\Domain\Ports;

interface TeamEventPublisherInterface
{
    public function publish(object $event): void;
}
