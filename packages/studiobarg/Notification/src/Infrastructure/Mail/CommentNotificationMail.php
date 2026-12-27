<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Mail;

use DateTimeInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CommentNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $notificationSubject,
        public readonly object|array $comment,
        public readonly string $notificationType = 'general',
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->notificationSubject,
        );
    }

    public function content(): Content
    {
        $comment = $this->comment;

        $authorName = is_object($comment)
            ? ($comment->guest_name ?? $comment->author_name ?? $comment->name ?? 'کاربر')
            : ($comment['guest_name'] ?? $comment['author_name'] ?? $comment['name'] ?? 'کاربر');

        $body = is_object($comment)
            ? ($comment->body ?? $comment->content ?? '')
            : ($comment['body'] ?? $comment['content'] ?? '');

        $createdAt = '';
        if (is_object($comment) && isset($comment->created_at)) {
            $createdAt = $comment->created_at instanceof DateTimeInterface
                ? $comment->created_at->format('Y-m-d H:i')
                : (string) $comment->created_at;
        } elseif (is_array($comment) && isset($comment['created_at'])) {
            $createdAt = (string) $comment['created_at'];
        }

        return new Content(
            htmlString: sprintf(
                '<div dir="rtl" style="font-family: Tahoma, sans-serif; line-height: 1.6; padding: 20px;">' .
                '<h2>%s</h2>' .
                '<p><strong>نویسنده:</strong> %s</p>' .
                '<p><strong>متن نظر:</strong></p>' .
                '<blockquote style="background: #f8fafc; border-right: 4px solid #3b82f6; padding: 12px; margin: 10px 0;">%s</blockquote>' .
                '<p style="color: #64748b; font-size: 12px;">ارسال شده در تاریخ: %s</p>' .
                '</div>',
                htmlspecialchars($this->notificationSubject, ENT_QUOTES, 'UTF-8'),
                htmlspecialchars((string) $authorName, ENT_QUOTES, 'UTF-8'),
                nl2br(htmlspecialchars((string) $body, ENT_QUOTES, 'UTF-8')),
                htmlspecialchars($createdAt, ENT_QUOTES, 'UTF-8')
            )
        );
    }
}
