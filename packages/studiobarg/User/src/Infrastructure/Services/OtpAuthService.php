<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Services;

use Illuminate\Support\Facades\Log;
use Studiobarg\User\Application\Contracts\OtpAuthServiceInterface;
use Studiobarg\User\Domain\Ports\OtpSenderPortInterface;
use Studiobarg\User\Domain\ValueObjects\Mobile;
use Studiobarg\User\Infrastructure\Persistence\Models\OtpLog;
use Studiobarg\User\Infrastructure\Persistence\Models\User;

/**
 * OTP Authentication Service
 *
 * Security-hardened OTP delivery and verification:
 * - Zero plaintext OTP logging
 * - Uniform responses to prevent user/mobile/email enumeration
 * - Resend cooldown enforcement
 * - Hexagonal delivery via OtpSenderPortInterface
 */
class OtpAuthService implements OtpAuthServiceInterface
{
    private const UNIFORM_SENT_MESSAGE = 'در صورت معتبر بودن اطلاعات، کد تایید ارسال خواهد شد.';

    public function __construct(
        private readonly OtpSenderPortInterface $otpSender
    ) {
    }

    public function sendOtpForLogin(Mobile $mobile): array
    {
        $normalizedMobile = $mobile->value();

        if (OtpService::isInResendCooldown($normalizedMobile, 'login')) {
            return [
                'success' => false,
                'message' => 'لطفاً پیش از درخواست مجدد کد تایید چند لحظه صبر کنید.',
                'otp_log' => null,
            ];
        }

        $user = User::byMobile($normalizedMobile)->first();

        if (!$user) {
            // Dummy hash work to reduce timing side-channel differences, without storing/sending OTP
            OtpService::hashOtp('000000');

            return [
                'success' => true,
                'message' => self::UNIFORM_SENT_MESSAGE,
                'otp_log' => null,
            ];
        }

        $otp = OtpService::generate();
        OtpService::store($normalizedMobile, $otp, 'login');

        $otpLog = OtpService::storeInDatabase(
            mobile: $normalizedMobile,
            otpCode: (string) $otp,
            type: 'login',
            userId: $user->id,
        );

        $smsSent = $this->otpSender->sendOtp($normalizedMobile, $otp, 'login');

        if (!$smsSent) {
            OtpService::delete($normalizedMobile, 'login');
            OtpService::logOtpActivity($otpLog, OtpLog::STATUS_FAILED);
            Log::warning('Failed to send OTP SMS for login', [
                'mobile' => OtpService::maskMobile($normalizedMobile),
            ]);
        } else {
            Log::info('OTP dispatched for login', [
                'mobile' => OtpService::maskMobile($normalizedMobile),
            ]);
        }

        return [
            'success' => true,
            'message' => self::UNIFORM_SENT_MESSAGE,
            'otp_log' => $otpLog,
        ];
    }

    public function sendOtpForRegister(Mobile $mobile): array
    {
        $normalizedMobile = $mobile->value();

        if (OtpService::isInResendCooldown($normalizedMobile, 'register')) {
            return [
                'success' => false,
                'message' => 'لطفاً پیش از درخواست مجدد کد تایید چند لحظه صبر کنید.',
                'otp_log' => null,
            ];
        }

        $existingUser = User::byMobile($normalizedMobile)->first();

        if ($existingUser) {
            OtpService::hashOtp('000000');

            return [
                'success' => true,
                'message' => self::UNIFORM_SENT_MESSAGE,
                'otp_log' => null,
            ];
        }

        $otp = OtpService::generate();
        OtpService::store($normalizedMobile, $otp, 'register');

        $otpLog = OtpService::storeInDatabase(
            mobile: $normalizedMobile,
            otpCode: (string) $otp,
            type: 'register',
        );

        $smsSent = $this->otpSender->sendOtp($normalizedMobile, $otp, 'register');

        if (!$smsSent) {
            OtpService::delete($normalizedMobile, 'register');
            OtpService::logOtpActivity($otpLog, OtpLog::STATUS_FAILED);
            Log::warning('Failed to send OTP SMS for registration', [
                'mobile' => OtpService::maskMobile($normalizedMobile),
            ]);
        } else {
            Log::info('OTP dispatched for registration', [
                'mobile' => OtpService::maskMobile($normalizedMobile),
            ]);
        }

        return [
            'success' => true,
            'message' => self::UNIFORM_SENT_MESSAGE,
            'otp_log' => $otpLog,
        ];
    }

    public function sendOtpForPasswordReset(Mobile $mobile): array
    {
        $normalizedMobile = $mobile->value();

        if (OtpService::isInResendCooldown($normalizedMobile, 'reset_password')) {
            return [
                'success' => false,
                'message' => 'لطفاً پیش از درخواست مجدد کد تایید چند لحظه صبر کنید.',
                'otp_log' => null,
            ];
        }

        $user = User::byMobile($normalizedMobile)->first();

        if (!$user) {
            OtpService::hashOtp('000000');

            return [
                'success' => true,
                'message' => self::UNIFORM_SENT_MESSAGE,
                'otp_log' => null,
            ];
        }

        $otp = OtpService::generate();
        OtpService::store($normalizedMobile, $otp, 'reset_password');

        $otpLog = OtpService::storeInDatabase(
            mobile: $normalizedMobile,
            otpCode: (string) $otp,
            type: 'reset_password',
            userId: $user->id,
        );

        $smsSent = $this->otpSender->sendOtp($normalizedMobile, $otp, 'reset_password');

        if (!$smsSent) {
            OtpService::delete($normalizedMobile, 'reset_password');
            OtpService::logOtpActivity($otpLog, OtpLog::STATUS_FAILED);
            Log::warning('Failed to send OTP SMS for password reset', [
                'mobile' => OtpService::maskMobile($normalizedMobile),
            ]);
        } else {
            Log::info('OTP dispatched for password reset', [
                'mobile' => OtpService::maskMobile($normalizedMobile),
            ]);
        }

        return [
            'success' => true,
            'message' => self::UNIFORM_SENT_MESSAGE,
            'otp_log' => $otpLog,
        ];
    }

    public function sendOtpForPasswordResetByEmail(string $email): array
    {
        $normalizedEmail = strtolower(trim($email));

        if (OtpService::isInResendCooldown($normalizedEmail, 'reset_password')) {
            return [
                'success' => false,
                'message' => 'لطفاً پیش از درخواست مجدد کد تایید چند لحظه صبر کنید.',
                'otp_log' => null,
            ];
        }

        $user = User::where('email', $normalizedEmail)->first();

        if (!$user) {
            OtpService::hashOtp('000000');

            return [
                'success' => true,
                'message' => self::UNIFORM_SENT_MESSAGE,
                'otp_log' => null,
            ];
        }

        $otp = OtpService::generate();
        OtpService::store($normalizedEmail, $otp, 'reset_password');

        $otpLog = OtpService::storeInDatabase(
            mobile: $normalizedEmail,
            otpCode: (string) $otp,
            type: 'reset_password',
            userId: $user->id,
        );

        try {
            if (class_exists(\Studiobarg\Notification\Infrastructure\Notifications\OtpNotification::class)) {
                $user->notify(new \Studiobarg\Notification\Infrastructure\Notifications\OtpNotification($otp, 'reset_password'));
            } else {
                if (!$this->otpSender->sendOtp($normalizedEmail, $otp, 'reset_password')) {
                    throw new \RuntimeException('OTP delivery unavailable');
                }
            }

            Log::info('OTP dispatched via email for password reset', [
                'email_hash' => substr(hash('sha256', $normalizedEmail), 0, 12),
            ]);
        } catch (\Throwable $e) {
            OtpService::delete($normalizedEmail, 'reset_password');
            OtpService::logOtpActivity($otpLog, OtpLog::STATUS_FAILED);
            Log::warning('Failed to send OTP email for password reset', [
                'email_hash' => substr(hash('sha256', $normalizedEmail), 0, 12),
            ]);

            return [
                'success' => true,
                'message' => self::UNIFORM_SENT_MESSAGE,
                'otp_log' => $otpLog,
            ];
        }

        return [
            'success' => true,
            'message' => self::UNIFORM_SENT_MESSAGE,
            'otp_log' => $otpLog,
        ];
    }

    public function verifyOtp(Mobile $mobile, string $otp, string $type): array
    {
        $normalizedMobile = $mobile->value();
        $hashedOtp = OtpService::hashOtp($otp);

        $isValid = OtpService::verify($normalizedMobile, (int) $otp, $type);

        $otpLog = OtpLog::forMobile($normalizedMobile)
            ->ofType($type)
            ->ofStatus(OtpLog::STATUS_SENT)
            ->where('otp_code', $hashedOtp)
            ->latest()
            ->first();

        if (!$isValid) {
            if ($otpLog) {
                OtpService::logOtpActivity($otpLog, OtpLog::STATUS_FAILED);
            }

            return [
                'success' => false,
                'message' => 'کد تایید نامعتبر یا منقضی شده است.',
                'otp_log' => $otpLog,
            ];
        }

        if ($otpLog) {
            OtpService::logOtpActivity($otpLog, OtpLog::STATUS_VERIFIED);
        }

        return [
            'success' => true,
            'message' => 'کد تایید با موفقیت تأیید شد.',
            'otp_log' => $otpLog,
        ];
    }
}
