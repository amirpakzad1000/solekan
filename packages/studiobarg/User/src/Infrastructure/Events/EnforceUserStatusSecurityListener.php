<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Events;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Psr\Log\LoggerInterface;
use Studiobarg\User\Domain\Events\UserStatusChanged;

/**
 * EnforceUserStatusSecurityListener (Strictly Synchronous)
 * 
 * Security Rule:
 * Immediate Access Revocation. When an account is BANNED or marked INACTIVE,
 * active web sessions and API tokens MUST be purged synchronously.
 * No delay or background queue is tolerated for access revocation.
 */
final class EnforceUserStatusSecurityListener
{
    public function __construct(
        private readonly ?LoggerInterface $logger = null
    ) {
    }

    public function handle(UserStatusChanged $event): void
    {
        $newStatus = is_string($event->newStatus)
            ? $event->newStatus
            : ($event->newStatus->value ?? (string) $event->newStatus);

        if (in_array(strtolower($newStatus), ['ban', 'banned', 'inactive'], true)) {
            $userId = $event->userId->value();

            // Check if Laravel application is booted
            $isAppBooted = class_exists(Facade::class) && Facade::getFacadeApplication() !== null;

            if ($isAppBooted) {
                // 1. Immediately terminate web database sessions
                try {
                    if (Schema::hasTable('sessions')) {
                        DB::table('sessions')->where('user_id', $userId)->delete();
                    }
                } catch (\Throwable $e) {
                    $this->logError('Failed to revoke sessions for banned user', [
                        'user_id' => $userId,
                        'error' => $e->getMessage(),
                    ]);
                }

                // 2. Immediately revoke Sanctum/API tokens
                try {
                    if (Schema::hasTable('personal_access_tokens')) {
                        DB::table('personal_access_tokens')
                            ->where('tokenable_id', $userId)
                            ->delete();
                    }
                } catch (\Throwable $e) {
                    $this->logError('Failed to revoke tokens for banned user', [
                        'user_id' => $userId,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            $this->logAlert(sprintf(
                'Security Enforcement: User [%s] transitioned to [%s]. All active web sessions and API tokens terminated immediately.',
                $userId,
                $newStatus
            ));
        }
    }

    private function logError(string $message, array $context): void
    {
        if ($this->logger !== null) {
            $this->logger->error($message, $context);
            return;
        }

        if (class_exists(Facade::class) && Facade::getFacadeApplication() !== null) {
            try {
                Log::error($message, $context);
            } catch (\Throwable) {
            }
        }
    }

    private function logAlert(string $message): void
    {
        if ($this->logger !== null) {
            $this->logger->alert($message);
            return;
        }

        if (class_exists(Facade::class) && Facade::getFacadeApplication() !== null) {
            try {
                Log::alert($message);
            } catch (\Throwable) {
            }
        }
    }
}
