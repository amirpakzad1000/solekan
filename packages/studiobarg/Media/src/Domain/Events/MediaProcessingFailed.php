<?php

declare(strict_types=1);

namespace Studiobarg\Media\Domain\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Studiobarg\Media\Domain\ValueObjects\MediaContext;
use Studiobarg\Media\Domain\ValueObjects\MediaDTO;

/**
 * Domain Event: MediaProcessingFailed
 *
 * Dispatched when background media processing encounters an unrecoverable failure
 * (e.g. video transcode crash, image corruptions, queue timeouts) or exhausts retries.
 * Handled by HandleDeadLetterMedia (DLQ) to log, alert, and clean up temporary storage.
 */
final class MediaProcessingFailed
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly MediaDTO     $media,
        public readonly MediaContext $context,
        public readonly string       $reason,
        public readonly \Throwable   $exception,
        public readonly ?string      $tempPath = null,
    ) {}
}
