<?php

declare(strict_types=1);

namespace Studiobarg\Media\Infrastructure\Processors;

use Studiobarg\Media\Domain\Contracts\MediaProcessorInterface;
use Studiobarg\Media\Domain\ValueObjects\MediaDTO;
use Studiobarg\Media\Domain\ValueObjects\ProcessedMedia;

/**
 * Stub for video/* MIME types.
 * Plug in FFmpeg pipeline here when ready.
 * Returns noOp so the job completes cleanly and status is set to 'ready'.
 */
final class VideoProcessor implements MediaProcessorInterface
{
    public function supports(string $mimeType): bool
    {
        return str_starts_with($mimeType, 'video/');
    }

    public function process(MediaDTO $dto): ProcessedMedia
    {
        // TODO: invoke FFmpeg to generate thumbnail + compressed version.
        // $this->ffmpeg->open($path)->frame(TimeCode::fromSeconds(1))->save($thumbPath);

        return ProcessedMedia::noOp($dto->id);
    }
}
