<?php
namespace Studiobarg\Service\Domain\ValueObjects;

enum ServiceStatus: string
{
    case DRAFT = 'draft';
    case PUBLISHED = 'published';
    case ARCHIVED = 'archived';


    public function isActive(): bool
    {
        return $this === self::PUBLISHED;
    }
}
