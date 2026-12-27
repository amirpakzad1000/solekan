<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Studiobarg\Notification\Infrastructure\Mail\VerifyCodeMail;

class VerifyMailNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly ?int $code = null
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable)
    {
        $code = $this->code;

        if ($code === null) {
            $verifyCodeClass = 'Studiobarg\User\Infrastructure\Services\VerifyCodeService';
            if (class_exists($verifyCodeClass) && method_exists($verifyCodeClass, 'generate')) {
                $code = $verifyCodeClass::generate();
                $verifyCodeClass::store($notifiable->id, $code, now()->addDay());
            } else {
                $code = random_int(100000, 999999);
                $appKey = (string) config('app.key', 'notification-salt');
                cache()->set('verify_code_' . $notifiable->id, hash_hmac('sha256', (string) $code, $appKey), now()->addDay());
            }
        }

        return (new VerifyCodeMail((int) $code))
            ->to($notifiable->email);
    }

    public function toArray(object $notifiable): array
    {
        return [];
    }
}
