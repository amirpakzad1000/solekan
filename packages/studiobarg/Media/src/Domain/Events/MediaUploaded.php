<?php

declare(strict_types=1);

namespace Studiobarg\Media\Domain\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Studiobarg\Media\Domain\ValueObjects\MediaContext;
use Studiobarg\Media\Domain\ValueObjects\MediaDTO;

/**
 * Fired after a file has been stored and a pending MediaDTO has been persisted.
 * The file has NOT been processed yet at this point.
 */
final class MediaUploaded
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly MediaDTO     $media,
        public readonly MediaContext $context,
    ) {}
}
