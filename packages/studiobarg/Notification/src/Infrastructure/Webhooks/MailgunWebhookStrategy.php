<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Webhooks;

use InvalidArgumentException;
use Studiobarg\Notification\Domain\Contracts\WebhookProviderInterface;
use Studiobarg\Notification\Domain\ValueObjects\DeliveryStatus;

/**
 * Mock/parser for Mailgun delivery event webhooks.
 *
 * Expected payload shape (simplified):
 * {
 *   "event-data": {
 *     "event": "delivered|failed|accepted",
 *     "message": { "headers": { "message-id": "<id@domain>" } },
 *     "id": "provider-event-id",
 *     "user-variables": { "notification_id": "uuid" },
 *     "delivery-status": { "message": "..." }
 *   }
 * }
 */
final class MailgunWebhookStrategy implements WebhookProviderInterface
{
    private const PROVIDER = 'mailgun';

    public function supports(string $provider): bool
    {
        return strtolower(trim($provider)) === self::PROVIDER;
    }

    public function parse(array $payload): array
    {
        $eventData = is_array($payload['event-data'] ?? null)
            ? $payload['event-data']
            : $payload;

        $referenceId = $this->extractReferenceId($eventData, $payload);

        if ($referenceId === '') {
            throw new InvalidArgumentException('Mailgun webhook payload missing message reference id.');
        }

        $event = strtolower((string) ($eventData['event'] ?? $payload['event'] ?? 'accepted'));
        $status = match ($event) {
            'delivered' => DeliveryStatus::DELIVERED,
            'failed', 'rejected', 'bounced', 'complained' => DeliveryStatus::FAILED,
            'accepted', 'stored' => DeliveryStatus::SENT,
            default => DeliveryStatus::SENT,
        };

        $errorMessage = null;
        if ($status === DeliveryStatus::FAILED) {
            $deliveryStatus = is_array($eventData['delivery-status'] ?? null)
                ? $eventData['delivery-status']
                : [];
            $errorMessage = (string) ($deliveryStatus['message']
                ?? $eventData['reason']
                ?? 'Mailgun delivery failed');
        }

        $notificationId = null;
        $userVariables = is_array($eventData['user-variables'] ?? null)
            ? $eventData['user-variables']
            : [];
        if (isset($userVariables['notification_id'])) {
            $notificationId = (string) $userVariables['notification_id'];
        } elseif (isset($payload['notification_id'])) {
            $notificationId = (string) $payload['notification_id'];
        }

        return [
            'provider_reference_id' => $referenceId,
            'status' => $status,
            'error_message' => $errorMessage,
            'notification_id' => $notificationId,
        ];
    }

    /**
     * @param array<string, mixed> $eventData
     * @param array<string, mixed> $payload
     */
    private function extractReferenceId(array $eventData, array $payload): string
    {
        $message = is_array($eventData['message'] ?? null) ? $eventData['message'] : [];
        $headers = is_array($message['headers'] ?? null) ? $message['headers'] : [];

        $candidates = [
            $headers['message-id'] ?? null,
            $eventData['id'] ?? null,
            $payload['provider_reference_id'] ?? null,
            $payload['Message-Id'] ?? null,
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && trim($candidate) !== '') {
                return trim($candidate);
            }
        }

        return '';
    }
}
