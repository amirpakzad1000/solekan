<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Studiobarg\Notification\Application\Handlers\ProcessNotificationDeliveryHandler;
use Throwable;

final class SendNotificationJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(
        public readonly string $notificationId,
    ) {
        $this->afterCommit = true;
    }

    public function handle(ProcessNotificationDeliveryHandler $handler): void
    {
        $handler->handle($this->notificationId);
    }

    public function failed(Throwable $exception): void
    {
        logger()->error('SendNotificationJob failed', [
            'notification_id' => $this->notificationId,
            'error' => $exception->getMessage(),
        ]);
    }
}
