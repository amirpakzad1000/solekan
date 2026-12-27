<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Webhooks;

use InvalidArgumentException;
use Studiobarg\Notification\Domain\Contracts\WebhookProviderInterface;
use Studiobarg\Notification\Domain\ValueObjects\DeliveryStatus;

/**
 * Mock/parser for Kavenegar SMS delivery callbacks.
 *
 * Expected payload shape (simplified):
 * {
 *   "messageid": "123456789",
 *   "status": 10|4|5|...,
 *   "statustext": "delivered|failed|...",
 *   "notification_id": "optional-uuid"
 * }
 */
final class KavenegarWebhookStrategy implements WebhookProviderInterface
{
    private const PROVIDER = 'kavenegar';

    /** Kavenegar status codes commonly mapped to delivered / failed. */
    private const DELIVERED_CODES = [10, 1];
    private const FAILED_CODES = [2, 4, 5, 6, 11, 13, 14, 100];

    public function supports(string $provider): bool
    {
        return strtolower(trim($provider)) === self::PROVIDER;
    }

    public function parse(array $payload): array
    {
        $referenceId = (string) ($payload['messageid']
            ?? $payload['message_id']
            ?? $payload['provider_reference_id']
            ?? '');

        if (trim($referenceId) === '') {
            throw new InvalidArgumentException('Kavenegar webhook payload missing messageid.');
        }

        $status = $this->mapStatus($payload);

        return [
            'provider_reference_id' => trim($referenceId),
            'status' => $status,
            'error_message' => $status === DeliveryStatus::FAILED
                ? (isset($payload['statustext']) ? (string) $payload['statustext'] : 'Kavenegar delivery failed')
                : null,
            'notification_id' => isset($payload['notification_id'])
                ? (string) $payload['notification_id']
                : null,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function mapStatus(array $payload): string
    {
        if (isset($payload['statustext']) && is_string($payload['statustext'])) {
            $text = strtolower(trim($payload['statustext']));

            if (in_array($text, ['delivered', 'delivery', 'ارسال شده به گوشی'], true)) {
                return DeliveryStatus::DELIVERED;
            }

            if (in_array($text, ['failed', 'undelivered', 'rejected', 'error'], true)) {
                return DeliveryStatus::FAILED;
            }

            if (in_array($text, ['sent', 'queued', 'store'], true)) {
                return DeliveryStatus::SENT;
            }
        }

        $code = isset($payload['status']) ? (int) $payload['status'] : null;

        if ($code !== null) {
            if (in_array($code, self::DELIVERED_CODES, true)) {
                return DeliveryStatus::DELIVERED;
            }

            if (in_array($code, self::FAILED_CODES, true)) {
                return DeliveryStatus::FAILED;
            }
        }

        return DeliveryStatus::SENT;
    }
}
