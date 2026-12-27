<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\DTO;

/**
 * DTO for validation results with detailed error information
 */
readonly class ValidationResultDTO
{
    public function __construct(
        public bool $isValid,
        public array $errors = [],
        public array $warnings = []
    ) {}

    /**
     * Create a successful validation result
     */
    public static function success(): self
    {
        return new self(isValid: true);
    }

    /**
     * Create a failed validation result
     */
    public static function failure(array $errors, array $warnings = []): self
    {
        return new self(
            isValid: false,
            errors: $errors,
            warnings: $warnings
        );
    }

    /**
     * Add an error to the validation result
     */
    public function addError(string $field, string $message): self
    {
        $errors = $this->errors;
        $errors[$field][] = $message;
        
        return new self(
            isValid: false,
            errors: $errors,
            warnings: $this->warnings
        );
    }

    /**
     * Add a warning to the validation result
     */
    public function addWarning(string $field, string $message): self
    {
        $warnings = $this->warnings;
        $warnings[$field][] = $message;
        
        return new self(
            isValid: $this->isValid,
            errors: $this->errors,
            warnings: $warnings
        );
    }

    /**
     * Check if there are errors for a specific field
     */
    public function hasError(string $field): bool
    {
        return isset($this->errors[$field]) && !empty($this->errors[$field]);
    }

    /**
     * Get errors for a specific field
     */
    public function getFieldErrors(string $field): array
    {
        return $this->errors[$field] ?? [];
    }

    /**
     * Get all error messages as a flat array
     */
    public function getAllErrorMessages(): array
    {
        $messages = [];
        foreach ($this->errors as $field => $fieldErrors) {
            foreach ($fieldErrors as $error) {
                $messages[] = $error;
            }
        }
        return $messages;
    }
}