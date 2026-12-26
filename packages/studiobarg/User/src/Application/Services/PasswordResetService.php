<?php

namespace Studiobarg\User\Application\Services;

use Studiobarg\User\Application\Contracts\PasswordResetBrokerInterface;
use Studiobarg\User\Application\DTOs\UserIdentityDTO;
use Studiobarg\User\Domain\Contracts\UserRepositoryInterface;
use Studiobarg\User\Domain\ValueObjects\Email;

class PasswordResetService
{
    public function __construct(
        protected UserRepositoryInterface $users,
        protected PasswordResetBrokerInterface $resetBroker
    ) {
    }

    public function sendVerificationCode(string $email): void
    {
        $emailVo = Email::fromString($email);
        $domainUser = $this->users->findByEmail($emailVo);

        if ($domainUser) {
            $this->resetBroker->sendVerificationCode($domainUser->id()->value());
        }
    }

    public function verifyCode(string $email, int $code): ?UserIdentityDTO
    {
        $emailVo = Email::fromString($email);
        $domainUser = $this->users->findByEmail($emailVo);

        if (!$domainUser) {
            return null;
        }

        if (!$this->resetBroker->verifyCode($domainUser->id()->value(), $code)) {
            return null;
        }

        return UserIdentityDTO::fromDomain($domainUser);
    }
}

