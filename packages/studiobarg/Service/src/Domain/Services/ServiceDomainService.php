<?php

declare(strict_types=1);

namespace Studiobarg\Service\Domain\Services;

use Psr\Log\LoggerInterface;
use Studiobarg\Service\Domain\Interfaces\ServiceRepositoryInterface;
use Studiobarg\Service\Domain\ValueObjects\ServiceSlug;

class ServiceDomainService
{
    public function __construct(
        private readonly ServiceRepositoryInterface $repository,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * Generate unique slug from title.
     */
    public function generateUniqueSlug(string $title, ?string $excludeId = null): ServiceSlug
    {
        $baseSlug = SlugGenerator::generate($title);
        $slug = $baseSlug;
        $counter = 1;

        while ($this->slugExists($slug, $excludeId)) {
            $slug = $baseSlug . '-' . $counter++;
        }

        return ServiceSlug::fromString($slug);
    }

    /**
     * Validate service creation rules.
     *
     * - Title must not be empty and must not exceed 255 characters.
     * - Description must not be empty.
     */
    public function validateServiceCreation(string $title, string $description): array
    {
        $errors = [];

        if (empty(trim($title))) {
            $errors['title'] = 'Title is required';
        } elseif (mb_strlen($title) > 255) {
            $errors['title'] = 'Title must not exceed 255 characters';
        }

        if (empty(trim($description))) {
            $errors['description'] = 'Description is required';
        }

        return $errors;
    }

    /**
     * Check if slug exists in the repository.
     */
    private function slugExists(string $slug, ?string $excludeId = null): bool
    {
        $service = $this->repository->findBySlug($slug);

        if ($service === null) {
            return false;
        }

        if ($excludeId !== null && $service->getId() === $excludeId) {
            return false;
        }

        return true;
    }
}
