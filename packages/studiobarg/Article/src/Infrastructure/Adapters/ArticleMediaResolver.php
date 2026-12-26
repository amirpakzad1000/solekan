<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Adapters;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Studiobarg\Article\Domain\Contracts\ArticleMediaResolverInterface;

final class ArticleMediaResolver implements ArticleMediaResolverInterface
{
    public function resolveMediaUrls(?string $mediaId, ?string $rawSrc = null, string $alt = '', string $conversion = 'public'): array
    {
        $webpUrl = null;
        $fallbackUrl = null;
        $resolvedAlt = $alt;

        // 1. Resolve via MediaModel if mediaId provided
        if (!empty($mediaId)) {
            try {
                $modelClass = '\Studiobarg\Media\Infrastructure\Persistence\Models\MediaModel';
                if (class_exists($modelClass)) {
                    /** @var object|null $model */
                    $model = $modelClass::find($mediaId);
                    if ($model) {
                        if (method_exists($model, 'getWebpUrl')) {
                            $candidate = $model->getWebpUrl($conversion) ?: $model->getWebpUrl();
                            if ($candidate !== '') {
                                $webpUrl = $candidate;
                            }
                        }

                        if (method_exists($model, 'getUrl')) {
                            $fallbackUrl = $model->getUrl($conversion !== '' ? $conversion : '');
                        }

                        if ($resolvedAlt === '') {
                            $resolvedAlt = (string) ($model->alt ?? $model->name ?? '');
                        }
                    }
                }
            } catch (\Throwable) {}
        }

        // 2. Resolve via rawSrc URL
        if (!$fallbackUrl && $rawSrc) {
            $fallbackUrl = $rawSrc;

            if (str_ends_with(strtolower($rawSrc), '.webp')) {
                $webpUrl = $rawSrc;
            } else {
                $webpCandidate = (string) preg_replace('/\.(jpe?g|png|jfif|bmp)$/i', '.webp', $rawSrc);
                if ($webpCandidate !== $rawSrc) {
                    // Check if candidate physically exists on disk
                    $disk = Storage::disk('public');
                    $relativeCandidate = str_replace(url('/storage') . '/', '', $webpCandidate);
                    $relativeCandidate = ltrim(str_replace('/storage/', '', $relativeCandidate), '/');

                    if ($disk->exists($relativeCandidate)) {
                        $webpUrl = $webpCandidate;
                    }
                }
            }
        }

        $placeholder = (string) config('media.placeholder_url', '/front/img/all-images/single-img1.png');

        return [
            'webpUrl'     => $webpUrl,
            'fallbackUrl' => $fallbackUrl ?: $placeholder,
            'alt'         => $resolvedAlt,
        ];
    }

    public function storeImageAsWebp(UploadedFile $file, string $directory = 'articles/content'): array
    {
        $disk = Storage::disk('public');
        $hashName = bin2hex(random_bytes(16));
        $webpFilename = $hashName . '.webp';
        $relativeWebpPath = trim($directory, '/') . '/' . $webpFilename;
        $fullDestPath = $disk->path($relativeWebpPath);

        $disk->makeDirectory(dirname($relativeWebpPath));

        $tempPath = $file->getRealPath() ?: $file->getPathname();
        $converted = false;

        // Try GD conversion to WebP
        if (function_exists('imagecreatefromstring') && function_exists('imagewebp')) {
            $sourceData = file_get_contents($tempPath);
            if ($sourceData !== false) {
                $image = @imagecreatefromstring($sourceData);
                if ($image !== false) {
                    imagepalettetotruecolor($image);
                    imagealphablending($image, true);
                    imagesavealpha($image, true);
                    $converted = imagewebp($image, $fullDestPath, 82);
                    imagedestroy($image);
                }
            }
        }

        // Fallback: store original file if conversion failed
        if (!$converted) {
            $storedPath = $file->store($directory, 'public');
            $url = asset('storage/' . $storedPath);
            return [
                'url'  => $url,
                'path' => $storedPath,
            ];
        }

        $url = asset('storage/' . $relativeWebpPath);
        return [
            'url'  => $url,
            'path' => $relativeWebpPath,
        ];
    }
}
