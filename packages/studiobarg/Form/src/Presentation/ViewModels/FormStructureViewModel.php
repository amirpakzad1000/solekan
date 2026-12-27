<?php

declare(strict_types=1);

namespace Studiobarg\Form\Presentation\ViewModels;

use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;

/**
 * Presentation ViewModel for rendering dynamic forms.
 * Encapsulates cached form structures, active fields, multi-lingual settings,
 * automatic multipart/form-data enctype detection, and old input retention.
 */
class FormStructureViewModel
{
    /**
     * @var array<FormFieldViewModel>|null
     */
    private ?array $fieldViewModels = null;

    private readonly string $resolvedLocale;

    public function __construct(
        public readonly EloquentForm $form,
        ?string $locale = null,
        public readonly ?string $action = null,
        public readonly string $method = 'POST'
    ) {
        $this->resolvedLocale = $locale ?: (function_exists('app') ? app()->getLocale() : 'en');
    }

    public function id(): string
    {
        return (string) $this->form->id;
    }

    public function name(): string
    {
        return $this->form->getNameForLocale($this->resolvedLocale);
    }

    public function slug(): string
    {
        return (string) $this->form->slug;
    }

    public function locale(): string
    {
        return $this->resolvedLocale;
    }

    public function method(): string
    {
        return strtoupper($this->method);
    }

    public function isGet(): bool
    {
        return $this->method() === 'GET';
    }

    /**
     * Resolve submission target action URL.
     */
    public function action(): string
    {
        if ($this->action !== null && $this->action !== '') {
            return $this->action;
        }

        return route('forms.submit', [
            'locale' => $this->resolvedLocale,
            'slug' => $this->slug(),
        ]);
    }

    /**
     * Checks if any active field requires file upload capability.
     */
    public function hasFiles(): bool
    {
        foreach ($this->fields() as $field) {
            if ($field->isFile()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Return multipart/form-data when file fields are present, null otherwise.
     */
    public function enctype(): ?string
    {
        return $this->hasFiles() ? 'multipart/form-data' : null;
    }

    /**
     * Returns an array of FormFieldViewModel instances for all active fields.
     *
     * @return array<FormFieldViewModel>
     */
    public function fields(): array
    {
        if ($this->fieldViewModels !== null) {
            return $this->fieldViewModels;
        }

        $activeFields = $this->form->activeFields ?? collect();
        $total = $activeFields->count();
        $vms = [];

        foreach ($activeFields as $index => $field) {
            $vms[] = new FormFieldViewModel($field, $this->resolvedLocale, $index, $total);
        }

        $this->fieldViewModels = $vms;
        return $this->fieldViewModels;
    }

    /**
     * Localized submit button label.
     */
    public function submitButtonLabel(): string
    {
        return __('form::form.submit_button');
    }

    /**
     * Localized success message configured on the form.
     */
    public function successMessage(): ?string
    {
        $settings = $this->form->getSettingsForLocale($this->resolvedLocale);
        return $settings['success_message'] ?? config('form.default_settings.success_message');
    }
}

