<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\Services;

use Eventing\Contracts\EventBusInterface;
use Studiobarg\Service\Domain\Entities\Service;
use Studiobarg\Service\Domain\Interfaces\ServiceRepositoryInterface;
use Studiobarg\Service\Domain\Interfaces\ServiceFaqProvider;
use Studiobarg\Service\Domain\Interfaces\SpecialOfferProvider;
use Studiobarg\Service\Domain\Interfaces\PortfolioProvider;
use Studiobarg\Service\Domain\Services\ServiceDomainService;
use Studiobarg\Service\Domain\Events\ServiceCreated;
use Studiobarg\Service\Domain\Events\ServiceUpdated;
use Studiobarg\Service\Domain\Events\ServicePublished;
use Studiobarg\Service\Domain\Events\ServiceDeleted;
use Studiobarg\Service\Domain\Collections\PaginatedResult;
use Studiobarg\Service\Application\DTO\ServiceDTO;
use Studiobarg\Service\Application\DTO\ServiceDetailDTO;
use Studiobarg\Service\Domain\ValueObjects\ServiceSlug;

/**
 * @deprecated Use Command/Query Handlers directly instead (CreateServiceCommandHandler, UpdateServiceCommandHandler, etc.)
 */
class ServiceApplicationService
{
    /**
     * @deprecated Use Command/Query Handlers directly instead.
     */
    public function __construct(
        private ServiceRepositoryInterface $repository,
        private ServiceDomainService $domainService,
        private ServiceFaqProvider $faqProvider,
        private SpecialOfferProvider $offerProvider,
        private PortfolioProvider $portfolioProvider,
        private EventBusInterface $eventBus,
    ) {}

    // ... [Previous methods like getServices, getServiceBySlug, etc. remain exactly as you defined them] ...

    /**
     * Create service
     *
     * @deprecated Use CreateServiceCommandHandler instead.
     */
    public function createService(array $data): ServiceDTO
    {
        // Map description to body for backward compatibility
        if (isset($data['description']) && !isset($data['body'])) {
            $data['body'] = $data['description'];
        }

        // Validate using domain service
        $errors = $this->domainService->validateServiceCreation(
            $data['title'] ?? '',
            $data['body'] ?? '',
            $data['category_id'] ?? null
        );

        if (!empty($errors)) {
            throw new \InvalidArgumentException('Validation failed: ' . json_encode($errors));
        }

        // Generate slug if not provided or if it's empty
        if (empty($data['slug'] ?? null)) {
            $slug = $this->domainService->generateUniqueSlug($data['title'] ?? '');
        } else {
            $slug = ServiceSlug::fromString($data['slug']);
        }

        // Calculate reading time
        $readingTime = $this->domainService->calculateReadingTime($data['body'] ?? '');

        // Determine excerpt/short_description
        $excerpt = $data['excerpt'] ?? $data['short_description'] ?? '';
        if (empty($excerpt) && !empty($data['body'])) {
            $text = strip_tags($data['body']);
            $excerpt = mb_strlen($text) > 200 ? mb_substr($text, 0, 200) . '...' : $text;
        }

        // Instantiate the Domain Entity
        $service = Service::create(
            title: $data['title'],
            slug: $slug->getValue(),
            body: $data['body'],
            categoryId: $data['category_id'] ?? null,
            authorId: $data['author_id'] ?? null,
            excerpt: $excerpt,
            readingTime: $readingTime,
            status: $data['status'] ?? 'draft'
        );

        // Save via repository
        $this->repository->save($service, $data);

        // Dispatch Domain Event
        $this->eventBus->publish(new ServiceCreated($service));

        return $this->fromEntity($service);
    }

    /**
     * Update an existing service
     *
     * @deprecated Use UpdateServiceCommandHandler instead.
     */
    public function updateService(string $id, array $data): ServiceDTO
    {
        $existingService = $this->repository->findById($id);

        if ($existingService === null) {
            throw new \InvalidArgumentException("Service not found with ID: {$id}");
        }

        // Map description to body for backward compatibility
        if (isset($data['description']) && !isset($data['body'])) {
            $data['body'] = $data['description'];
        }

        // Regenerate reading time if body changed
        $readingTime = $existingService->getReadingTime();
        if (isset($data['body']) && $data['body'] !== $existingService->getBody()) {
            $readingTime = $this->domainService->calculateReadingTime($data['body']);
        }

        // Update Entity (Immutability pattern: assuming update() returns a new mutated instance)
        $updatedService = $existingService->update(
            title: $data['title'] ?? $existingService->getTitle(),
            body: $data['body'] ?? $existingService->getBody(),
            categoryId: $data['category_id'] ?? $existingService->getCategoryId(),
            excerpt: $data['excerpt'] ?? $data['short_description'] ?? $existingService->getExcerpt(),
            readingTime: $readingTime,
            status: $data['status'] ?? $existingService->getStatus()->getValue()
        );

        $wasPublished = $existingService->isPublished();

        $this->repository->save($updatedService, $data);

        $this->eventBus->publish(new ServiceUpdated($updatedService, array_keys($data)));

        if (!$wasPublished && $updatedService->isPublished()) {
            $this->eventBus->publish(new ServicePublished($updatedService));
        }

        return $this->fromEntity($updatedService);
    }

    /**
     * @deprecated Use DeleteServiceCommandHandler instead.
     */
    public function deleteService(string $id): bool
    {
        $service = $this->repository->findById($id);

        if ($service === null) {
            return false;
        }

        $result = $this->repository->delete($id);

        if ($result) {
            $this->eventBus->publish(new ServiceDeleted($service, false));
        }

        return $result;
    }

    /**
     * Map Entity to DTO
     */
    private function fromEntity(Service $service): ServiceDTO
    {
        return new ServiceDTO(
            id: $service->getId(),
            title: $service->getTitle(),
            slug: $service->getSlug()->getValue(),
            excerpt: $service->getExcerpt(),
            body: $service->getBody(),
            categoryId: $service->getCategoryId(),
            authorId: $service->getAuthorId(),
            status: $service->getStatus()->getValue(),
            createdAt: $service->getCreatedAt(),
            updatedAt: $service->getUpdatedAt()
        );
    }

    /**
     * Build detailed DTO aggregating Domain Entity with related provider data
     */
    private function buildServiceDetail(Service $service): ServiceDetailDTO
    {
        $baseDTO = $this->fromEntity($service);

        // Fetch related data utilizing injected Providers
        $faqs = $this->faqProvider->getFaqsForService($service->getId());
        $specialOffers = $this->offerProvider->getOffersForService($service->getId());
        $portfolios = $this->portfolioProvider->getPortfoliosForService($service->getId());

        return new ServiceDetailDTO(
            service: $baseDTO,
            faqs: $faqs,
            specialOffers: $specialOffers,
            portfolios: $portfolios
        );
    }
}
