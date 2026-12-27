<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Dispatchers;

use Studiobarg\Notification\Infrastructure\Dispatchers\QueuedNotificationDispatcher as InfrastructureQueuedNotificationDispatcher;

/**
 * Backward-compatibility wrapper for QueuedNotificationDispatcher.
 * @deprecated Use Studiobarg\Notification\Infrastructure\Dispatchers\QueuedNotificationDispatcher instead.
 */
class QueuedNotificationDispatcher extends InfrastructureQueuedNotificationDispatcher
{
}
