<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VerifyCodeMail extends Mailable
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
            subject: 'کد تایید ایمیل شما',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $view = 'notification::mails.verify-mail';
        if (!view()->exists($view)) {
            $view = view()->exists('Notification::mails.verify-mail')
                ? 'Notification::mails.verify-mail'
                : 'User::mails.verify-mail';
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

