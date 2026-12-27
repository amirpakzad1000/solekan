<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\Commands\UpdateService;

use Studiobarg\Service\Application\DTO\ServicePlanDTO;

final class UpdateServiceCommand
{
    public function __construct(
        public readonly int|string $id,
        public readonly int|string $categoryId,
        public readonly int|string $authorId,
        public readonly array      $translations,
        public readonly array      $sections = [],
        public readonly array      $plans = [],
        public readonly ?string    $status = 'published',
        public readonly mixed      $icon = null,
        public readonly mixed      $featured_image = null,
        public readonly mixed      $banner = null,
        public readonly mixed      $demo_video = null,
        public readonly mixed      $videoUrl = null,
        public readonly ?array     $gallery = null,
        public readonly ?array     $gallery_ids = null,
        public readonly ?string    $featured_image_id = null,
        public readonly ?string    $banner_id = null,
        public readonly ?string    $icon_id = null,
        public readonly array      $heroMediaIds = [],
        public readonly ?string    $sectionsRevision = null,
    ) {}
}
