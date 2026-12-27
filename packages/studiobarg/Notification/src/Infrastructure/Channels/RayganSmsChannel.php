<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Channels;

use Illuminate\Notifications\Notification;
use Studiobarg\Notification\Domain\Contracts\SmsServiceInterface;

/**
 * RayganSMS Notification Channel
 * 
 * Laravel Notification Channel for sending SMS via RayganSMS.
 */
class RayganSmsChannel
{
    public function __construct(
        private readonly SmsServiceInterface $smsService
    ) {}

    /**
     * Send the given notification.
     *
     * @param  mixed  $notifiable
     * @param  \Illuminate\Notifications\Notification  $notification
     * @return void
     */
    public function send($notifiable, Notification $notification): void
    {
        if (!method_exists($notification, 'toSms')) {
            return;
        }

        $message = $notification->toSms($notifiable);
        $mobile = $this->getMobile($notifiable);

        if (empty($mobile)) {
            return;
        }

        if (! $this->smsService->send($mobile, $message)) {
            throw new \RuntimeException('SMS gateway failed.');
        }
    }

    /**
     * Get mobile number from notifiable
     *
     * @param  mixed  $notifiable
     * @return string|null
     */
    private function getMobile($notifiable): ?string
    {
        // Try different methods to get mobile
        if (isset($notifiable->mobile)) {
            return $notifiable->mobile;
        }

        if (method_exists($notifiable, 'routeNotificationForSms')) {
            return $notifiable->routeNotificationForSms();
        }

        if (method_exists($notifiable, 'getMobile')) {
            return $notifiable->getMobile();
        }

        return null;
    }

}
