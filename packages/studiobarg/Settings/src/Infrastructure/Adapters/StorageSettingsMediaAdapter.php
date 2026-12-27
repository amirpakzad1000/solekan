<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Infrastructure\Adapters;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Studiobarg\Settings\Domain\Entities\Setting;
use Studiobarg\Settings\Domain\Ports\SettingsMediaPortInterface;
use Studiobarg\Settings\Domain\Services\SettingDomainService;

final class StorageSettingsMediaAdapter implements SettingsMediaPortInterface
{
    public function __construct(
        private readonly SettingDomainService $domainService = new SettingDomainService(),
    ) {}

    public function resolveUrl(Setting $setting): ?string
    {
        $payload = $setting->getPayload();
        $url = null;

        if (is_array($payload)) {
            if ($this->ownedPath($payload)) {
                try {
                    $url = Storage::disk($payload['disk'])->url($payload['path']);
                } catch (\Throwable) {
                    $url = null;
                }
            }
            $url ??= $payload['url'] ?? $payload['value'] ?? null;
        } elseif (is_string($payload)) {
            $url = $payload;
        }

        if (! is_string($url) || trim($url) === '') {
            return null;
        }

        $trimmed = trim($url);

        return $this->domainService->isSafeUrl($trimmed) ? $trimmed : null;
    }

    public function storeAsset(Setting $setting, UploadedFile $file): array
    {
        if (! $file->isValid() || $file->getSize() > max(1, (int) config('settings.uploads.max_size_kb', 5120)) * 1024) {
            throw new InvalidArgumentException('Invalid or oversized setting asset.');
        }

        $allowedExtensions = array_map(
            'strtolower',
            (array) config('settings.uploads.allowed_mimes', ['jpg', 'jpeg', 'png', 'webp', 'gif', 'ico'])
        );
        $allowedMimeTypes = array_map(
            'strtolower',
            (array) config('settings.uploads.allowed_mimetypes', [
                'image/jpeg',
                'image/png',
                'image/webp',
                'image/gif',
                'image/x-icon',
                'image/vnd.microsoft.icon',
            ])
        );

        $guessedExt = strtolower((string) $file->guessExtension());
        $clientExt = strtolower((string) $file->getClientOriginalExtension());
        $mimeType = strtolower((string) $file->getMimeType());

        if ($guessedExt === '' || ! in_array($guessedExt, $allowedExtensions, true)) {
            throw new InvalidArgumentException("Unsupported setting upload extension: {$guessedExt}");
        }

        if ($clientExt !== '' && ! in_array($clientExt, $allowedExtensions, true)) {
            throw new InvalidArgumentException("Disallowed client file extension: {$clientExt}");
        }

        if ($mimeType === '' || ! in_array($mimeType, $allowedMimeTypes, true)) {
            throw new InvalidArgumentException("Unsupported setting upload MIME type: {$mimeType}");
        }

        $disk = (string) config('settings.uploads.disk', 'public');
        $basePath = trim((string) config('settings.uploads.path', 'settings'), '/');
        $fileName = strtolower((string) Str::ulid()) . '.' . $guessedExt;

        $storedPath = Storage::disk($disk)->putFileAs($basePath, $file, $fileName);
        if (! is_string($storedPath) || $storedPath === '') {
            throw new \RuntimeException('Failed to store uploaded setting asset.');
        }

        $url = Storage::disk($disk)->url($storedPath);

        return [
            'url' => $url,
            'path' => $storedPath,
            'disk' => $disk,
            'file_name' => $fileName,
            'mime_type' => $mimeType,
            'size' => (int) ($file->getSize() ?: 0),
        ];
    }

    public function deleteAsset(Setting $setting): void
    {
        $payload = $setting->getPayload();
        if (! is_array($payload)) {
            return;
        }

        $disk = $payload['disk'] ?? null;
        $path = $payload['path'] ?? null;

        if ($this->ownedPath($payload)) {
            try {
                if (Storage::disk($disk)->exists($path)) {
                    Storage::disk($disk)->delete($path);
                }
            } catch (\Throwable) {
                // Ignore storage cleanup failure when disk is unavailable
            }
        }
    }
    private function ownedPath(array $payload): bool
    {
        $disk = $payload['disk'] ?? null;
        $path = $payload['path'] ?? null;
        $base = trim((string) config('settings.uploads.path', 'settings'), '/');

        return $base !== '' && is_string($disk) && $disk !== ''
            && is_string($path) && str_starts_with($path, $base . '/')
            && ! str_contains($path, '..') && ! str_contains($path, '\\');
    }
}
