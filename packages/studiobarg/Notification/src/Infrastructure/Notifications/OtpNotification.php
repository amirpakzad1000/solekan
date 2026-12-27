<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Notifications;

use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * OTP Notification
 * 
 * Centralized in Notification module.
 * Sends OTP code via mail or SMS (never stores the secret in the inbox).
 */
class OtpNotification extends Notification
{
    /**
     * OTP code
     */
    public int $otp;

    /**
     * OTP type (register, login, reset_password)
     */
    public string $type;

    /**
     * Create a new notification instance.
     */
    public function __construct(int $otp, string $type = 'register')
    {
        $this->otp = $otp;
        $this->type = $type;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = []; // Authentication secrets must never enter the inbox.
        
        // For password reset, always use mail channel (email-based reset)
        if ($this->type === 'reset_password') {
            $channels[] = 'mail';
            return $channels;
        }
        
        // For other types (login, register), use SMS if enabled and mobile exists
        $hasMobile = isset($notifiable->mobile) && !empty($notifiable->mobile);
        
        if ($hasMobile && config('notification.sms.enabled', config('sms.enabled', false))) {
            // For mobile-based OTP, use SMS if enabled
            $channels[] = 'sms';
        } else {
            // Fallback to mail if SMS is disabled or no mobile
            $channels[] = 'mail';
        }
        
        return $channels;
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $message = match ($this->type) {
            'login' => 'کد ورود شما به سامانه',
            'reset_password' => 'کد تایید تغییر رمز عبور شما در سامانه',
            default => 'کد تایید ثبت نام شما در سامانه',
        };
            
        return (new MailMessage)
            ->subject($message)
            ->line($message)
            ->line('کد تایید شما: **' . $this->otp . '**')
            ->line('این کد تا ۱۰ دقیقه معتبر است.')
            ->line('اگر شما این درخواست را انجام نداده‌اید، لطفاً این ایمیل را نادیده بگیرید.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => $this->type,
        ];
    }

    /**
     * Get SMS representation (for SMS channel integration)
     * 
     * @param object $notifiable
     * @return string
     */
    public function toSms(object $notifiable): string
    {
        return match ($this->type) {
            'login' => "کد ورود شما: {$this->otp}\nسامانه",
            'reset_password' => "کد تایید تغییر رمز عبور: {$this->otp}\nسامانه",
            default => "کد تایید ثبت نام: {$this->otp}\nسامانه",
        };
    }
}

