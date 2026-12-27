<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\ValueObjects;

use InvalidArgumentException;

final class Recipient
{
    public function __construct(
        private readonly string $userId,
        private readonly ?string $email = null,
        private readonly ?string $mobile = null,
    ) {
        if (trim($userId) === '') {
            throw new InvalidArgumentException('Recipient userId cannot be empty.');
        }

        if ($email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException("Invalid recipient email: {$email}");
        }

        if ($mobile !== null && ! preg_match('/^\+?[0-9]{8,15}$/', $mobile)) {
            throw new InvalidArgumentException("Invalid recipient mobile: {$mobile}");
        }
    }

    public function getUserId(): string
    {
        return $this->userId;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function getMobile(): ?string
    {
        return $this->mobile;
    }

    public function equals(self $other): bool
    {
        return $this->userId === $other->userId;
    }
}
