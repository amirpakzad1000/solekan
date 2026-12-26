<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Services;

use Illuminate\Support\Facades\Auth;
use Studiobarg\User\Application\Contracts\AuthManagerInterface;
use Studiobarg\User\Domain\Entities\User;
use Studiobarg\User\Infrastructure\Persistence\Mappers\UserMapper;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;

final class LaravelAuthManager implements AuthManagerInterface
{
    public function __construct(
        private readonly UserMapper $mapper
    ) {
    }

    public function login(User $user, string $guard = 'web', bool $remember = false): void
    {
        $userModel = UserModel::find($user->id()->value());
        
        if ($userModel) {
            Auth::guard($guard)->login($userModel, $remember);
        }
    }

    public function loginById(string $userId, string $guard = 'web', bool $remember = false): void
    {
        $userModel = UserModel::find($userId);
        
        if ($userModel) {
            Auth::guard($guard)->login($userModel, $remember);
        }
    }

    public function logout(string $guard = 'web'): void
    {
        Auth::guard($guard)->logout();
    }

    public function check(string $guard = 'web'): bool
    {
        return Auth::guard($guard)->check();
    }

    public function id(string $guard = 'web'): ?string
    {
        return Auth::guard($guard)->id();
    }

    public function user(string $guard = 'web'): ?User
    {
        $userModel = Auth::guard($guard)->user();
        
        return $userModel ? $this->mapper->toDomain($userModel) : null;
    }
}
