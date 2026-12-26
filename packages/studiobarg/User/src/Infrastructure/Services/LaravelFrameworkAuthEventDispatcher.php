<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Services;

use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\Events\Dispatcher;
use Studiobarg\User\Application\Contracts\FrameworkAuthEventDispatcherInterface;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;

final class LaravelFrameworkAuthEventDispatcher implements FrameworkAuthEventDispatcherInterface
{
    public function __construct(
        private readonly Dispatcher $dispatcher
    ) {
    }

    public function dispatchRegistered(string $userId): void
    {
        $userModel = UserModel::find($userId);
        
        if ($userModel) {
            $this->dispatcher->dispatch(new Registered($userModel));
        }
    }
}
