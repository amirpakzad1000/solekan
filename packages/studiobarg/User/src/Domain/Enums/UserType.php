<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\Enums;

/**
 * UserType Enum
 * 
 * Standard system user types for StudioBarg.
 * All legacy real estate types (consultant, agency, independent) are permanently purged.
 */
enum UserType: string
{
    case SUPER_ADMIN = 'super admin';
    case ADMIN = 'admin';
    case USER = 'user';

    public function label(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'مدیر کل',
            self::ADMIN => 'مدیر سیستم',
            self::USER => 'کاربر عادی',
        };
    }

    public function isSuperAdmin(): bool
    {
        return $this === self::SUPER_ADMIN;
    }

    public function isAdmin(): bool
    {
        return $this === self::ADMIN || $this === self::SUPER_ADMIN;
    }

    public function isUser(): bool
    {
        return $this === self::USER;
    }

    /**
     * @return array<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
