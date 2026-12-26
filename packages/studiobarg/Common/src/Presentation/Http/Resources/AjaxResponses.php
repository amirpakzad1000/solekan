<?php

declare(strict_types=1);

namespace Studiobarg\Common\Presentation\Http\Resources;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class AjaxResponses
{
    public static function successResponse(?string $message = null): JsonResponse
    {
        return response()->json([
            'message' => $message ?? 'عملیات با موفقیت انجام شد.',
        ], Response::HTTP_OK);
    }

    public static function failedResponse(?string $message = null): JsonResponse
    {
        return response()->json([
            'message' => $message ?? 'عملیات موفقیت آمیز نبود!',
        ], Response::HTTP_INTERNAL_SERVER_ERROR);
    }
}

