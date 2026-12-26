<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\Adapters;

use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;

final class UserModelResolver
{
    public function resolveById(string $userId): ?UserModel
    {
        return UserModel::find($userId);
    }
}
