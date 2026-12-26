<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Persistence\Maps;

use Studiobarg\User\Domain\Entities\User as DomainUser;
use Studiobarg\User\Domain\ValueObjects\Email;
use Studiobarg\User\Domain\ValueObjects\Mobile;
use Studiobarg\User\Domain\ValueObjects\UserId;
use Studiobarg\User\Domain\ValueObjects\UserStatus;
use Studiobarg\User\Domain\ValueObjects\Username;
use Studiobarg\User\Infrastructure\Persistence\Models\User;

/**
 * Mapper: Domain User ↔ Eloquent User
 * 
 * Maps between domain entities and Eloquent models.
 */
final class UserMapper
{
    /**
     * Convert Eloquent model to Domain entity
     */
    public function toDomain(User $model): DomainUser
    {
        return new DomainUser(
            id: new UserId($model->id),
            name: $model->name,
            email: new Email($model->email),
            mobile: $model->mobile ? new Mobile($model->mobile) : null,
            passwordHash: $model->password,
            status: new UserStatus($model->status),
            isActive: (bool) ($model->is_active ?? true),
            username: $model->username ? new Username($model->username) : null,
            otpCode: $model->otp_code,
            otpExpiresAt: $model->otp_expires_at,
            mobileVerifiedAt: $model->mobile_verified_at,
        );
    }

    /**
     * Convert Domain entity to Eloquent model
     */
    public function toEloquent(DomainUser $user): User
    {
        $model = $user->id()
            ? User::find($user->id()->value())
            : new User();

        if (!$model) {
            $model = new User();
        }

        $model->name = $user->name();
        $model->email = $user->email()->value();
        $model->mobile = $user->mobile()?->value();
        $model->username = $user->username()?->value();
        $model->password = $user->passwordHash();
        $model->status = $user->status()->value();
        $model->is_active = $user->isActive();
        $model->otp_code = $user->otpCode();
        $model->otp_expires_at = $user->otpExpiresAt();
        $model->mobile_verified_at = $user->mobileVerifiedAt();

        return $model;
    }
}

