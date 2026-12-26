<?php

declare(strict_types=1);

namespace Studiobarg\Media\Domain\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Studiobarg\Media\Domain\ValueObjects\MediaContext;

/**
 * Fired after a media record and its physical files have been deleted.
 * Listeners should purge caches, search indexes, CDN edges, etc.
 */
final class MediaDeleted
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly string       $mediaId,
        public readonly MediaContext $context,
    ) {}
}
