<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ResetPasswordRequestMail extends Mailable
{
    use Queueable, SerializesModels;

    public $code;

    /**
     * Create a new message instance.
     */
    public function __construct($code)
    {
        $this->code = $code;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'کد بازیابی رمز عبور شما',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $view = 'notification::mails.reset-password-verify-code';
        if (!view()->exists($view)) {
            $view = view()->exists('Notification::mails.reset-password-verify-code')
                ? 'Notification::mails.reset-password-verify-code'
                : 'User::mails.reset-password-verify-code';
        }

        return new Content(
            markdown: $view,
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}

