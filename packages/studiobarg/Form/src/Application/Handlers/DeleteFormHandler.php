<?php

declare(strict_types=1);

namespace Studiobarg\Form\Application\Handlers;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Studiobarg\Form\Application\Commands\DeleteFormCommand;
use Studiobarg\Form\Domain\Events\FormUpdated;
use Studiobarg\Form\Domain\Exceptions\FormNotFoundException;
use Studiobarg\Form\Domain\Ports\FormEventPublisherInterface;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;

class DeleteFormHandler
{
    public function __construct(
        private readonly ?FormEventPublisherInterface $eventPublisher = null,
    ) {
    }

    public function handle(object $command): bool
    {
        if (! $command instanceof DeleteFormCommand) {
            throw new InvalidArgumentException('Expected instance of ' . DeleteFormCommand::class);
        }

        $form = EloquentForm::find($command->formId);
        if (! $form) {
            throw new FormNotFoundException("Form [{$command->formId}] not found.");
        }

        $slug = $form->slug;

        DB::transaction(function () use ($form) {
            $form->fields()->delete();
            $form->submissions()->delete();
            $form->translations()->delete();
            $form->delete();
        });

        $event = new FormUpdated($command->formId, (string) $slug);
        if ($this->eventPublisher !== null) {
            $this->eventPublisher->publish($event);
        } else {
            event($event);
        }

        return true;
    }
}
