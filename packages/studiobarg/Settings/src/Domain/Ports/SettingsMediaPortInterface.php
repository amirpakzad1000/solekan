<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Domain\Ports;

use Illuminate\Http\UploadedFile;
use Studiobarg\Settings\Domain\Entities\Setting;

/**
 * Hexagonal port for resolving, storing, and deleting setting media assets
 * (e.g. logo, favicon, hero images) without coupling to a concrete media library.
 */
interface SettingsMediaPortInterface
{
    public function resolveUrl(Setting $setting): ?string;

    /**
     * Store an uploaded setting asset and return normalized metadata.
     *
     * @return array{
     *     url: string,
     *     path: string,
     *     disk: string,
     *     file_name: string,
     *     mime_type: string,
     *     size: int
     * }
     */
    public function storeAsset(Setting $setting, UploadedFile $file): array;

    public function deleteAsset(Setting $setting): void;
}
