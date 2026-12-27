<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\DTO;

/**
 * DTO for file upload processing results
 */
readonly class FileUploadResultDTO
{
    public function __construct(
        public bool $isSuccessful,
        public array $uploadedFiles = [],
        public array $errors = [],
        public array $warnings = []
    ) {}

    /**
     * Create a successful upload result
     */
    public static function success(array $uploadedFiles): self
    {
        return new self(
            isSuccessful: true,
            uploadedFiles: $uploadedFiles,
            errors: [],
            warnings: []
        );
    }

    /**
     * Create a failed upload result
     */
    public static function failure(array $errors, array $warnings = []): self
    {
        return new self(
            isSuccessful: false,
            uploadedFiles: [],
            errors: $errors,
            warnings: $warnings
        );
    }

    /**
     * Create a partial success result (some files uploaded, some failed)
     */
    public static function partial(
        array $uploadedFiles,
        array $errors,
        array $warnings = []
    ): self {
        return new self(
            isSuccessful: !empty($uploadedFiles),
            uploadedFiles: $uploadedFiles,
            errors: $errors,
            warnings: $warnings
        );
    }

    /**
     * Get uploaded file information
     */
    public function getUploadedFileIds(): array
    {
        return array_column($this->uploadedFiles, 'id');
    }

    /**
     * Get uploaded file URLs
     */
    public function getUploadedFileUrls(): array
    {
        return array_column($this->uploadedFiles, 'url');
    }

    /**
     * Check if any files were uploaded successfully
     */
    public function hasUploadedFiles(): bool
    {
        return !empty($this->uploadedFiles);
    }

    /**
     * Get all error messages as a flat array
     */
    public function getAllErrorMessages(): array
    {
        $messages = [];
        foreach ($this->errors as $field => $fieldErrors) {
            if (is_array($fieldErrors)) {
                foreach ($fieldErrors as $error) {
                    $messages[] = $error;
                }
            } else {
                $messages[] = $fieldErrors;
            }
        }
        return $messages;
    }
}