<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Contracts;

interface NotificationEventPublisherInterface
{
    public function publish(object $event): void;
}
