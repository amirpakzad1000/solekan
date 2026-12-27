<?php

declare(strict_types=1);

namespace Studiobarg\Form\Application\Handlers;

use InvalidArgumentException;
use Studiobarg\Form\Application\Commands\DeleteFormFieldCommand;
use Studiobarg\Form\Domain\Events\FormUpdated;
use Studiobarg\Form\Domain\Exceptions\FormNotFoundException;
use Studiobarg\Form\Domain\Ports\FormEventPublisherInterface;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentFormField;

class DeleteFormFieldHandler
{
    public function __construct(
        private readonly ?FormEventPublisherInterface $eventPublisher = null,
    ) {
    }

    public function handle(object $command): bool
    {
        if (! $command instanceof DeleteFormFieldCommand) {
            throw new InvalidArgumentException('Expected instance of ' . DeleteFormFieldCommand::class);
        }

        $form = EloquentForm::find($command->formId);
        if (! $form) {
            throw new FormNotFoundException("Form [{$command->formId}] not found.");
        }

        $field = EloquentFormField::where('form_id', $form->id)->find($command->fieldId);
        if (! $field) {
            throw new FormNotFoundException("Field [{$command->fieldId}] not found on form.");
        }

        $field->translations()->delete();
        $field->delete();

        $event = new FormUpdated((string) $form->id, (string) $form->slug);
        if ($this->eventPublisher !== null) {
            $this->eventPublisher->publish($event);
        } else {
            event($event);
        }

        return true;
    }
}
