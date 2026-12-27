<?php

declare(strict_types=1);

namespace Studiobarg\Form\Domain\Ports;

/**
 * Optional host integration for a selection made before opening a form.
 * Input may contain untrusted IDs; the adapter owns all validation and lookup.
 * No price or other user-provided display text should be trusted.
 */
interface FormSubmissionContextResolverInterface
{
    public const FIELD = '_submission_context';

    /**
     * @return array{type: string, fields: array<string, string>, summary: array<string, string>}|null
     */
    public function resolve(string $formSlug, string $locale, array $input): ?array;
}
