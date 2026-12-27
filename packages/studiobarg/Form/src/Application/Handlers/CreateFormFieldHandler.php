<?php

declare(strict_types=1);

namespace Studiobarg\Form\Application\Handlers;

use InvalidArgumentException;
use Studiobarg\Form\Application\Commands\CreateFormFieldCommand;
use Studiobarg\Form\Domain\Events\FormUpdated;
use Studiobarg\Form\Domain\Exceptions\FormNotFoundException;
use Studiobarg\Form\Domain\Ports\FormEventPublisherInterface;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentFormField;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\FormFieldTranslationModel;

class CreateFormFieldHandler
{
    public function __construct(
        private readonly ?FormEventPublisherInterface $eventPublisher = null,
    ) {
    }

    public function handle(object $command): EloquentFormField
    {
        if (! $command instanceof CreateFormFieldCommand) {
            throw new InvalidArgumentException('Expected instance of ' . CreateFormFieldCommand::class);
        }

        $form = EloquentForm::find($command->formId);
        if (! $form) {
            throw new FormNotFoundException("Form [{$command->formId}] not found.");
        }

        $field = EloquentFormField::create(array_merge($command->attributes, [
            'form_id' => $form->id,
        ]));

        FormFieldTranslationModel::updateOrCreate(
            ['form_field_id' => $field->id, 'locale' => config('form.base_locale', 'fa')],
            [
                'label' => $field->label,
                'placeholder' => $field->placeholder,
                'help_text' => $field->help_text,
                'options' => $field->options,
            ]
        );

        if (config('form.base_locale', 'fa') !== 'en' && ($command->labelEn !== null || $command->placeholderEn !== null || $command->helpTextEn !== null || $command->optionsEn !== null)) {
            $optionsEn = is_string($command->optionsEn) ? json_decode($command->optionsEn, true) : $command->optionsEn;
            FormFieldTranslationModel::updateOrCreate(
                ['form_field_id' => $field->id, 'locale' => 'en'],
                [
                    'label' => $command->labelEn ?? $field->label,
                    'placeholder' => $command->placeholderEn ?? $field->placeholder,
                    'help_text' => $command->helpTextEn ?? $field->help_text,
                    'options' => is_array($optionsEn) ? $optionsEn : null,
                ]
            );
        }

        $event = new FormUpdated((string) $form->id, (string) $form->slug);
        if ($this->eventPublisher !== null) {
            $this->eventPublisher->publish($event);
        } else {
            event($event);
        }

        return $field;
    }
}
