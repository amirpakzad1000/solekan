<?php

declare(strict_types=1);

namespace Studiobarg\Media\Domain\ValueObjects;

/**
 * Immutable result returned by a MediaProcessorInterface::process() call.
 * Carries the generated conversion metadata so the handler can persist it.
 */
final class ProcessedMedia
{
    public function __construct(
        public readonly string $mediaId,

        /**
         * Map of conversion name → bool (was it generated?).
         * e.g. ['thumb' => true, 'public' => true, 'preview' => false]
         */
        public readonly array $generatedConversions,

        /**
         * Any additional metadata extracted by the processor
         * (e.g. image dimensions, video duration, PDF page count).
         */
        public readonly array $meta = [],

        /** Whether the processor actually did any work. */
        public readonly bool $processed = true,
    ) {}

    /**
     * Build a no-op result for the NullProcessor.
     */
    public static function noOp(string $mediaId): self
    {
        return new self(
            mediaId: $mediaId,
            generatedConversions: [],
            meta: [],
            processed: false,
        );
    }
}
