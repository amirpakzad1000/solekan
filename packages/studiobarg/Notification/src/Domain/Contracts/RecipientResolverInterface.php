<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\Contracts;

use Studiobarg\Notification\Domain\ValueObjects\Recipient;

/**
 * Domain Port: Decouples notification recipient lookup from any specific
 * authenticatable model or user table.
 */
interface RecipientResolverInterface
{
    /**
     * Resolve a recipient by their unique identifier.
     */
    public function resolve(string $recipientId): ?Recipient;

    /**
     * Retrieve recipients for admin selection or bulk notifications.
     *
     * @param int $limit
     * @return list<array{id: string, name: string, email: ?string, mobile: ?string}>
     */
    public function allRecipients(int $limit = 100): array;
}
