<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Listeners;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Studiobarg\Notification\Infrastructure\Mail\CommentNotificationMail;

/**
 * Async Queued Listener for Comment lifecycle events.
 * Fully decoupled from specific comment entities or external modules.
 */
class SendCommentNotificationListener implements ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 60;

    public function handle(object $event): void
    {
        try {
            if (! $this->isNotificationsEnabled()) {
                return;
            }

            $commentId = $this->extractCommentId($event);
            if ($commentId === null) {
                return;
            }

            $commentModelClass = 'Studiobarg\Comments\Infrastructure\Persistence\Eloquent\Models\EloquentComment';
            if (! class_exists($commentModelClass)) {
                return;
            }

            $comment = $commentModelClass::withTrashed()->find($commentId);
            if (! $comment) {
                Log::warning("Comment notification skipped: Comment [{$commentId}] not found.");
                return;
            }

            $status = is_object($comment->status) && isset($comment->status->value)
                ? (string) $comment->status->value
                : (string) $comment->status;

            // Do not notify for spam or rejected comments
            if ($status === 'spam' || $status === 'rejected') {
                return;
            }

            // If comment requires moderation, notify site moderator/admin
            $eventName = (new \ReflectionClass($event))->getShortName();
            if ($eventName === 'CommentCreated' && $status === 'pending') {
                $this->notifyModerator($comment);
                return;
            }

            // If it's an approved comment
            if ($status === 'approved') {
                // 1. If it is a reply, notify the parent comment author
                if ($comment->parent_id !== null) {
                    $this->notifyParentCommentAuthor($comment, $commentModelClass);
                }

                // 2. Notify the target author (e.g. Article author)
                $this->notifyTargetAuthor($comment);
            }
        } catch (\Throwable $e) {
            Log::error("Failed to process comment notification: " . $e->getMessage(), [
                'exception' => $e,
            ]);
            throw $e;
        }
    }

    private function extractCommentId(object $event): ?string
    {
        if (isset($event->commentId)) {
            if (is_object($event->commentId) && isset($event->commentId->value)) {
                return (string) $event->commentId->value;
            }
            return (string) $event->commentId;
        }

        return null;
    }

    private function notifyModerator(object $comment): void
    {
        $adminEmail = config('comments.notifications.admin_email', config('mail.from.address'));
        if (empty($adminEmail)) {
            return;
        }

        Mail::to($adminEmail)->send(new CommentNotificationMail(
            notificationSubject: 'نظر جدید در انتظار تایید',
            comment: $comment,
            notificationType: 'pending_moderation'
        ));
    }

    private function notifyParentCommentAuthor(object $comment, string $commentModelClass): void
    {
        $parent = $commentModelClass::withTrashed()->find($comment->parent_id);
        if (! $parent) {
            return;
        }

        $email = $parent->guest_email ?? null;
        if (empty($email) && $parent->user_id !== null) {
            $userModelClass = config('auth.providers.users.model');
            if (is_string($userModelClass) && class_exists($userModelClass)) {
                $parentUser = $userModelClass::find($parent->user_id);
                $email = $parentUser?->email;
            }
        }

        if (! empty($email)) {
            Mail::to($email)->send(new CommentNotificationMail(
                notificationSubject: 'پاسخ جدید به نظر شما',
                comment: $comment,
                notificationType: 'reply_received'
            ));
        }
    }

    private function notifyTargetAuthor(object $comment): void
    {
        $target = $comment->commentable ?? null;
        if (! $target) {
            return;
        }

        $targetAuthorEmail = null;
        if (isset($target->user) && isset($target->user->email)) {
            $targetAuthorEmail = $target->user->email;
        } elseif (isset($target->author) && isset($target->author->email)) {
            $targetAuthorEmail = $target->author->email;
        }

        if (! empty($targetAuthorEmail)) {
            Mail::to($targetAuthorEmail)->send(new CommentNotificationMail(
                notificationSubject: 'نظر جدید برای نوشته شما',
                comment: $comment,
                notificationType: 'target_comment'
            ));
        }
    }

    private function isNotificationsEnabled(): bool
    {
        try {
            if (function_exists('config')) {
                return (bool) config('comments.notifications.enabled', true);
            }
        } catch (\Throwable) {
        }
        return false;
    }
}
