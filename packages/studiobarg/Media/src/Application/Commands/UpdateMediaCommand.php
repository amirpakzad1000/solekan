<?php

declare(strict_types=1);

namespace Studiobarg\Media\Application\Commands;

/**
 * CQRS Command: update multilingual SEO metadata (alt, caption/description) and name.
 */
final class UpdateMediaCommand
{
    /**
     * @param  array<string, string>  $alt          Multilingual alt text, e.g. ['fa' => '...', 'en' => '...']
     * @param  array<string, string>  $description  Multilingual caption/description, e.g. ['fa' => '...', 'en' => '...']
     * @param  string|null            $name         Optional updated media name
     */
    public function __construct(
        public readonly string  $mediaId,
        public readonly array   $alt,
        public readonly array   $description,
        public readonly ?string $name = null,
    ) {}
}

