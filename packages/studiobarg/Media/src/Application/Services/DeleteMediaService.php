<?php

declare(strict_types=1);

namespace Studiobarg\Media\Application\Services;

use Illuminate\Support\Facades\Log;
use Studiobarg\Media\Application\DTOs\DeleteMediaDTO;
use Studiobarg\Media\Domain\Interfaces\MediaRepositoryInterface;
use Studiobarg\Media\Infrastructure\FileStorage\SpatieMediaAdapter;

/**
 * Delete Media Service
 * 
 * Application service for deleting media files
 */
class DeleteMediaService
{
    public function __construct(
        private MediaRepositoryInterface $repository,
        private SpatieMediaAdapter $spatieAdapter
    ) {
    }

    /**
     * Delete media file
     * 
     * @param DeleteMediaDTO $dto
     * @return bool
     * @throws \Exception
     */
    public function execute(DeleteMediaDTO $dto): bool
    {
        // Find media entity
        $media = $this->repository->findById($dto->mediaId);
        
        if (!$media) {
            throw new \Exception("Media not found with ID: {$dto->mediaId}");
        }

        try {
            // Get Spatie Media model for file operations
            $spatieMedia = $this->spatieAdapter->findById($dto->mediaId);
            
            // Delete file and conversions if requested (before deleting from DB)
            if ($spatieMedia && $dto->deleteFile) {
                $this->spatieAdapter->deleteFile($spatieMedia, $dto->deleteConversions);
            }

            // Delete from repository (database)
            $deleted = $this->repository->delete($media);

            if ($deleted) {
                Log::info('Media deleted successfully', [
                    'media_id' => $dto->mediaId,
                    'user_id' => auth()->id()
                ]);
            }

            return $deleted;

        } catch (\Exception $e) {
            Log::error('Failed to delete media', [
                'media_id' => $dto->mediaId,
                'error' => $e->getMessage()
            ]);

            throw $e;
        }
    }
}

