<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\Services;

/**
 * Domain Port for template placeholder compilation and string sanitization.
 */
interface TemplateCompilerInterface
{
    /**
     * Compiles a template string by replacing placeholders with context values.
     *
     * @param string $template
     * @param array<string, mixed> $data
     * @return string
     */
    public function compile(string $template, array $data): string;

    /**
     * Sanitizes a plain text string, stripping dangerous control characters and null bytes.
     */
    public function sanitizeString(string $input): string;
}
