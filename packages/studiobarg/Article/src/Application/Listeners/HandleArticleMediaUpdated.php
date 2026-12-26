<?php

declare(strict_types=1);

namespace Studiobarg\Article\Application\Listeners;

use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Support\Facades\Log;
use Studiobarg\Article\Application\IntegrationEvents\ArticleMediaUpdatedIntegrationEvent;
use Studiobarg\Media\Infrastructure\Adapters\SpatieMediaAdapter;
use Studiobarg\Media\Infrastructure\Persistence\Models\MediaModel;
use Studiobarg\Media\Infrastructure\Processors\MediaProcessorRegistry;

final readonly class HandleArticleMediaUpdated
{
    public function __construct(
        private MediaProcessorRegistry $processorRegistry,
        private FilesystemFactory $filesystem,
        private SpatieMediaAdapter $adapter,
    ) {}

    public function handle(ArticleMediaUpdatedIntegrationEvent $event): void
    {
        if ($event->thumbnail === null && $event->banner === null && empty($event->gallery)) {
            Log::info('[HandleArticleMediaUpdated] No media attachments to process', [
                'articleId' => $event->articleId,
            ]);

            return;
        }

        $disk = $this->filesystem->disk(config('media.disk', 'public'));

        if ($event->thumbnail !== null) {
            $this->processMediaFile($event->articleId, $event->thumbnail, 'thumbnail', $disk);
        }

        if ($event->banner !== null) {
            $this->processMediaFile($event->articleId, $event->banner, 'banner', $disk);
        }

        if (!empty($event->gallery)) {
            foreach ($event->gallery as $index => $galleryPath) {
                $this->processMediaFile($event->articleId, $galleryPath, "gallery[{$index}]", $disk);
            }
        }
    }

    private function processMediaFile(string $articleId, string $path, string $label, mixed $disk): void
    {
        if (!$disk->exists($path)) {
            Log::warning('[HandleArticleMediaUpdated] Media file not found in storage', [
                'articleId' => $articleId,
                'path'      => $path,
                'label'     => $label,
            ]);

            return;
        }

        try {
            $fileName = basename($path);

            $model = MediaModel::where('file_name', $fileName)
                ->latest('created_at')
                ->first();

            if ($model === null) {
                Log::warning('[HandleArticleMediaUpdated] No media record found for file', [
                    'articleId' => $articleId,
                    'path'      => $path,
                    'label'     => $label,
                ]);

                return;
            }

            $dto = $this->adapter->toDTO($model);

            $this->processorRegistry->process($dto);
        } catch (\Throwable $e) {
            Log::warning('[HandleArticleMediaUpdated] Failed to process media file', [
                'articleId' => $articleId,
                'path'      => $path,
                'label'     => $label,
                'error'     => $e->getMessage(),
            ]);
        }
    }
}
