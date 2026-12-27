<?php

namespace Studiobarg\Service\Application\Services;

/**
 * @deprecated Use Eventing\Contracts\EventBusInterface instead. This interface is no longer needed
 *             after the refactor to Integration Events via the Eventing package.
 */
interface EventDispatcherInterface
{
    /**
     * @deprecated Use EventBusInterface::publish() instead.
     */
    public function dispatch(object $event): void;
}
