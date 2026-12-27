<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Commands;

use Studiobarg\Common\Application\Bus\CommandInterface;

final class UpdateSectionCommand implements CommandInterface
{
    public function __construct(
        public readonly string  $portfolioId,
        public readonly string  $sectionId,
        public readonly string  $type,
        public readonly ?string $image,
        public readonly ?string $videoUrl,
        public readonly ?array  $metadata,
        public readonly int     $status,
        public readonly array   $translations = [],
        public readonly ?string $imageId = null,
        public readonly ?array  $galleryIds = null,
        public readonly ?string $subImage1Id = null,
        public readonly ?string $subImage2Id = null,
        public readonly ?string $subImage3Id = null,
        public readonly ?string $videoThumbnailId = null,
    ) {}
}
