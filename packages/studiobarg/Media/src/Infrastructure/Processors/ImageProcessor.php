<?php

declare(strict_types=1);

namespace Studiobarg\Media\Infrastructure\Processors;

use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Relations\Relation;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Studiobarg\Media\Domain\Contracts\MediaProcessorInterface;
use Studiobarg\Media\Domain\ValueObjects\MediaDTO;
use Studiobarg\Media\Domain\ValueObjects\ProcessedMedia;
use Studiobarg\Media\Infrastructure\Persistence\Models\MediaModel;

/**
 * Handles image/* MIME types.
 * Delegates conversion generation to Spatie's FileManipulator.
 * This is the ONLY class outside the adapter that may touch Spatie internals.
 */
final class ImageProcessor implements MediaProcessorInterface
{
    public function __construct(
        private readonly FileManipulator $fileManipulator,
    ) {}

    public function supports(string $mimeType): bool
    {
        return str_starts_with($mimeType, 'image/');
    }

    public function process(MediaDTO $dto): ProcessedMedia
    {
        $model = MediaModel::find($dto->id);

        if ($model === null) {
            Log::warning('ImageProcessor: media record not found', ['id' => $dto->id]);

            return ProcessedMedia::noOp($dto->id);
        }

        $modelClass = Relation::getMorphedModel((string) $model->model_type) ?? $model->model_type;
        if (is_string($modelClass) && is_a($modelClass, HasMedia::class, true)) {
            $this->fileManipulator->createDerivedFiles($model, [], false, false, false);
        }

        // Re-fetch fresh generated_conversions from the DB after Spatie writes them.
        $model->refresh();

        return new ProcessedMedia(
            mediaId: $dto->id,
            generatedConversions: $model->generated_conversions ?? [],
            meta: [
                'width'  => $model->getCustomProperty('width'),
                'height' => $model->getCustomProperty('height'),
            ],
        );
    }
}
