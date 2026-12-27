<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class FormSubmissionMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public object|array $submission;

    /**
     * Create a new message instance.
     */
    public function __construct(object|array $submission)
    {
        $this->submission = $submission;
        $locale = is_object($submission)
            ? ($submission->locale ?? config('app.fallback_locale', 'en'))
            : ($submission['locale'] ?? config('app.fallback_locale', 'en'));
        $this->locale((string) $locale);
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $formName = '';
        if (is_object($this->submission)) {
            $formName = (string) ($this->submission->form->name ?? $this->submission->form_name ?? '');
        } elseif (is_array($this->submission)) {
            $formName = (string) ($this->submission['form_name'] ?? '');
        }

        $subject = __('notification::mail.submission_subject', ['form_name' => $formName]);
        if ($subject === 'notification::mail.submission_subject') {
            $subject = __('form::mail.submission_subject', ['form_name' => $formName]);
        }

        return new Envelope(
            subject: (string) $subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $view = 'notification::mail.form-submission';
        if (!view()->exists($view)) {
            $view = view()->exists('Notification::mail.form-submission') 
                ? 'Notification::mail.form-submission' 
                : 'form::mail.form-submission';
        }

        $formattedData = [];
        if (is_object($this->submission) && method_exists($this->submission, 'getFormattedData')) {
            $formattedData = $this->submission->getFormattedData();
        } elseif (is_array($this->submission) && isset($this->submission['data']) && is_array($this->submission['data'])) {
            $formattedData = $this->submission['data'];
        }

        $form = is_object($this->submission) ? ($this->submission->form ?? null) : ($this->submission['form'] ?? null);

        return new Content(
            view: $view,
            with: [
                'submission' => $this->submission,
                'formattedData' => $formattedData,
                'form' => $form,
            ],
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
