<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Commands;

final class SendNotificationCommand
{
    /**
     * @param list<string>         $channels      e.g. ['database', 'email']
     * @param array<string, mixed> $data
     * @param string|null          $templateCode  when set, title/body are compiled from the template
     */
    public function __construct(
        public readonly string $recipientId,
        public readonly ?string $title,
        public readonly ?string $body,
        public readonly array $channels,
        public readonly array $data = [],
        public readonly ?string $email = null,
        public readonly ?string $mobile = null,
        public readonly ?string $templateCode = null,
    ) {}
}
