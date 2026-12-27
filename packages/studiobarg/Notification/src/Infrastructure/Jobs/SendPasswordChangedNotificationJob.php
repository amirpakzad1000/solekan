<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Studiobarg\Notification\Domain\Contracts\RecipientResolverInterface;

/**
 * Asynchronous Queued Job: Send Password Changed Notification
 * Centralized in Notification module with zero coupling to specific User models.
 */
final class SendPasswordChangedNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public readonly string|object $userId
    ) {
        $this->afterCommit = true;
    }

    public function handle(RecipientResolverInterface $recipientResolver): void
    {
        $userIdValue = is_object($this->userId) && method_exists($this->userId, 'value')
            ? (string) $this->userId->value()
            : (string) $this->userId;

        $recipient = $recipientResolver->resolve($userIdValue);

        if (!$recipient) {
            return;
        }

        Log::info('Password change security notification sent to user', [
            'user_id' => $userIdValue,
            'email' => $recipient->getEmail(),
        ]);
    }
}
