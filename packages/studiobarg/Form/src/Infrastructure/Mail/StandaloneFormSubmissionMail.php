<?php

declare(strict_types=1);

namespace Studiobarg\Form\Infrastructure\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentFormSubmission;

class StandaloneFormSubmissionMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly EloquentFormSubmission $submission,
    ) {
        $this->locale((string) ($submission->locale ?? config('app.fallback_locale', 'en')));
    }

    public function envelope(): Envelope
    {
        $formName = (string) ($this->submission->form->name ?? '');

        return new Envelope(
            subject: __('form::form.submission_mail_subject', ['form' => $formName]),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'form::mail.submission',
            with: [
                'submission' => $this->submission,
                'form' => $this->submission->form,
                'formattedData' => $this->submission->getFormattedData(),
            ],
        );
    }
}
