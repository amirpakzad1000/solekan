<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\Contracts;

use Studiobarg\User\Domain\Entities\User;
use Studiobarg\User\Domain\ValueObjects\UserId;
use Studiobarg\User\Domain\ValueObjects\Email;
use Studiobarg\User\Domain\ValueObjects\Mobile;
use Studiobarg\User\Domain\ValueObjects\Username;

interface UserRepositoryInterface
{
    public function findById(UserId $id): ?User;
    public function findByEmail(Email $email): ?User;
    public function findByMobile(Mobile $mobile): ?User;
    public function findByUsername(Username $username): ?User;
    public function save(User $user): void;
    public function delete(UserId $id): void;
}

