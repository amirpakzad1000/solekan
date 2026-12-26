<?php

declare(strict_types=1);

namespace Studiobarg\Media\Infrastructure\Processors;

use Studiobarg\Media\Domain\Contracts\MediaProcessorInterface;
use Studiobarg\Media\Domain\ValueObjects\MediaDTO;
use Studiobarg\Media\Domain\ValueObjects\ProcessedMedia;

/**
 * Strategy registry: selects the correct processor for a given MIME type.
 * No if/switch chains anywhere in application code — the registry handles routing.
 *
 * Processors are tested in registration order; first match wins.
 * NullProcessor is always the last fallback (Null Object Pattern).
 */
class MediaProcessorRegistry
{
    /** @var MediaProcessorInterface[] */
    private array $processors;

    /**
     * @param  iterable<MediaProcessorInterface>  $processors
     */
    public function __construct(iterable $processors)
    {
        // Normalise to array; tagged services from the container are iterables.
        $this->processors = iterator_to_array($processors, false);
    }

    /**
     * Resolve the first processor that supports the MIME type, or NullProcessor.
     */
    public function resolveFor(string $mimeType): MediaProcessorInterface
    {
        foreach ($this->processors as $processor) {
            if ($processor->supports($mimeType)) {
                return $processor;
            }
        }

        // This is unreachable if NullProcessor is registered last, but
        // we guard defensively so the registry never throws.
        return new NullProcessor();
    }

    /**
     * Convenience: process a DTO directly without exposing the resolved processor.
     */
    public function process(MediaDTO $dto): ProcessedMedia
    {
        return $this->resolveFor($dto->mimeType)->process($dto);
    }
}
