<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\Enums;

/**
 * UserStatus Enum
 * 
 * Strict Domain Enum representing user account lifecycle states.
 */
enum UserStatus: string
{
    case ACTIVE = 'active';
    case INACTIVE = 'inactive';
    case BANNED = 'ban';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'فعال',
            self::INACTIVE => 'غیرفعال',
            self::BANNED => 'مسدود',
        };
    }

    public function isActive(): bool
    {
        return $this === self::ACTIVE;
    }

    public function isInactive(): bool
    {
        return $this === self::INACTIVE;
    }

    public function isBanned(): bool
    {
        return $this === self::BANNED;
    }

    /**
     * @return array<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
