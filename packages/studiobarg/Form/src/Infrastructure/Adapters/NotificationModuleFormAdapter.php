<?php

declare(strict_types=1);

namespace Studiobarg\Form\Infrastructure\Adapters;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Support\Facades\Log;
use Studiobarg\Form\Domain\Events\FormSubmitted;
use Studiobarg\Form\Domain\Ports\FormNotificationPortInterface;
use Studiobarg\Form\Infrastructure\Mail\StandaloneFormAutoReplyMail;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentFormSubmission;
use Studiobarg\Notification\Infrastructure\Mail\FormSubmissionMail;

/**
 * Adapter used when Studiobarg\Notification is installed.
 *
 * Coordinates with SendFormSubmissionNotificationListener so admin notifications
 * are sent exactly once (no duplicate emails).
 */
final readonly class NotificationModuleFormAdapter implements FormNotificationPortInterface
{
    public function __construct(
        private Mailer $mailer,
        private Dispatcher $events,
    ) {
    }

    public function notifyAdmin(EloquentForm $form, EloquentFormSubmission $submission): void
    {
        // NotificationEventServiceProvider already listens to FormSubmitted asynchronously.
        // Only send directly if no listener is registered on FormSubmitted.
        if ($this->events->hasListeners(FormSubmitted::class)) {
            return;
        }

        if (! config('form.notifications.enabled', true)) {
            return;
        }

        $settings = $form->getSettingsForLocale((string) ($submission->locale ?? config('form.base_locale', config('app.locale', 'en'))));
        $shouldSend = (bool) ($settings['send_notification'] ?? config('form.default_settings.send_notification', true));
        if (! $shouldSend) {
            return;
        }

        $adminEmail = config('form.notifications.admin_email') ?: config('form.admin_email');
        if (! is_string($adminEmail) || trim($adminEmail) === '' || ! filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        try {
            $submission->setRelation('form', $form);
            if (class_exists(FormSubmissionMail::class)) {
                $this->mailer->to($adminEmail)->send(new FormSubmissionMail($submission));
            }
        } catch (\Throwable $e) {
            Log::warning('Notification module form admin fallback failed: ' . $e->getMessage(), [
                'form_id' => $form->id,
                'submission_id' => $submission->id,
            ]);
        }
    }

    public function sendAutoReply(EloquentForm $form, EloquentFormSubmission $submission): void
    {
        if (! config('form.notifications.enabled', true)) {
            return;
        }
        $settings = $form->getSettingsForLocale((string) ($submission->locale ?? config('form.base_locale', config('app.locale', 'en'))));
        $autoReply = (bool) ($settings['auto_reply'] ?? config('form.notifications.auto_reply', config('form.default_settings.auto_reply', false)));

        if (! $autoReply) {
            return;
        }

        $data = is_array($submission->data) ? $submission->data : [];
        $recipient = null;
        foreach ($data as $key => $value) {
            if (is_string($value) && str_contains(strtolower((string) $key), 'email') && filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $recipient = $value;
                break;
            }
        }

        if ($recipient === null) {
            return;
        }

        try {
            $submission->setRelation('form', $form);
            $this->mailer->to($recipient)->send(new StandaloneFormAutoReplyMail($submission));
        } catch (\Throwable $e) {
            Log::warning('Form auto-reply notification failed: ' . $e->getMessage(), [
                'form_id' => $form->id,
                'submission_id' => $submission->id,
            ]);
        }
    }
}
