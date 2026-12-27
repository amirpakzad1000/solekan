<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Domain\Events;

/**
 * Standalone domain/application event dispatched when a setting is updated.
 */
final readonly class SettingsUpdated
{
    public function __construct(
        public string $key,
        public string $group,
        public mixed $payload = null,
        public ?string $updatedBy = null,
    ) {}
}
