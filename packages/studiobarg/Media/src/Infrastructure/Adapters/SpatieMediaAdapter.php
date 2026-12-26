<?php

declare(strict_types=1);

namespace Studiobarg\Media\Infrastructure\Adapters;

use Illuminate\Http\UploadedFile;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Studiobarg\Media\Domain\Contracts\MediaStorageInterface;
use Studiobarg\Media\Domain\Events\MediaDeleted;
use Studiobarg\Media\Domain\Events\MediaUploaded;
use Studiobarg\Media\Domain\Exceptions\MediaNotFoundException;
use Studiobarg\Media\Domain\ValueObjects\MediaContext;
use Studiobarg\Media\Domain\ValueObjects\MediaDTO;
use Studiobarg\Media\Infrastructure\Persistence\Models\MediaModel;
use Studiobarg\Media\Infrastructure\Services\ImageOptimizerService;
use Studiobarg\Media\Infrastructure\Services\VideoCompressorService;
use Studiobarg\Media\Infrastructure\Support\PathGenerator\ModulesPathGenerator;

/**
 * Infrastructure adapter: wraps all Spatie Media Library interactions
 * and orchestrates asynchronous file staging and background finalization.
 *
 * This is the ONLY class in the entire application that may import from
 * the Spatie\MediaLibrary namespace.
 *
 * Application, Domain, and Presentation layers depend exclusively on
 * MediaStorageInterface — they never touch this class or Spatie directly.
 */
final class SpatieMediaAdapter implements MediaStorageInterface
{
    public function __construct(
        private readonly ImageOptimizerService $imageOptimizer,
        private readonly VideoCompressorService $videoCompressor,
    ) {}

    /**
     * Fast non-blocking file staging onto the temporary disk.
     */
    public function stage(UploadedFile $file): string
    {
        $tempDisk = (string) config('media.temp_disk', 'local');
        if (config("filesystems.disks.{$tempDisk}.driver") !== 'local') {
            throw new \RuntimeException('Media staging requires a local disk accessible to the queue worker.');
        }
        $extension = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $tempFileName = (string) Str::ulid() . '.' . $extension;

        $realPath = $file->getRealPath();
        $filePath = ($realPath !== false && $realPath !== '') ? $realPath : $file->getPathname();

        if ($filePath && file_exists($filePath)) {
            $stream = @fopen($filePath, 'rb');
            if ($stream !== false) {
                try {
                    $path = 'media_temp/' . $tempFileName;
                    $success = Storage::disk($tempDisk)->put($path, $stream);
                    if ($success) {
                        return $path;
                    }
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }
            }
        }

        $path = Storage::disk($tempDisk)->putFileAs('media_temp', $file, $tempFileName);
        if ($path === false) {
            throw new \RuntimeException('Failed to write uploaded file to temporary staging storage.');
        }

        return $path;
    }

    /**
     * Persist the initial 'pending' Media record in the database.
     */
    public function storeInitial(
        UploadedFile $file,
        string $tempPath,
        MediaContext $context,
        string $contentHash
    ): MediaDTO {
        $mediaId = (string) Str::ulid();
        $safeOriginalName = basename(str_replace(["\0", '\\'], ['', '/'], $file->getClientOriginalName()));
        $rawExtension = strtolower((string) pathinfo($safeOriginalName, PATHINFO_EXTENSION));
        $safeExtension = preg_replace('/[^a-z0-9]/', '', $rawExtension) ?: 'bin';
        $safeDisplayName = trim(strip_tags((string) ($context->meta['name'] ?? pathinfo($safeOriginalName, PATHINFO_FILENAME))));
        if ($safeDisplayName === '') {
            $safeDisplayName = $mediaId;
        }

        $model = new MediaModel();
        $model->id = $mediaId;
        $model->name = $safeDisplayName;
        $model->file_name = $mediaId . '.' . $safeExtension;
        $model->mime_type = $file->getMimeType() ?: 'application/octet-stream';
        $model->disk = (string) config('media-library.disk_name', 'public');
        $model->conversions_disk = (string) config('media-library.disk_name', 'public');
        $model->collection_name = $context->collection;
        $model->size = $file->getSize() ?: 0;
        $model->model_type = $context->modelType;
        $model->model_id = $context->modelId;
        $model->status = 'pending';
        $model->content_hash = $contentHash;
        $model->custom_properties = array_merge($context->meta, [
            'uploaded_by'   => $context->uploadedBy,
            'original_name' => $safeOriginalName,
            'temp_path'     => $tempPath,
            'seo'           => $context->getSeoMetadata(),
        ]);
        $model->manipulations = [];
        $model->responsive_images = [];
        $model->generated_conversions = [];
        $model->order_column = 0;
        $model->save();

        return $this->toDTO($model);
    }

    /**
     * Finalize media storage in the background:
     * - Strips EXIF (GPS locations, camera serials) from images
     * - Generates Next-Gen formats (WebP and AVIF)
     * - Transfers file into permanent storage structure
     * - Cleans up staged temp file
     * - Updates status to 'ready'
     */
    public function finalizeProcessing(
        string $mediaId,
        string $tempPath,
        MediaContext $context
    ): MediaDTO {
        $model = MediaModel::find($mediaId);
        if ($model === null) {
            throw new MediaNotFoundException("Media not found: {$mediaId}");
        }

        $tempDisk = Storage::disk(config('media.temp_disk', 'local'));
        if (!$tempDisk->exists($tempPath)) {
            if ($model->status === 'ready') {
                return $this->toDTO($model);
            }
            throw new \RuntimeException("Temporary staged media file not found: {$tempPath}");
        }

        $fullTempPath = $tempDisk->path($tempPath);

        // 1. Process images: strip EXIF and generate Next-Gen formats (WebP, AVIF)
        $generatedNextGen = [];
        $standardVariants = [];
        if ($model->isImage()) {
            if (config('media.conversions.strip_exif', config('media.strip_exif', true))) {
                $this->imageOptimizer->stripExif($fullTempPath);
            }

            if (config('media.conversions.auto_convert_webp', true) || config('media.generate_next_gen', true)) {
                $generatedNextGen = $this->imageOptimizer->generateNextGenFormats($fullTempPath, [
                    'webp_quality' => config('media.conversions.default_quality', config('media.webp_quality', 82)),
                    'avif_quality' => config('media.avif_quality', 75),
                ]);

                // Also generate standardized WebP variants (thumb, list, preview, public)
                $standardVariants = $this->imageOptimizer->generateStandardWebpVariants($fullTempPath);
            }
        } elseif ($model->isVideo()) {
            $this->videoCompressor->compress($fullTempPath);
        }

        // 2. Determine target path using ModulesPathGenerator
        $destDisk = Storage::disk($model->disk);
        $pathGenerator = new ModulesPathGenerator();
        $destinationDir = $pathGenerator->getPath($model);
        $conversionsDir = $pathGenerator->getPathForConversions($model);
        $finalFileName = $model->file_name;
        $finalRelativePath = $destinationDir . $finalFileName;
        $baseName = pathinfo($finalFileName, PATHINFO_FILENAME);

        // Stream originals and conversions instead of allocating whole-file strings.
        $this->writeFile($destDisk, $finalRelativePath, $fullTempPath);
        $generatedConversions = $model->generated_conversions ?? [];
        foreach ($generatedNextGen as $format => $generatedFilePath) {
            if (is_file($generatedFilePath)) {
                $this->writeFile($destDisk, $destinationDir . $baseName . '.' . $format, $generatedFilePath);
                $this->writeFile($destDisk, $conversionsDir . $baseName . '-' . $format . '.' . $format, $generatedFilePath);
                $generatedConversions[$format] = true;
            }
        }

        foreach ($standardVariants as $variantName => $variantFilePath) {
            if (is_file($variantFilePath)) {
                $this->writeFile($destDisk, $conversionsDir . $baseName . '-' . $variantName . '.webp', $variantFilePath);
                $generatedConversions[$variantName] = true;
            }
        }

        // 3. Update database record status to ready
        $finalFileSize = $destDisk->size($finalRelativePath);
        $customProperties = $model->custom_properties ?? [];
        unset($customProperties['temp_path']);
        $customProperties['next_gen'] = array_keys($generatedNextGen);

        $model->update([
            'size'                  => $finalFileSize,
            'status'                => 'ready',
            'custom_properties'     => $customProperties,
            'generated_conversions' => $generatedConversions,
        ]);

        // Only remove local files after successful persistence.
        foreach (array_unique(array_merge($generatedNextGen, $standardVariants)) as $generatedFile) {
            if ($generatedFile !== $fullTempPath && is_file($generatedFile)) {
                @unlink($generatedFile);
            }
        }
        $tempDisk->delete($tempPath);

        return $this->toDTO($model->fresh());
    }

    private function writeFile(Filesystem $disk, string $destination, string $source): void
    {
        $stream = fopen($source, 'rb');
        if ($stream === false) {
            throw new \RuntimeException('Could not open staged media for streaming.');
        }

        try {
            if (!$disk->put($destination, $stream)) {
                throw new \RuntimeException('Could not write media to its configured storage disk.');
            }
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }

    /**
     * Synchronous store fallback (for compatibility or non-queued pipelines)
     */
    public function store(UploadedFile $file, MediaContext $context): MediaDTO
    {
        $realPath = $file->getRealPath();
        $filePath = ($realPath !== false && $realPath !== '') ? $realPath : $file->getPathname();
        $hash = hash_file('sha256', $filePath);
        $tempPath = $this->stage($file);
        $dto = $this->storeInitial($file, $tempPath, $context, $hash);

        event(new MediaUploaded($dto, $context));

        return $this->finalizeProcessing($dto->id, $tempPath, $context);
    }

    public function delete(string $mediaId): void
    {
        $model = MediaModel::find($mediaId);

        if ($model === null) {
            throw new MediaNotFoundException("Media not found: {$mediaId}");
        }

        $context = new MediaContext(
            modelType: (string) $model->model_type,
            modelId: (string) $model->model_id,
            collection: (string) $model->collection_name,
            uploadedBy: 0,
        );

        // Remove physical files (including Next-Gen webp/avif)
        $destDisk = Storage::disk($model->disk);
        $pathGenerator = new ModulesPathGenerator();
        $destinationDir = $pathGenerator->getPath($model);
        
        $destDisk->delete($destinationDir . $model->file_name);
        $destDisk->delete($destinationDir . pathinfo($model->file_name, PATHINFO_FILENAME) . '.webp');
        $destDisk->delete($destinationDir . pathinfo($model->file_name, PATHINFO_FILENAME) . '.avif');

        // Delete Eloquent record
        $model->delete();

        event(new MediaDeleted($mediaId, $context));
    }

    public function getUrl(string $mediaId, string $conversion = ''): string
    {
        $model = MediaModel::find($mediaId);

        if ($model === null) {
            return (string) config('media.placeholder_url', '/front/img/all-images/single-img1.png');
        }

        $pathGenerator = new ModulesPathGenerator();
        $dir = $pathGenerator->getPath($model);

        // Next-gen format resolution
        if (in_array($conversion, ['webp', 'avif'], true)) {
            $nextGenFile = pathinfo($model->file_name, PATHINFO_FILENAME) . '.' . $conversion;
            $destDisk = Storage::disk($model->disk);
            if ($destDisk->exists($dir . $nextGenFile)) {
                return $destDisk->url($dir . $nextGenFile);
            }
        }

        if ($conversion !== '') {
            return $model->getUrl($conversion);
        }

        return $model->getUrl();
    }

    public function exists(string $mediaId): bool
    {
        return MediaModel::where('id', $mediaId)->exists();
    }

    // -------------------------------------------------------------------------
    // Internal helpers
    // -------------------------------------------------------------------------

    public function toDTO(MediaModel $model): MediaDTO
    {
        return new MediaDTO(
            id: (string) $model->id,
            name: (string) $model->name,
            fileName: (string) $model->file_name,
            mimeType: (string) $model->mime_type,
            disk: (string) ($model->disk ?? 'public'),
            collection: (string) $model->collection_name,
            size: (int) $model->size,
            modelType: $model->model_type,
            modelId: $model->model_id !== null ? (string) $model->model_id : null,
            status: (string) ($model->status ?? 'pending'),
            contentHash: $model->content_hash ?? null,
            cdnUrl: $model->cdn_url ?? null,
            customProperties: $model->custom_properties ?? [],
            generatedConversions: $model->generated_conversions ?? [],
            orderColumn: (int) ($model->order_column ?? 0),
            createdAt: $model->created_at
                ? \DateTimeImmutable::createFromMutable($model->created_at->toDateTime())
                : null,
            updatedAt: $model->updated_at
                ? \DateTimeImmutable::createFromMutable($model->updated_at->toDateTime())
                : null,
        );
    }
}
