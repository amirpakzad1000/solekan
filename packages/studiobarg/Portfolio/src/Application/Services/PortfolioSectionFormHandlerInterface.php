<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Services;

use Studiobarg\Portfolio\Application\DTO\ProcessedFormDataDTO;
use Studiobarg\Portfolio\Application\DTO\ValidationResultDTO;
use Studiobarg\Portfolio\Application\DTO\FileUploadResultDTO;
use Studiobarg\Portfolio\Infrastructure\Models\PortfolioSectionModel;

/**
 * Interface for handling portfolio section form data processing, validation, and serialization
 */
interface PortfolioSectionFormHandlerInterface
{
    /**
     * Process complete form data including dynamic fields, media, and translations
     *
     * @param array $requestData Raw form data from request
     * @return ProcessedFormDataDTO Processed and validated form data
     */
    public function processFormData(array $requestData): ProcessedFormDataDTO;

    /**
     * Validate section data based on section type and business rules
     *
     * @param string $sectionType Type of section (text, image, video, gallery, quote, features)
     * @param array $data Section data to validate
     * @return ValidationResultDTO Validation result with errors if any
     */
    public function validateSectionData(string $sectionType, array $data): ValidationResultDTO;

    /**
     * Serialize dynamic fields (gallery items, features) into proper metadata structure
     *
     * @param string $sectionType Type of section for context-aware serialization
     * @param array $metadata Raw metadata from form
     * @return array Properly serialized metadata structure
     */
    public function serializeDynamicFields(string $sectionType, array $metadata): array;

    /**
     * Handle file uploads for section types that require media
     *
     * @param array $files Uploaded files from request
     * @param string $sectionType Type of section for validation context
     * @return FileUploadResultDTO Result of file upload processing
     */
    public function handleFileUploads(array $files, string $sectionType): FileUploadResultDTO;

    /**
     * Clean and normalize translation data for multi-language support
     *
     * @param array $translations Raw translation data from form
     * @param string $sectionType Section type for context-aware cleaning
     * @return array Cleaned and normalized translation data
     */
    public function processTranslations(array $translations, string $sectionType): array;

    /**
     * Validate required fields based on section type
     *
     * @param string $sectionType Type of section
     * @param array $data Complete section data
     * @return array Array of missing required fields
     */
    public function validateRequiredFields(string $sectionType, array $data): array;

    /**
     * Synchronize section media items (single images, galleries, sub-images, video thumbnails)
     * via Spatie Media Library and update corresponding metadata attributes.
     *
     * @param PortfolioSectionModel $section The persisted section model
     * @param array $payload Array containing image_id, gallery_ids, etc.
     * @return void
     */
    public function syncSectionMedia(PortfolioSectionModel $section, array $payload): void;
}
