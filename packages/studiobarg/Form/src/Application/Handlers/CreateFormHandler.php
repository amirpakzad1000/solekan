<?php

declare(strict_types=1);

namespace Studiobarg\Form\Application\Handlers;

use InvalidArgumentException;
use Studiobarg\Form\Application\Commands\CreateFormCommand;
use Studiobarg\Form\Domain\Events\FormCreated;
use Studiobarg\Form\Domain\Events\FormUpdated;
use Studiobarg\Form\Domain\Ports\FormEventPublisherInterface;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\FormTranslationModel;

class CreateFormHandler
{
    public function __construct(
        private readonly ?FormEventPublisherInterface $eventPublisher = null,
    ) {
    }

    public function handle(object $command): EloquentForm
    {
        if (! $command instanceof CreateFormCommand) {
            throw new InvalidArgumentException('Expected instance of ' . CreateFormCommand::class);
        }

        $form = EloquentForm::create($command->attributes);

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

        $this->publish(new FormCreated((string) $form->id, (string) $form->slug, (string) $form->name));
        $this->publish(new FormUpdated((string) $form->id, (string) $form->slug));

        return $form;
    }

    private function publish(object $event): void
    {
        if ($this->eventPublisher !== null) {
            $this->eventPublisher->publish($event);

            return;
        }

        event($event);
    }
}
