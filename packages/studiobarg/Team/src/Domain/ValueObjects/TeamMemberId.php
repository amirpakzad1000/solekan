<?php

declare(strict_types=1);

namespace Studiobarg\Team\Domain\ValueObjects;

use InvalidArgumentException;

final readonly class TeamMemberId
{
    public function __construct(public string $value)
    {
        $trimmed = trim($value);
        if ($trimmed === '' || mb_strlen($trimmed) > 64) {
            throw new InvalidArgumentException('TeamMemberId must be a non-empty string up to 64 characters.');
        }
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
