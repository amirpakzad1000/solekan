<?php

declare(strict_types=1);

namespace Studiobarg\Media\Infrastructure\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Regenerate conversions for one media item (optionally only specific conversions).
 */
class RegenerateMediaConversionsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public string $mediaId,
        /** @var string[] e.g. ['public'] or [] for all */
        public array $onlyConversions = []
    ) {
        $this->onQueue(config('media-library.queue_name', 'default'));
    }

    public function handle(FileManipulator $fileManipulator): void
    {
        $media = Media::find($this->mediaId);
        if (!$media) {
            return;
        }

        $fileManipulator->createDerivedFiles(
            $media,
            $this->onlyConversions,
            false,
            false,
            false
        );
    }
}
