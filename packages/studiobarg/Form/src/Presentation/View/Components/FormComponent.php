<?php

declare(strict_types=1);

namespace Studiobarg\Form\Presentation\View\Components;

use Illuminate\View\Component;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;
use Studiobarg\Form\Presentation\ViewModels\FormStructureViewModel;

class FormComponent extends Component
{
    public FormStructureViewModel $viewModel;
    public string $class;
    public array $submissionContext;
    public string $variant;

    /**
     * Create a new component instance.
     */
    public function __construct(
        EloquentForm|FormStructureViewModel $form,
        ?string $action = null,
        string $method = 'POST',
        string $class = '',
        ?string $locale = null,
        array $submissionContext = [],
        string $variant = ''
    ) {
        $this->viewModel = $form instanceof FormStructureViewModel
            ? $form
            : new FormStructureViewModel($form, $locale, $action, $method);

        $this->class = $class;
        $this->submissionContext = $submissionContext;
        $this->variant = $variant;
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render()
    {
        return view('form::components.form', [
            'viewModel' => $this->viewModel,
            'class' => $this->class,
            'submissionContext' => $this->submissionContext,
            'variant' => $this->variant,
        ]);
    }
}
