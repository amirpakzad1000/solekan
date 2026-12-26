<?php

declare(strict_types=1);

namespace Studiobarg\Media\Infrastructure\FileStorage;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Studiobarg\Media\Domain\Entities\Media as MediaEntity;
use Studiobarg\Media\Domain\ValueObjects\MediaSize;
use Studiobarg\Media\Domain\ValueObjects\MediaType;
use Studiobarg\Media\Infrastructure\Persistence\Models\MediaModel;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media as SpatieMedia;

/**
 * Spatie Media Library Adapter
 * 
 * Adapter for Spatie Media Library to work with Domain entities
 */
class SpatieMediaAdapter
{
    /**
     * Upload file using Spatie Media Library
     */
    public function upload(
        HasMedia $model,
        UploadedFile $file,
        string $collection = 'default',
        ?string $name = null,
        array $customProperties = []
    ): SpatieMedia {
        $media = $model->addMedia($file)
            ->usingName($name ?? $file->getClientOriginalName())
            ->withCustomProperties($customProperties)
            ->toMediaCollection($collection);

        return $media;
    }

    /**
     * Convert Spatie Media to Domain Entity
     */
    public function toDomainEntity(SpatieMedia $spatieMedia): MediaEntity
    {
        $media = new MediaEntity(
            id: (string) $spatieMedia->id,
            name: $spatieMedia->name,
            fileName: $spatieMedia->file_name,
            mimeType: $spatieMedia->mime_type,
            size: MediaSize::fromBytes($spatieMedia->size),
            disk: $spatieMedia->disk ?? 'public',
            collectionName: $spatieMedia->collection_name
        );

        $media->setModelType($spatieMedia->model_type);
        $media->setModelId((string) $spatieMedia->model_id);
        $media->setCustomProperties($spatieMedia->custom_properties ?? []);
        $media->setGeneratedConversions($spatieMedia->generated_conversions ?? []);
        $media->setOrderColumn($spatieMedia->order_column ?? 0);

        if ($spatieMedia->created_at) {
            $media->setCreatedAt($spatieMedia->created_at);
        }

        if ($spatieMedia->updated_at) {
            $media->setUpdatedAt($spatieMedia->updated_at);
        }

        return $media;
    }

    /**
     * Find Spatie Media by ID
     */
    public function findById(string $id): ?SpatieMedia
    {
        return MediaModel::find($id);
    }

    /**
     * Delete file and conversions
     */
    public function deleteFile(SpatieMedia $media, bool $deleteConversions = true): void
    {
        $disk = Storage::disk($media->disk ?? 'public');
        
        // Delete original file
        try {
            $filePath = $media->getPath();
            $fullPath = $filePath . $media->file_name;
            
            if ($disk->exists($fullPath)) {
                $disk->delete($fullPath);
            }
        } catch (\Exception $e) {
            // Log but don't fail if file doesn't exist
            \Log::warning('Failed to delete media file', [
                'media_id' => $media->id,
                'path' => $filePath ?? null,
                'error' => $e->getMessage()
            ]);
        }

        // Delete conversions if requested
        if ($deleteConversions) {
            $conversions = $media->generated_conversions ?? [];
            foreach ($conversions as $conversionName => $generated) {
                if ($generated) {
                    try {
                        $conversionPath = $media->getPath($conversionName);
                        $conversionFileName = $this->getConversionFileName($media, $conversionName);
                        $fullConversionPath = $conversionPath . $conversionFileName;
                        
                        if ($disk->exists($fullConversionPath)) {
                            $disk->delete($fullConversionPath);
                        }
                    } catch (\Exception $e) {
                        // Log but continue with other conversions
                        \Log::warning('Failed to delete conversion', [
                            'media_id' => $media->id,
                            'conversion' => $conversionName,
                            'error' => $e->getMessage()
                        ]);
                    }
                }
            }
        }
    }

    /**
     * Get conversion file name
     */
    private function getConversionFileName(SpatieMedia $media, string $conversionName): string
    {
        $pathInfo = pathinfo($media->file_name);
        return $pathInfo['filename'] . '-' . $conversionName . '.' . $pathInfo['extension'];
    }

    /**
     * Clear media collection (delete all files in collection)
     */
    public function clearCollection(HasMedia $model, string $collection): void
    {
        $model->clearMediaCollection($collection);
    }

    /**
     * Replace media in collection (delete old, add new)
     */
    public function replaceMedia(
        HasMedia $model,
        string $collection,
        UploadedFile $file,
        ?string $name = null,
        array $customProperties = []
    ): SpatieMedia {
        // Clear existing media in collection
        $model->clearMediaCollection($collection);

        // Add new media
        return $this->upload($model, $file, $collection, $name, $customProperties);
    }
}

