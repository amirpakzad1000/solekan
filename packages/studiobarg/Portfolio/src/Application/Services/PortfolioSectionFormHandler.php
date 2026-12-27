<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Studiobarg\Media\Infrastructure\Persistence\Models\MediaModel;
use Studiobarg\Portfolio\Application\DTO\ProcessedFormDataDTO;
use Studiobarg\Portfolio\Application\DTO\ValidationResultDTO;
use Studiobarg\Portfolio\Application\DTO\FileUploadResultDTO;
use Studiobarg\Portfolio\Infrastructure\Models\PortfolioSectionModel;

/**
 * Service for handling portfolio section form data processing, validation, and media serialization
 * 
 * Clean Architecture & SRP compliant: Decoupled form processing and Spatie media library synchronization.
 */
class PortfolioSectionFormHandler implements PortfolioSectionFormHandlerInterface
{
    private const SUPPORTED_SECTION_TYPES = [
        'text', 'image', 'video', 'gallery', 'quote', 'features'
    ];

    private const REQUIRED_FIELDS_BY_TYPE = [
        'text' => ['translations.fa.title'],
        'image' => ['translations.fa.title', 'image'],
        'video' => ['translations.fa.title', 'video_url'],
        'gallery' => ['translations.fa.title'],
        'quote' => ['translations.fa.title', 'translations.fa.content'],
        'features' => ['translations.fa.title'],
    ];

    private const MAX_GALLERY_ITEMS = 20;
    private const MAX_FEATURE_ITEMS = 10;

    public function processFormData(array $requestData): ProcessedFormDataDTO
    {
        try {
            // Normalize content.* inputs if passed under content array
            if (isset($requestData['content']) && is_array($requestData['content'])) {
                if (!isset($requestData['image_id']) && isset($requestData['content']['image_id'])) {
                    $requestData['image_id'] = $requestData['content']['image_id'];
                }
                if (!isset($requestData['gallery_ids']) && isset($requestData['content']['gallery_ids'])) {
                    $requestData['gallery_ids'] = $requestData['content']['gallery_ids'];
                }
            }

            // 1. Validate basic structure
            $basicValidation = $this->validateBasicStructure($requestData);
            if (!$basicValidation->isValid) {
                return ProcessedFormDataDTO::failure($basicValidation->errors);
            }

            // 2. Extract and clean data
            $type = $this->sanitizeString($requestData['type'] ?? '');
            $status = (int) ($requestData['status'] ?? 1);
            $image = $this->sanitizeString($requestData['image'] ?? null);
            $videoUrl = $this->sanitizeUrl($requestData['video_url'] ?? null);

            // If an image_id is provided, resolve URL from MediaModel if available
            $imageId = $requestData['image_id'] ?? null;
            if (!empty($imageId) && class_exists(MediaModel::class)) {
                $media = MediaModel::find($imageId);
                if ($media) {
                    $image = $media->getUrl();
                }
            }

            // If gallery_ids provided, merge into metadata.images
            $galleryIds = $requestData['gallery_ids'] ?? null;
            if (!empty($galleryIds) && is_array($galleryIds) && class_exists(MediaModel::class)) {
                $galleryImages = [];
                foreach ($galleryIds as $idx => $gId) {
                    if (empty($gId)) {
                        continue;
                    }
                    $media = MediaModel::find($gId);
                    if ($media) {
                        $cp = $media->custom_properties ?? [];
                        $alt = is_array($cp['alt'] ?? null) ? ($cp['alt']['fa'] ?? $cp['alt']['en'] ?? '') : ($cp['alt'] ?? '');
                        $caption = is_array($cp['description'] ?? null) ? ($cp['description']['fa'] ?? $cp['description']['en'] ?? '') : ($cp['description'] ?? '');
                        $galleryImages[] = [
                            'id'          => (string) $media->id,
                            'url'         => $media->getUrl(),
                            'source_type' => 'upload',
                            'alt'         => $alt,
                            'caption'     => $caption,
                            'order'       => $idx,
                        ];
                    }
                }
                if (!empty($galleryImages)) {
                    $requestData['metadata'] = array_merge($requestData['metadata'] ?? [], ['images' => $galleryImages]);
                }
            }

            // 3. Process metadata based on section type
            $metadata = $this->serializeDynamicFields(
                $type,
                $requestData['metadata'] ?? []
            );

            // Sub-images for image section
            if ($type === 'image') {
                for ($i = 1; $i <= 3; $i++) {
                    $subId = $requestData["sub_image_{$i}_id"] ?? null;
                    if (!empty($subId) && class_exists(MediaModel::class)) {
                        $subMedia = MediaModel::find($subId);
                        if ($subMedia) {
                            $metadata["sub_image_{$i}"] = $subMedia->getUrl();
                            $metadata["sub_image_{$i}_id"] = (string) $subMedia->id;
                            $metadata["sub_image_{$i}_source_type"] = 'upload';
                        }
                    } elseif (isset($requestData["metadata"]["sub_image_{$i}"])) {
                        $metadata["sub_image_{$i}"] = $requestData["metadata"]["sub_image_{$i}"];
                    }
                }
            }

            // Video settings and thumbnail
            if ($type === 'video') {
                if (isset($requestData['video_settings']) && is_array($requestData['video_settings'])) {
                    $settings = $requestData['video_settings'];
                    $metadata['settings'] = [
                        'autoplay' => !empty($settings['autoplay']),
                        'controls' => !isset($settings['controls']) || !empty($settings['controls']),
                        'loop'     => !empty($settings['loop']),
                        'muted'    => !empty($settings['muted']),
                    ];
                }
                $thumbId = $requestData['video_thumbnail_id'] ?? null;
                if (!empty($thumbId) && class_exists(MediaModel::class)) {
                    $thumbMedia = MediaModel::find($thumbId);
                    if ($thumbMedia) {
                        $metadata['thumbnail_url'] = $thumbMedia->getUrl();
                        $metadata['thumbnail_id'] = (string) $thumbMedia->id;
                    }
                }
            }

            // 4. Process translations
            $translations = $this->processTranslations(
                $requestData['translations'] ?? [],
                $type
            );

            // 5. Validate processed data
            $validation = $this->validateSectionData($type, [
                'type' => $type,
                'status' => $status,
                'image' => $image,
                'image_id' => $imageId,
                'gallery_ids' => $galleryIds,
                'video_url' => $videoUrl,
                'metadata' => $metadata,
                'translations' => $translations,
            ]);

            if (!$validation->isValid) {
                return ProcessedFormDataDTO::failure($validation->errors);
            }

            return ProcessedFormDataDTO::success(
                $type,
                $status,
                $image,
                $videoUrl,
                $metadata,
                $translations
            );

        } catch (\Exception $e) {
            return ProcessedFormDataDTO::failure([
                'processing' => ['خطا در پردازش داده‌های فرم: ' . $e->getMessage()]
            ]);
        }
    }

    public function validateSectionData(string $sectionType, array $data): ValidationResultDTO
    {
        $errors = [];

        // 1. Check if section type is supported
        if (!in_array($sectionType, self::SUPPORTED_SECTION_TYPES, true)) {
            $errors['type'] = ['نوع بخش پشتیبانی نمی‌شود'];
            return ValidationResultDTO::failure($errors);
        }

        // 2. Validate required fields
        $missingFields = $this->validateRequiredFields($sectionType, $data);
        if (!empty($missingFields)) {
            $errors['required'] = ['فیلدهای اجباری خالی هستند: ' . implode(', ', $missingFields)];
        }

        // 3. Type-specific validation
        switch ($sectionType) {
            case 'video':
                if (!empty($data['video_url']) && !$this->isValidVideoUrl($data['video_url'])) {
                    $errors['video_url'] = ['آدرس ویدیو معتبر نیست'];
                }
                break;

            case 'gallery':
                $galleryValidation = $this->validateGalleryMetadata($data['metadata'] ?? []);
                if (!$galleryValidation->isValid) {
                    $errors = array_merge($errors, $galleryValidation->errors);
                }
                break;

            case 'features':
                $featuresValidation = $this->validateFeaturesMetadata($data['metadata'] ?? []);
                if (!$featuresValidation->isValid) {
                    $errors = array_merge($errors, $featuresValidation->errors);
                }
                break;

            case 'image':
                // Valid if image URL is valid or image_id is present
                if (!empty($data['image']) && empty($data['image_id']) && !$this->isValidImageUrl($data['image'])) {
                    $errors['image'] = ['آدرس تصویر معتبر نیست'];
                }
                break;
        }

        // 4. Validate translations structure
        $translationValidation = $this->validateTranslations(
            $data['translations'] ?? [],
            $sectionType
        );
        if (!$translationValidation->isValid) {
            $errors = array_merge($errors, $translationValidation->errors);
        }

        return empty($errors) 
            ? ValidationResultDTO::success() 
            : ValidationResultDTO::failure($errors);
    }

    public function serializeDynamicFields(string $sectionType, array $metadata): array
    {
        switch ($sectionType) {
            case 'gallery':
                return $this->serializeGalleryMetadata($metadata);

            case 'features':
                return $this->serializeFeaturesMetadata($metadata);

            default:
                return $this->cleanMetadata($metadata);
        }
    }

    public function handleFileUploads(array $files, string $sectionType): FileUploadResultDTO
    {
        // Media files are now handled by Spatie Media Library via syncSectionMedia
        return FileUploadResultDTO::success([]);
    }

    public function syncSectionMedia(PortfolioSectionModel $section, array $payload): void
    {
        $type = $payload['type'] ?? $section->type;

        // 1. Image section main image & sub-images
        if ($type === 'image') {
            $imageId = $payload['image_id'] ?? null;
            if ($imageId !== null) {
                $section->syncMediaById($imageId, 'image');
                if (!empty($imageId)) {
                    $media = MediaModel::find($imageId);
                    if ($media) {
                        $section->image = $media->getUrl();
                    }
                } elseif (empty($payload['image'])) {
                    $section->image = null;
                }
            } elseif (!empty($payload['image'])) {
                $section->image = $payload['image'];
            }

            // Sub images
            $meta = is_array($section->metadata) ? $section->metadata : [];
            for ($i = 1; $i <= 3; $i++) {
                $subKey = "sub_image_{$i}";
                $subIdKey = "{$subKey}_id";
                if (array_key_exists($subIdKey, $payload)) {
                    $subId = $payload[$subIdKey];
                    if (!empty($subId)) {
                        $section->syncMediaById($subId, $subKey);
                        $subMedia = MediaModel::find($subId);
                        if ($subMedia) {
                            $meta[$subKey] = $subMedia->getUrl();
                            $meta["{$subKey}_source_type"] = 'upload';
                            $meta[$subIdKey] = (string) $subMedia->id;
                        }
                    } else {
                        $section->clearMediaCollection($subKey);
                    }
                }
            }
            $section->metadata = $meta;
            $section->saveQuietly();
        }

        // 2. Gallery section
        if ($type === 'gallery') {
            if (isset($payload['gallery_ids']) && is_array($payload['gallery_ids'])) {
                $section->syncMediaGallery($payload['gallery_ids'], 'gallery');

                // Update metadata.images for instant frontend rendering
                $images = [];
                $galleryMedia = $section->getMedia('gallery');
                foreach ($galleryMedia as $idx => $m) {
                    $cp = $m->custom_properties ?? [];
                    $alt = is_array($cp['alt'] ?? null) ? ($cp['alt']['fa'] ?? $cp['alt']['en'] ?? '') : ($cp['alt'] ?? '');
                    $caption = is_array($cp['description'] ?? null) ? ($cp['description']['fa'] ?? $cp['description']['en'] ?? '') : ($cp['description'] ?? '');
                    $images[] = [
                        'id'          => (string) $m->id,
                        'url'         => $m->getUrl(),
                        'source_type' => 'upload',
                        'alt'         => $alt,
                        'caption'     => $caption,
                        'order'       => $idx,
                    ];
                }
                $meta = is_array($section->metadata) ? $section->metadata : [];
                $meta['images'] = $images;
                $section->metadata = $meta;
                $section->saveQuietly();
            }
        }

        // 3. Video thumbnail
        if ($type === 'video') {
            if (array_key_exists('video_thumbnail_id', $payload)) {
                $thumbId = $payload['video_thumbnail_id'];
                if (!empty($thumbId)) {
                    $section->syncMediaById($thumbId, 'video_thumbnail');
                    $thumbMedia = MediaModel::find($thumbId);
                    if ($thumbMedia) {
                        $meta = is_array($section->metadata) ? $section->metadata : [];
                        $meta['thumbnail_url'] = $thumbMedia->getUrl();
                        $meta['thumbnail_id'] = (string) $thumbMedia->id;
                        $section->metadata = $meta;
                        $section->saveQuietly();
                    }
                } else {
                    $section->clearMediaCollection('video_thumbnail');
                }
            }
        }
    }

    public function processTranslations(array $translations, string $sectionType): array
    {
        $processed = [];

        foreach (['fa', 'en'] as $locale) {
            if (!isset($translations[$locale])) {
                continue;
            }

            $localeData = $translations[$locale];
            $processedLocale = [];

            if (isset($localeData['title'])) {
                $processedLocale['title'] = $this->sanitizeString($localeData['title']);
            }

            if (isset($localeData['content'])) {
                $processedLocale['content'] = $this->sanitizeHtml($localeData['content']);
            }

            if (isset($localeData['description'])) {
                $processedLocale['description'] = $this->sanitizeString($localeData['description']);
            }

            if (!empty(array_filter($processedLocale))) {
                $processed[$locale] = $processedLocale;
            }
        }

        return $processed;
    }

    public function validateRequiredFields(string $sectionType, array $data): array
    {
        $requiredFields = self::REQUIRED_FIELDS_BY_TYPE[$sectionType] ?? [];
        $missingFields = [];

        foreach ($requiredFields as $field) {
            if (!Arr::has($data, $field) || empty(Arr::get($data, $field))) {
                if ($field === 'image' && (!empty($data['image_id']) || !empty(Arr::get($data, 'content.image_id')))) {
                    continue;
                }
                $missingFields[] = $field;
            }
        }

        return $missingFields;
    }

    // -------------------------------------------------------------------------
    // Private Helpers
    // -------------------------------------------------------------------------

    private function validateBasicStructure(array $data): ValidationResultDTO
    {
        $errors = [];

        if (empty($data['type'])) {
            $errors['type'] = ['نوع بخش الزامی است'];
        }

        if (!isset($data['status']) || !in_array($data['status'], [0, 1, '0', '1'], true)) {
            $errors['status'] = ['وضعیت بخش الزامی است'];
        }

        if (empty($data['translations']) || !is_array($data['translations'])) {
            $errors['translations'] = ['داده‌های ترجمه الزامی است'];
        }

        return empty($errors) 
            ? ValidationResultDTO::success() 
            : ValidationResultDTO::failure($errors);
    }

    private function validateGalleryMetadata(array $metadata): ValidationResultDTO
    {
        $errors = [];

        if (!isset($metadata['images']) || !is_array($metadata['images'])) {
            return ValidationResultDTO::success();
        }

        $images = $metadata['images'];

        if (count($images) > self::MAX_GALLERY_ITEMS) {
            $errors['gallery'] = ['حداکثر ' . self::MAX_GALLERY_ITEMS . ' تصویر مجاز است'];
        }

        foreach ($images as $index => $image) {
            if (empty($image['url']) && empty($image['id'])) {
                $errors["gallery.{$index}"] = ['آدرس یا شناسه تصویر الزامی است'];
            }
            
            if (!empty($image['alt']) && strlen($image['alt']) > 255) {
                $errors["gallery.{$index}"] = ['متن جایگزین تصویر نباید بیشتر از 255 کاراکتر باشد'];
            }

            if (!empty($image['caption']) && strlen($image['caption']) > 500) {
                $errors["gallery.{$index}"] = ['توضیحات تصویر نباید بیشتر از 500 کاراکتر باشد'];
            }
        }

        return empty($errors) 
            ? ValidationResultDTO::success() 
            : ValidationResultDTO::failure($errors);
    }

    private function validateFeaturesMetadata(array $metadata): ValidationResultDTO
    {
        $errors = [];

        if (!isset($metadata['features']) || !is_array($metadata['features'])) {
            return ValidationResultDTO::success();
        }

        $features = $metadata['features'];

        if (count($features) > self::MAX_FEATURE_ITEMS) {
            $errors['features'] = ['حداکثر ' . self::MAX_FEATURE_ITEMS . ' ویژگی مجاز است'];
        }

        // Support both bilingual features (['fa' => [...], 'en' => [...]]) and flat array
        $list = [];
        if (isset($features['fa']) || isset($features['en'])) {
            $list = array_merge($features['fa'] ?? [], $features['en'] ?? []);
        } else {
            $list = $features;
        }

        foreach ($list as $index => $feature) {
            if (empty($feature['title'])) {
                $errors["features.{$index}"] = ['عنوان ویژگی الزامی است'];
            }
        }

        return empty($errors) 
            ? ValidationResultDTO::success() 
            : ValidationResultDTO::failure($errors);
    }

    private function validateTranslations(array $translations, string $sectionType): ValidationResultDTO
    {
        $errors = [];

        if (empty($translations['fa']['title'])) {
            $errors['translations.fa.title'] = ['عنوان فارسی الزامی است'];
        }

        if ($sectionType === 'quote' && empty($translations['fa']['content'])) {
            $errors['translations.fa.content'] = ['متن نقل‌قول الزامی است'];
        }

        return empty($errors) 
            ? ValidationResultDTO::success() 
            : ValidationResultDTO::failure($errors);
    }

    private function serializeGalleryMetadata(array $metadata): array
    {
        if (!isset($metadata['images']) || !is_array($metadata['images'])) {
            return [];
        }

        $images = [];
        $index = 0;

        foreach ($metadata['images'] as $image) {
            if (empty($image['url']) && empty($image['id'])) {
                continue;
            }

            $images[] = [
                'id'          => $image['id'] ?? null,
                'url'         => $this->sanitizeUrl($image['url'] ?? '') ?? ($image['url'] ?? ''),
                'alt'         => $this->sanitizeString($image['alt'] ?? ''),
                'caption'     => $this->sanitizeString($image['caption'] ?? ''),
                'source_type' => $image['source_type'] ?? 'upload',
                'order'       => $index++,
            ];
        }

        return ['images' => $images];
    }

    private function serializeFeaturesMetadata(array $metadata): array
    {
        if (!isset($metadata['features']) || !is_array($metadata['features'])) {
            return [];
        }

        $rawFeatures = $metadata['features'];

        if (isset($rawFeatures['fa']) || isset($rawFeatures['en'])) {
            $cleanFeatures = [];
            foreach (['fa', 'en'] as $lng) {
                if (isset($rawFeatures[$lng]) && is_array($rawFeatures[$lng])) {
                    $clean = array_values(array_filter($rawFeatures[$lng], fn($item) => !empty($item['title'])));
                    if (!empty($clean)) {
                        $cleanFeatures[$lng] = $clean;
                    }
                }
            }
            return ['features' => $cleanFeatures];
        }

        $features = [];
        $index = 0;

        foreach ($rawFeatures as $feature) {
            if (empty($feature['title'])) {
                continue;
            }

            $features[] = [
                'title'       => $this->sanitizeString($feature['title']),
                'description' => $this->sanitizeString($feature['description'] ?? ''),
                'icon'        => $this->sanitizeString($feature['icon'] ?? ''),
                'value'       => $this->sanitizeString($feature['value'] ?? ''),
                'order'       => $index++,
            ];
        }

        return ['features' => $features];
    }

    private function cleanMetadata(array $metadata): array
    {
        return array_filter($metadata, function ($value) {
            return $value !== null && $value !== '';
        });
    }

    private function sanitizeString(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return trim(strip_tags((string) $value));
    }

    private function sanitizeHtml(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $allowedTags = '<p><br><strong><em><u><a><ul><ol><li><h1><h2><h3><h4><h5><h6>';
        return trim(strip_tags((string) $value, $allowedTags));
    }

    private function sanitizeUrl(?string $url): ?string
    {
        if ($url === null || $url === '') {
            return null;
        }

        $url = trim($url);

        if (str_starts_with($url, '/')) {
            return $url;
        }

        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        return $url;
    }

    private function isValidVideoUrl(string $url): bool
    {
        return (bool) preg_match('/^(https?:\/\/(www\.)?(youtube\.com|youtu\.be|vimeo\.com|aparat\.com|.*\.(mp4|webm|ogg|mov|avi))|\/.*)/i', $url);
    }

    private function isValidImageUrl(string $url): bool
    {
        return (bool) preg_match('/^(https?:\/\/.*\.(jpg|jpeg|png|gif|webp|svg)|\/.*\.(jpg|jpeg|png|gif|webp|svg))/i', $url);
    }
}
