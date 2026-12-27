<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Infrastructure\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Studiobarg\Media\Infrastructure\Persistence\Models\MediaModel;
use Studiobarg\Media\Infrastructure\Support\PathGenerator\ModulesPathGenerator;

class PortfolioSectionModel extends Model implements HasMedia
{
    use HasUuids, InteractsWithMedia;

    protected $table = 'portfolio_sections';

    protected $fillable = [
        'portfolio_id',
        'type',
        'image',
        'video_url',
        'metadata',
        'order',
        'status',
    ];

    protected $casts = [
        'metadata' => 'array',
        'order'    => 'integer',
        'status'   => 'integer',
    ];

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function portfolio(): BelongsTo
    {
        return $this->belongsTo(PortfolioModel::class, 'portfolio_id');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(PortfolioSectionTranslationModel::class, 'section_id');
    }

    public function translation(?string $locale = null): ?PortfolioSectionTranslationModel
    {
        $locale = $locale ?: app()->getLocale();

        if ($this->relationLoaded('translations')) {
            return $this->translations->firstWhere('locale', $locale)
                   ?? $this->translations->first();
        }

        return $this->translations()->where('locale', $locale)->first()
               ?? $this->translations()->first();
    }

    // -------------------------------------------------------------------------
    // Media Collections & Conversions
    // -------------------------------------------------------------------------

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('image')
            ->useDisk('public')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/svg+xml']);

        $this->addMediaCollection('gallery')
            ->useDisk('public')
            ->onlyKeepLatest(20)
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/svg+xml']);

        $this->addMediaCollection('sub_image_1')
            ->useDisk('public')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/svg+xml']);

        $this->addMediaCollection('sub_image_2')
            ->useDisk('public')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/svg+xml']);

        $this->addMediaCollection('sub_image_3')
            ->useDisk('public')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/svg+xml']);

        $this->addMediaCollection('video_thumbnail')
            ->useDisk('public')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(150)
            ->height(150)
            ->sharpen(10)
            ->nonQueued()
            ->performOnCollections('image', 'gallery', 'sub_image_1', 'sub_image_2', 'sub_image_3', 'video_thumbnail');

        $this->addMediaConversion('preview')
            ->width(800)
            ->height(800)
            ->sharpen(10)
            ->nonQueued()
            ->performOnCollections('image', 'gallery');
    }

    // -------------------------------------------------------------------------
    // Accessors
    // -------------------------------------------------------------------------

    public function getImageIdAttribute(): ?string
    {
        return $this->getFirstMedia('image')?->id;
    }

    public function getImageUrlAttribute(): ?string
    {
        $url = $this->getFirstMediaUrl('image');
        if ($url) {
            return $url;
        }

        return $this->image ? (str_starts_with($this->image, 'http') ? $this->image : asset($this->image)) : null;
    }

    public function getGalleryIdsAttribute(): array
    {
        return $this->getMedia('gallery')->pluck('id')->map(fn($id) => (string) $id)->toArray();
    }

    public function getGalleryPreviewsAttribute(): array
    {
        return $this->getMedia('gallery')->map(function ($media) {
            $url = $media->getUrl('preview') ?: $media->getUrl();
            return [
                'id'        => (string) $media->id,
                'url'       => $url,
                'file_name' => $media->file_name,
                'name'      => $media->name,
            ];
        })->toArray();
    }

    // -------------------------------------------------------------------------
    // Media Synchronization
    // -------------------------------------------------------------------------

    /**
     * Synchronize a single media item by ID to the target collection.
     */
    public function syncMediaById(?string $mediaId, string $collection): void
    {
        if (empty($mediaId)) {
            $this->clearMediaCollection($collection);
            return;
        }

        if (!class_exists(MediaModel::class)) {
            return;
        }

        $media = MediaModel::find($mediaId);
        if (!$media) {
            return;
        }

        $pathGenerator = new ModulesPathGenerator();
        $oldPath = $pathGenerator->getPath($media);
        $oldConversionsPath = $pathGenerator->getPathForConversions($media);

        // Delete other existing media in this collection
        $this->media()
            ->where('collection_name', $collection)
            ->where('id', '!=', $media->id)
            ->delete();

        // Associate media with model
        $media->model_type = $this->getMorphClass();
        $media->model_id = (string) $this->id;
        $media->collection_name = $collection;
        $media->save();

        $newPath = $pathGenerator->getPath($media);
        $newConversionsPath = $pathGenerator->getPathForConversions($media);

        // Physically copy files if path changed
        if ($oldPath !== $newPath) {
            $disk = Storage::disk($media->disk);
            $baseName = pathinfo($media->file_name, PATHINFO_FILENAME);

            $candidates = [
                $media->file_name,
                $baseName . '.webp',
                $baseName . '.avif',
            ];
            foreach ($candidates as $filename) {
                $from = $oldPath . $filename;
                $to   = $newPath . $filename;
                if ($disk->exists($from)) {
                    $disk->makeDirectory($newPath);
                    $disk->copy($from, $to);
                }
            }

            if ($disk->exists($oldConversionsPath)) {
                $conversionFiles = $disk->files($oldConversionsPath);
                foreach ($conversionFiles as $convFile) {
                    $filename = basename($convFile);
                    if (str_starts_with($filename, $baseName)) {
                        $from = $convFile;
                        $to   = $newConversionsPath . $filename;
                        $disk->makeDirectory($newConversionsPath);
                        $disk->copy($from, $to);
                    }
                }
            }
        }
    }

    /**
     * Attach or reassign multiple media records by ID to gallery collection.
     */
    public function syncMediaGallery(array $mediaIds, string $collection = 'gallery'): void
    {
        $mediaIds = array_values(array_filter($mediaIds, fn($id) => !empty($id)));

        // Delete media in this collection that are no longer in mediaIds
        $this->media()
            ->where('collection_name', $collection)
            ->whereNotIn('id', $mediaIds)
            ->delete();

        if (empty($mediaIds)) {
            return;
        }

        if (!class_exists(MediaModel::class)) {
            return;
        }

        $pathGenerator = new ModulesPathGenerator();

        foreach ($mediaIds as $index => $mediaId) {
            $media = MediaModel::find($mediaId);
            if (!$media) {
                continue;
            }

            $oldPath = $pathGenerator->getPath($media);
            $oldConversionsPath = $pathGenerator->getPathForConversions($media);

            $media->model_type = $this->getMorphClass();
            $media->model_id = (string) $this->id;
            $media->collection_name = $collection;
            $media->order_column = $index + 1;
            $media->save();

            $newPath = $pathGenerator->getPath($media);
            $newConversionsPath = $pathGenerator->getPathForConversions($media);

            if ($oldPath !== $newPath) {
                $disk = Storage::disk($media->disk);
                $baseName = pathinfo($media->file_name, PATHINFO_FILENAME);

                $candidates = [
                    $media->file_name,
                    $baseName . '.webp',
                    $baseName . '.avif',
                ];
                foreach ($candidates as $filename) {
                    $from = $oldPath . $filename;
                    $to   = $newPath . $filename;
                    if ($disk->exists($from)) {
                        $disk->makeDirectory($newPath);
                        $disk->copy($from, $to);
                    }
                }

                if ($disk->exists($oldConversionsPath)) {
                    $conversionFiles = $disk->files($oldConversionsPath);
                    foreach ($conversionFiles as $convFile) {
                        $filename = basename($convFile);
                        if (str_starts_with($filename, $baseName)) {
                            $from = $convFile;
                            $to   = $newConversionsPath . $filename;
                            $disk->makeDirectory($newConversionsPath);
                            $disk->copy($from, $to);
                        }
                    }
                }
            }
        }
    }
}
