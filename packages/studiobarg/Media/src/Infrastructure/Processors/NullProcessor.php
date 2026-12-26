<?php

declare(strict_types=1);

namespace Studiobarg\Media\Infrastructure\Processors;

use Studiobarg\Media\Domain\Contracts\MediaProcessorInterface;
use Studiobarg\Media\Domain\ValueObjects\MediaDTO;
use Studiobarg\Media\Domain\ValueObjects\ProcessedMedia;

/**
 * Null Object Pattern: fallback processor for unrecognised MIME types.
 * Always returns a no-op ProcessedMedia so the job completes cleanly.
 * Never throws, never blocks.
 */
final class NullProcessor implements MediaProcessorInterface
{
    public function supports(string $mimeType): bool
    {
        // Matches everything — must be registered LAST in the registry.
        return true;
    }

    public function process(MediaDTO $dto): ProcessedMedia
    {
        return ProcessedMedia::noOp($dto->id);
    }
}
