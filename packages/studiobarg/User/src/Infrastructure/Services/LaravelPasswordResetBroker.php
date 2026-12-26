<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Services;

use Studiobarg\User\Application\Contracts\PasswordResetBrokerInterface;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;

final class LaravelPasswordResetBroker implements PasswordResetBrokerInterface
{
    public function sendVerificationCode(string $userId): void
    {
        $userModel = UserModel::find($userId);
        
        if ($userModel && !VerifyCodeService::has($userModel->id)) {
            $userModel->sendResetPasswordRequestNotification();
        }
    }

    public function verifyCode(string $userId, int $code): bool
    {
        return VerifyCodeService::check($userId, $code);
    }
}
