<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\Contracts;

use Studiobarg\User\Domain\ValueObjects\Email;
use Studiobarg\User\Domain\ValueObjects\Mobile;
use Studiobarg\User\Domain\ValueObjects\Username;

interface UserRegistrationServiceInterface
{
    public function registerByMobile(Mobile $mobile, string $name): mixed;
    public function registerByEmail(Email $email, string $name, string $password): mixed;
    public function registerByUsername(Username $username, string $name, string $password): mixed;
}
