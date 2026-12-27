<?php

declare(strict_types=1);

namespace Studiobarg\Form\Application\Handlers;

use InvalidArgumentException;
use Studiobarg\Form\Application\Commands\UpdateFormCommand;
use Studiobarg\Form\Domain\Events\FormUpdated;
use Studiobarg\Form\Domain\Exceptions\FormNotFoundException;
use Studiobarg\Form\Domain\Ports\FormEventPublisherInterface;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\FormTranslationModel;

class UpdateFormHandler
{
    public function __construct(
        private readonly ?FormEventPublisherInterface $eventPublisher = null,
    ) {
    }

    public function handle(object $command): EloquentForm
    {
        if (! $command instanceof UpdateFormCommand) {
            throw new InvalidArgumentException('Expected instance of ' . UpdateFormCommand::class);
        }

        $form = EloquentForm::find($command->formId);
        if (! $form) {
            throw new FormNotFoundException("Form [{$command->formId}] not found.");
        }

        $form->update($command->attributes);

        FormTranslationModel::updateOrCreate(
            ['form_id' => $form->id, 'locale' => config('form.base_locale', 'fa')],
            ['name' => $form->name, 'settings' => $form->settings]
        );

        if (config('form.base_locale', 'fa') !== 'en' && ($command->nameEn !== null || $command->settingsEn !== null)) {
            $settingsEn = $command->settingsEn !== null ? json_decode($command->settingsEn, true) : null;
            FormTranslationModel::updateOrCreate(
                ['form_id' => $form->id, 'locale' => 'en'],
                [
                    'name' => $command->nameEn ?? $form->name,
                    'settings' => is_array($settingsEn) ? $settingsEn : null,
                ]
            );
        }

        $event = new FormUpdated((string) $form->id, (string) $form->slug);
        if ($this->eventPublisher !== null) {
            $this->eventPublisher->publish($event);
        } else {
            event($event);
        }

        return $form;
    }
}
