<?php

declare(strict_types=1);

namespace Studiobarg\Media\Presentation\Http\Controllers\Concerns;

use Illuminate\Http\JsonResponse;
use Studiobarg\Media\Domain\ValueObjects\MediaDTO;

/**
 * Shared JSON payload builder for media upload endpoints, ensuring duplicate
 * SHA-256 matches return the existing record cleanly with `duplicate_reused`.
 */
trait FormatsMediaUploadResponse
{
    private const DUPLICATE_REUSED_MESSAGE = 'این تصویر قبلاً در کتابخانه رسانه موجود بود و انتخاب شد';

    protected function buildMediaUploadJsonResponse(
        MediaDTO $media,
        ?string $url,
        int $newReadyStatus = 200,
        array $extraTopLevel = [],
    ): JsonResponse {
        $isDuplicateReused = $media->duplicateReused;
        $statusCode = $isDuplicateReused ? 200 : ($media->isPending() ? 202 : $newReadyStatus);
        $message = $isDuplicateReused
            ? self::DUPLICATE_REUSED_MESSAGE
            : ($media->isPending()
                ? 'Media upload accepted for asynchronous background processing'
                : 'Media uploaded successfully');

        return response()->json(array_merge([
            'success'          => true,
            'status'           => $media->status,
            'duplicate_reused' => $isDuplicateReused,
            'message'          => $message,
            'data'             => array_merge($media->toArray(), [
                'url'              => $url,
                'duplicate_reused' => $isDuplicateReused,
            ]),
            'url'              => $url,
            'location'         => $url,
        ], $extraTopLevel), $statusCode);
    }
}
