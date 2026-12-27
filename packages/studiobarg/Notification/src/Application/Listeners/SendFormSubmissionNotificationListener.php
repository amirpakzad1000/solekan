<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Listeners;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Studiobarg\Notification\Infrastructure\Mail\FormSubmissionMail;

/**
 * Async Queued Listener for Form submission events.
 * Fully decoupled from specific Form models.
 */
class SendFormSubmissionNotificationListener implements ShouldQueueAfterCommit
{
    use InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 60;

    public function handle(object $event): void
    {
        try {
            if (! config('form.notifications.enabled', true)) {
                return;
            }

            $adminEmail = config('form.notifications.admin_email') ?: config('form.admin_email');
            if (! is_string($adminEmail) || ! filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
                Log::warning('Form notification skipped: No admin_email configured.');
                return;
            }

            $submissionId = (string) ($event->submissionId ?? '');
            if ($submissionId === '') {
                return;
            }

            $submissionModelClass = 'Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentFormSubmission';
            if (! class_exists($submissionModelClass)) {
                return;
            }

            $submission = $submissionModelClass::with(['form.activeFields.translations', 'form.translations', 'user'])->find($submissionId);

            if (! $submission) {
                Log::warning("Form notification skipped: Submission [{$submissionId}] not found.");
                return;
            }

            $form = $submission->form;
            if ($form === null) {
                return;
            }
            $settings = method_exists($form, 'getSettingsForLocale')
                ? $form->getSettingsForLocale((string) ($submission->locale ?? config('app.locale')))
                : ($form->settings ?? []);
            if (! (bool) ($settings['send_notification'] ?? config('form.default_settings.send_notification', true))) {
                return;
            }

            Mail::to($adminEmail)->send(new FormSubmissionMail($submission));
            Log::info("Form submission notification email queued successfully for submission [{$submissionId}].");
        } catch (\Throwable $e) {
            Log::error("Failed to send form submission email: " . $e->getMessage(), [
                'exception' => $e,
            ]);
            throw $e;
        }
    }
}
