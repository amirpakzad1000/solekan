<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Commands;

final class UpdateNotificationStatusCommand
{
    public function __construct(
        public readonly string $providerReferenceId,
        public readonly string $status,
        public readonly ?string $errorMessage = null,
        public readonly ?string $notificationId = null,
    ) {}
}
