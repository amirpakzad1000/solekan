<?php

declare(strict_types=1);

namespace Studiobarg\Form\Domain\Ports;

/**
 * Port for publishing Form domain events via Eventing or Laravel Dispatcher fallback.
 */
interface FormEventPublisherInterface
{
    public function publish(object $event): void;
}
