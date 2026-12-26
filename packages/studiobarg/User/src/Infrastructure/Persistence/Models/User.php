<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Persistence\Models;

/**
 * Backward compatibility class alias for UserModel.
 */
class User extends UserModel
{
    public function getMorphClass(): string
    {
        return UserModel::class;
    }
}
