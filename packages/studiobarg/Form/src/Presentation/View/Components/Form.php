<?php

declare(strict_types=1);

namespace Studiobarg\Form\Presentation\View\Components;

/**
 * Namespace-compatible wrapper for <x-form::form />.
 *
 * Laravel resolves <x-form::form /> via Blade component namespaces to a class named "Form"
 * under the registered namespace. This class simply reuses the existing FormComponent behavior.
 */
class Form extends FormComponent
{
    // Intentionally empty.
}


