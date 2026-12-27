<?php

declare(strict_types=1);

namespace Studiobarg\Form\Infrastructure\Adapters;

use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Support\Facades\Log;
use Studiobarg\Form\Domain\Ports\FormNotificationPortInterface;
use Studiobarg\Form\Infrastructure\Mail\StandaloneFormAutoReplyMail;
use Studiobarg\Form\Infrastructure\Mail\StandaloneFormSubmissionMail;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentFormSubmission;

/**
 * Standalone Laravel Mail fallback for admin & auto-reply form notifications.
 */
final readonly class LaravelMailFormNotificationAdapter implements FormNotificationPortInterface
{
    public function __construct(
        private Mailer $mailer,
    ) {
    }

    public function notifyAdmin(EloquentForm $form, EloquentFormSubmission $submission): void
    {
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
            $this->mailer->to($adminEmail)->send(new StandaloneFormSubmissionMail($submission));
        } catch (\Throwable $e) {
            Log::warning('Standalone form admin notification failed: ' . $e->getMessage(), [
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

        $recipient = $this->resolveSubmitterEmail($submission);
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

    private function resolveSubmitterEmail(EloquentFormSubmission $submission): ?string
    {
        $data = is_array($submission->data) ? $submission->data : [];

        foreach ($data as $key => $value) {
            if (! is_string($value)) {
                continue;
            }
            if (str_contains(strtolower((string) $key), 'email') && filter_var($value, FILTER_VALIDATE_EMAIL)) {
                return $value;
            }
        }

        foreach ($data as $value) {
            if (is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL)) {
                return $value;
            }
        }

        return null;
    }
}
