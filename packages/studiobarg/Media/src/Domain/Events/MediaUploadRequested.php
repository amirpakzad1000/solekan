<?php

declare(strict_types=1);

namespace Studiobarg\Media\Domain\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Studiobarg\Media\Domain\ValueObjects\MediaContext;
use Studiobarg\Media\Domain\ValueObjects\MediaDTO;

/**
 * Domain Event: MediaUploadRequested
 *
 * Dispatched immediately after an uploaded file has been validated and staged
 * to temporary storage with initial 'pending' metadata saved in the database.
 *
 * Consumed by EDA listeners to trigger asynchronous processing (ProcessMediaJob)
 * in the background without blocking the HTTP request-response cycle.
 */
final class MediaUploadRequested
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly MediaDTO     $media,
        public readonly string       $tempPath,
        public readonly MediaContext $context,
    ) {}
}

