<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\Contracts;

/**
 * Strategy contract for parsing provider-specific delivery webhook payloads.
 */
interface WebhookProviderInterface
{
    public function supports(string $provider): bool;

    /**
     * @param  array<string, mixed> $payload
     * @return array{provider_reference_id: string, status: string, error_message: ?string, notification_id: ?string}
     */
    public function parse(array $payload): array;
}
