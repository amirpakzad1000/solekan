<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\Contracts;

/**
 * SMS Service Interface
 * 
 * Central contract for SMS sending services inside the Notification module.
 * Allows decoupling provider implementations from notification channels and jobs.
 */
interface SmsServiceInterface
{
    /**
     * Send SMS message to a mobile number
     * 
     * @param string $mobile Mobile number (normalized format: 9123456789)
     * @param string $message Message content
     * @return bool True if SMS was sent successfully, false otherwise
     */
    public function send(string $mobile, string $message): bool;

    /**
     * Send OTP code via SMS
     * 
     * @param string $mobile Mobile number (normalized format: 9123456789)
     * @param int $otp OTP code (6 digits)
     * @param string $type OTP type (login, register, reset_password)
     * @return bool True if OTP SMS was sent successfully, false otherwise
     */
    public function sendOtp(string $mobile, int $otp, string $type): bool;
}

