<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Persistence\Repositories;

use Studiobarg\User\Domain\Contracts\UserRepositoryInterface;
use Studiobarg\User\Domain\Entities\User;
use Studiobarg\User\Domain\ValueObjects\Email;
use Studiobarg\User\Domain\ValueObjects\Mobile;
use Studiobarg\User\Domain\ValueObjects\UserId;
use Studiobarg\User\Domain\ValueObjects\Username;
use Studiobarg\User\Infrastructure\Persistence\Mappers\UserMapper;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;

final class EloquentUserRepository implements UserRepositoryInterface
{
    public function __construct(
        private readonly UserModel $model,
        private readonly UserMapper $mapper
    ) {
    }

    public function findById(UserId $id): ?User
    {
        $userModel = $this->model->find($id->value());
        return $userModel ? $this->mapper->toDomain($userModel) : null;
    }

    public function findByEmail(Email $email): ?User
    {
        $userModel = $this->model->where('email', $email->value())->first();
        return $userModel ? $this->mapper->toDomain($userModel) : null;
    }

    public function findByMobile(Mobile $mobile): ?User
    {
        $raw = $mobile->value();
        $trimmed = ltrim($raw, '0');
        $userModel = $this->model->where(function ($q) use ($raw, $trimmed) {
            $q->where('mobile', $raw)
              ->orWhere('mobile', $trimmed)
              ->orWhere('mobile', '0' . $trimmed);
        })->first();

        return $userModel ? $this->mapper->toDomain($userModel) : null;
    }

    public function findByUsername(Username $username): ?User
    {
        $userModel = $this->model->where('username', $username->value())->first();
        return $userModel ? $this->mapper->toDomain($userModel) : null;
    }

    public function save(User $user): void
    {
        $userModel = $this->model->find($user->id()->value()) ?? new UserModel();
        $userModel = $this->mapper->toModel($user, $userModel);
        $userModel->save();

        // Synchronize Spatie roles with the domain entity's assigned roles
        if (method_exists($userModel, 'syncRoles')) {
            $userModel->syncRoles($user->roleNames());
        }
    }

    public function delete(UserId $id): void
    {
        $this->model->destroy($id->value());
    }
}
