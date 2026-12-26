<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Persistence\Mappers;

use DateTimeImmutable;
use Studiobarg\User\Domain\ValueObjects\RoleName;
use Studiobarg\User\Domain\Entities\User;
use Studiobarg\User\Domain\Enums\UserStatus;
use Studiobarg\User\Domain\ValueObjects\Email;
use Studiobarg\User\Domain\ValueObjects\Mobile;
use Studiobarg\User\Domain\ValueObjects\Password;
use Studiobarg\User\Domain\ValueObjects\UserId;
use Studiobarg\User\Domain\ValueObjects\Username;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;

final class UserMapper
{
    public function toDomain(UserModel $model): User
    {
        $roles = [];
        if (method_exists($model, 'getRoleNames')) {
            foreach ($model->getRoleNames() as $roleName) {
                $roles[] = RoleName::fromString($roleName);
            }
        }

        return new User(
            id: UserId::fromString($model->id),
            name: $model->name,
            email: Email::fromString($model->email),
            status: UserStatus::from($model->status),
            mobile: $model->mobile ? Mobile::fromString($model->mobile) : null,
            password: $model->password ? Password::fromHash($model->password) : null,
            username: $model->username ? Username::fromString($model->username) : null,
            emailVerifiedAt: $model->email_verified_at ? DateTimeImmutable::createFromMutable($model->email_verified_at) : null,
            mobileVerifiedAt: $model->mobile_verified_at ? DateTimeImmutable::createFromMutable($model->mobile_verified_at) : null,
            createdAt: $model->created_at ? DateTimeImmutable::createFromMutable($model->created_at) : null,
            updatedAt: $model->updated_at ? DateTimeImmutable::createFromMutable($model->updated_at) : null,
            roles: $roles
        );
    }

    public function toModel(User $user, ?UserModel $model = null): UserModel
    {
        $model = $model ?? new UserModel();
        
        $model->id = $user->id()->value();
        $model->name = $user->name();
        $model->email = $user->email()->value();
        $model->status = $user->status()->value;
        $model->mobile = $user->mobile()?->value();
        $model->password = $user->password()?->hashedValue();
        $model->username = $user->username()?->value();
        
        return $model;
    }
}
