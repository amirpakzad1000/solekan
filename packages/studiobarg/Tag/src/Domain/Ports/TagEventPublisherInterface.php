<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Domain\Ports;

interface TagEventPublisherInterface
{
    /**
     * @param array<string, array<string, mixed>> $translations
     */
    public function publishCreated(string $tagId, array $translations): void;

    /**
     * @param array<string, array<string, mixed>> $translations
     */
    public function publishUpdated(string $tagId, array $translations): void;

    public function publishDeleted(string $tagId): void;
}
