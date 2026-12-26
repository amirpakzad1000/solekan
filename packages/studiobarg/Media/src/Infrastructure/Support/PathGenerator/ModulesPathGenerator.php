<?php

declare(strict_types=1);

namespace Studiobarg\Media\Infrastructure\Support\PathGenerator;

use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\PathGenerator;

/**
 * Custom Path Generator for Studiobarg Modules.
 * Sanitizes all path segments to prevent directory traversal.
 */
class ModulesPathGenerator implements PathGenerator
{
    public function getPath(Media $media): string
    {
        if (empty($media->model_type)) {
            $collection = $this->sanitizeSegment((string) ($media->collection_name ?: 'default'), 'default');
            $id = $this->sanitizeSegment((string) ($media->getKey() ?? 'temp'), 'temp');

            return "media/{$collection}/{$id}/";
        }

        $moduleName = $this->sanitizeSegment($this->extractModuleName($media->model_type), 'general');
        $modelId = $this->sanitizeSegment((string) ($media->model_id ?? $media->getKey() ?? 'general'), 'general');

        return "modules/{$moduleName}/{$modelId}/";
    }

    public function getPathForConversions(Media $media): string
    {
        return $this->getPath($media) . 'conversions/';
    }

    public function getPathForResponsiveImages(Media $media): string
    {
        return $this->getPath($media) . 'responsive/';
    }

    protected function extractModuleName(?string $modelType): string
    {
        if (empty($modelType)) {
            return 'general';
        }

        $parts = explode('\\', $modelType);

        if (count($parts) >= 2 && $parts[1] !== '') {
            return strtolower($parts[1]);
        }

        $last = end($parts);

        return strtolower($last !== false && $last !== '' ? $last : 'general');
    }

    private function sanitizeSegment(string $segment, string $fallback): string
    {
        $cleaned = str_replace(['..', '/', '\\', "\0"], '', trim($segment));
        $cleaned = preg_replace('/[^a-zA-Z0-9._-]/', '_', $cleaned) ?? '';

        return $cleaned !== '' && $cleaned !== '.' ? $cleaned : $fallback;
    }
}
