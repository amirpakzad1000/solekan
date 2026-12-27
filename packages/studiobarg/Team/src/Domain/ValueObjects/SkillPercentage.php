<?php

declare(strict_types=1);

namespace Studiobarg\Team\Domain\ValueObjects;

use InvalidArgumentException;

final readonly class SkillPercentage
{
    public function __construct(public int $value)
    {
        if ($value < 0 || $value > 100) {
            throw new InvalidArgumentException("Skill percentage must be between 0 and 100, got {$value}.");
        }
    }

    public function clamp(): int
    {
        return max(0, min(100, $this->value));
    }
}
