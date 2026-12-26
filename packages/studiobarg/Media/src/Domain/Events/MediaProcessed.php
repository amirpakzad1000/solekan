<?php

declare(strict_types=1);

namespace Studiobarg\Media\Domain\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Studiobarg\Media\Domain\ValueObjects\MediaContext;
use Studiobarg\Media\Domain\ValueObjects\ProcessedMedia;

/**
 * Fired by ProcessMediaJob after a processor runs successfully.
 * Status has already been updated to 'ready' before this event is fired.
 */
final class MediaProcessed
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly ProcessedMedia $result,
        public readonly MediaContext   $context,
    ) {}
}
