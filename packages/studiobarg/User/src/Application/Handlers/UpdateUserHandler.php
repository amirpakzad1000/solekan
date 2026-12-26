<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\Handlers;

use Studiobarg\User\Domain\Contracts\UserRepositoryInterface;
use Studiobarg\User\Domain\ValueObjects\UserId;
use Studiobarg\User\Domain\ValueObjects\Email;
use Studiobarg\User\Domain\ValueObjects\Mobile;
use Studiobarg\User\Domain\ValueObjects\Password;
use Studiobarg\User\Domain\ValueObjects\Username;

final class UpdateUserHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $repository
    ) {
    }

    public function handle(string $id, array $data): void
    {
        $userId = UserId::fromString($id);
        $user = $this->repository->findById($userId);

        if (!$user) {
            throw new \RuntimeException('User not found.');
        }

        if (isset($data['name'])) {
            $user->changeName($data['name']);
        }

        if (isset($data['email'])) {
            $user->changeEmail(Email::fromString($data['email']));
        }

        if (array_key_exists('mobile', $data)) {
            $mobile = $data['mobile'];
            $user->changeMobile(!empty($mobile) ? Mobile::fromString($mobile) : null);
        }

        if (array_key_exists('username', $data)) {
            $username = $data['username'];
            $user->changeUsername(!empty($username) ? Username::fromString($username) : null);
        }

        if (isset($data['status'])) {
            match ($data['status']) {
                'active' => $user->activate(),
                'inactive' => $user->deactivate(),
                'ban' => $user->ban(),
                default => null,
            };
        }

        if (!empty($data['new_password'])) {
            $user->changePassword(Password::fromRaw($data['new_password']));
        }
        
        $this->repository->save($user);
    }
}

