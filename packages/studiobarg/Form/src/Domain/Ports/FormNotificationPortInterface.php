<?php

declare(strict_types=1);

namespace Studiobarg\Form\Domain\Ports;

use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentFormSubmission;

/**
 * Port for sending admin and auto-reply notifications on form submission.
 */
interface FormNotificationPortInterface
{
    public function notifyAdmin(EloquentForm $form, EloquentFormSubmission $submission): void;

    public function sendAutoReply(EloquentForm $form, EloquentFormSubmission $submission): void;
}
