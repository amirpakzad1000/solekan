<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\Contracts;

use Studiobarg\User\Domain\ValueObjects\Mobile;

interface OtpAuthServiceInterface
{
    public function sendOtpForLogin(Mobile $mobile): array;
    public function sendOtpForRegister(Mobile $mobile): array;
    public function sendOtpForPasswordReset(Mobile $mobile): array;
    public function sendOtpForPasswordResetByEmail(string $email): array;
    public function verifyOtp(Mobile $mobile, string $otp, string $type): array;
}
