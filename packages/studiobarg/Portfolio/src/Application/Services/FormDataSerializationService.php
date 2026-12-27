<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Services;

use Illuminate\Support\Arr;
use InvalidArgumentException;

/**
 * Service responsible for proper JSON serialization of dynamic fields
 * Handles array indexing, field ordering preservation, and data type validation
 */
class FormDataSerializationService implements FormDataSerializationServiceInterface
{
    private const MAX_NESTED_LEVEL = 3;
    private const MAX_ARRAY_SIZE = 100;

    /**
     * Serialize form data with proper type casting and validation
     */
    public function serialize(array $data, string $sectionType): array
    {
        try {
            // Clean input data first
            $cleanedData = $this->cleanData($data);
            
            // Apply section-specific serialization rules
            $serialized = $this->applySectionSpecificRules($cleanedData, $sectionType);
            
            // Preserve field ordering
            $ordered = $this->preserveFieldOrdering($serialized, $sectionType);
            
            // Validate final result
            $this->validateSerializedData($ordered);
            
            return $ordered;
            
        } catch (\Exception $e) {
            throw new InvalidArgumentException(
                "خطا در سریالایز کردن داده‌های فرم: " . $e->getMessage()
            );
        }
    }

    /**
     * Deserialize stored data back to form-friendly format
     */
    public function deserialize(array $serializedData, string $sectionType): array
    {
        try {
            // Convert back to form format
            $formData = $this->convertToFormFormat($serializedData, $sectionType);
            
            // Restore proper array indexes
            $reindexed = $this->restoreArrayIndexes($formData, $sectionType);
            
            return $reindexed;
            
        } catch (\Exception $e) {
            throw new InvalidArgumentException(
                "خطا در بازسریالایز کردن داده‌های فرم: " . $e->getMessage()
            );
        }
    }

    /**
     * Validate field requirements based on section type
     */
    public function validateRequiredFields(array $data, string $sectionType): array
    {
        $requiredFields = $this->getRequiredFieldsByType($sectionType);
        $missingFields = [];

        foreach ($requiredFields as $fieldPath) {
            if (!Arr::has($data, $fieldPath) || $this->isEmpty(Arr::get($data, $fieldPath))) {
                $missingFields[] = $fieldPath;
            }
        }

        return $missingFields;
    }

    /**
     * Normalize array indexes to ensure consistent ordering
     */
    public function normalizeArrayIndexes(array $data): array
    {
        return $this->reindexArraysRecursively($data);
    }

    /**
     * Validate data types for form fields
     */
    public function validateDataTypes(array $data, string $sectionType): array
    {
        $errors = [];
        $typeRules = $this->getTypeRulesBySection($sectionType);

        foreach ($typeRules as $field => $expectedType) {
            if (Arr::has($data, $field)) {
                $value = Arr::get($data, $field);
                if (!$this->isValidType($value, $expectedType)) {
                    $errors[] = "فیلد {$field} باید از نوع {$expectedType} باشد";
                }
            }
        }

        return $errors;
    }

    // Private helper methods

    private function cleanData(array $data): array
    {
        // Remove null values and empty strings
        $cleaned = [];
        
        foreach ($data as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            
            if (is_array($value)) {
                $cleanedArray = $this->cleanData($value);
                if (!empty($cleanedArray)) {
                    $cleaned[$key] = $cleanedArray;
                }
            } else {
                $cleaned[$key] = $value;
            }
        }
        
        return $cleaned;
    }

    private function applySectionSpecificRules(array $data, string $sectionType): array
    {
        switch ($sectionType) {
            case 'gallery':
                return $this->serializeGalleryData($data);
                
            case 'features':
                return $this->serializeFeaturesData($data);
                
            case 'video':
                return $this->serializeVideoData($data);
                
            case 'image':
                return $this->serializeImageData($data);
                
            default:
                return $this->serializeGenericData($data);
        }
    }

    private function serializeGalleryData(array $data): array
    {
        $serialized = [];
        
        if (isset($data['images']) && is_array($data['images'])) {
            $images = [];
            $order = 0;
            
            foreach ($data['images'] as $image) {
                if (!is_array($image) || empty($image['url'])) {
                    continue;
                }
                
                $images[] = [
                    'url' => (string) $image['url'],
                    'alt' => (string) ($image['alt'] ?? ''),
                    'caption' => (string) ($image['caption'] ?? ''),
                    'order' => $order++,
                    'created_at' => now()->toISOString(),
                ];
            }
            
            $serialized['images'] = $images;
            $serialized['total_images'] = count($images);
        }
        
        return $serialized;
    }

    private function serializeFeaturesData(array $data): array
    {
        $serialized = [];
        
        if (isset($data['features']) && is_array($data['features'])) {
            $features = [];
            $order = 0;
            
            foreach ($data['features'] as $feature) {
                if (!is_array($feature) || empty($feature['title'])) {
                    continue;
                }
                
                $features[] = [
                    'title' => (string) $feature['title'],
                    'description' => (string) ($feature['description'] ?? ''),
                    'icon' => (string) ($feature['icon'] ?? ''),
                    'value' => (string) ($feature['value'] ?? ''),
                    'order' => $order++,
                    'created_at' => now()->toISOString(),
                ];
            }
            
            $serialized['features'] = $features;
            $serialized['total_features'] = count($features);
        }
        
        return $serialized;
    }

    private function serializeVideoData(array $data): array
    {
        $serialized = [];
        
        if (isset($data['video_url'])) {
            $serialized['video_url'] = (string) $data['video_url'];
            $serialized['video_type'] = $this->detectVideoType($data['video_url']);
        }
        
        if (isset($data['thumbnail'])) {
            $serialized['thumbnail'] = (string) $data['thumbnail'];
        }
        
        return $serialized;
    }

    private function serializeImageData(array $data): array
    {
        $serialized = [];
        
        if (isset($data['image_url'])) {
            $serialized['image_url'] = (string) $data['image_url'];
        }
        
        if (isset($data['alt_text'])) {
            $serialized['alt_text'] = (string) $data['alt_text'];
        }
        
        if (isset($data['caption'])) {
            $serialized['caption'] = (string) $data['caption'];
        }
        
        return $serialized;
    }

    private function serializeGenericData(array $data): array
    {
        $serialized = [];
        
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $serialized[$key] = $this->normalizeArrayIndexes($value);
            } else {
                $serialized[$key] = $value;
            }
        }
        
        return $serialized;
    }

    private function preserveFieldOrdering(array $data, string $sectionType): array
    {
        $orderRules = $this->getFieldOrderRules($sectionType);
        $ordered = [];
        
        // First, add fields in specified order
        foreach ($orderRules as $field) {
            if (array_key_exists($field, $data)) {
                $ordered[$field] = $data[$field];
            }
        }
        
        // Then add any remaining fields
        foreach ($data as $key => $value) {
            if (!array_key_exists($key, $ordered)) {
                $ordered[$key] = $value;
            }
        }
        
        return $ordered;
    }

    private function getFieldOrderRules(string $sectionType): array
    {
        $orderRules = [
            'gallery' => ['images', 'total_images'],
            'features' => ['features', 'total_features'],
            'video' => ['video_url', 'video_type', 'thumbnail'],
            'image' => ['image_url', 'alt_text', 'caption'],
        ];
        
        return $orderRules[$sectionType] ?? [];
    }

    private function validateSerializedData(array $data): void
    {
        $this->checkNestingLevel($data, 0);
        $this->checkArraySizes($data);
    }

    private function checkNestingLevel(array $data, int $currentLevel): void
    {
        if ($currentLevel > self::MAX_NESTED_LEVEL) {
            throw new InvalidArgumentException(
                "حداکثر عمق مجاز برای آرایه‌ها " . self::MAX_NESTED_LEVEL . " سطح است"
            );
        }
        
        foreach ($data as $value) {
            if (is_array($value)) {
                $this->checkNestingLevel($value, $currentLevel + 1);
            }
        }
    }

    private function checkArraySizes(array $data): void
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                if (count($value) > self::MAX_ARRAY_SIZE) {
                    throw new InvalidArgumentException(
                        "حداکثر تعداد المان‌های مجاز برای آرایه {$key}: " . self::MAX_ARRAY_SIZE
                    );
                }
                $this->checkArraySizes($value);
            }
        }
    }

    private function convertToFormFormat(array $serializedData, string $sectionType): array
    {
        switch ($sectionType) {
            case 'gallery':
                return $this->deserializeGalleryData($serializedData);
                
            case 'features':
                return $this->deserializeFeaturesData($serializedData);
                
            default:
                return $serializedData;
        }
    }

    private function deserializeGalleryData(array $data): array
    {
        $formData = [];
        
        if (isset($data['images']) && is_array($data['images'])) {
            $formData['images'] = [];
            
            foreach ($data['images'] as $index => $image) {
                $formData['images'][$index] = [
                    'url' => $image['url'] ?? '',
                    'alt' => $image['alt'] ?? '',
                    'caption' => $image['caption'] ?? '',
                ];
            }
        }
        
        return $formData;
    }

    private function deserializeFeaturesData(array $data): array
    {
        $formData = [];
        
        if (isset($data['features']) && is_array($data['features'])) {
            $formData['features'] = [];
            
            foreach ($data['features'] as $index => $feature) {
                $formData['features'][$index] = [
                    'title' => $feature['title'] ?? '',
                    'description' => $feature['description'] ?? '',
                    'icon' => $feature['icon'] ?? '',
                    'value' => $feature['value'] ?? '',
                ];
            }
        }
        
        return $formData;
    }

    private function restoreArrayIndexes(array $data, string $sectionType): array
    {
        return $this->reindexArraysRecursively($data);
    }

    private function reindexArraysRecursively(array $data): array
    {
        $reindexed = [];
        
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                // Check if this is a numeric indexed array
                if ($this->isNumericIndexedArray($value)) {
                    $reindexed[$key] = array_values($value);
                } else {
                    $reindexed[$key] = $this->reindexArraysRecursively($value);
                }
            } else {
                $reindexed[$key] = $value;
            }
        }
        
        return $reindexed;
    }

    private function isNumericIndexedArray(array $array): bool
    {
        return array_keys($array) === range(0, count($array) - 1);
    }

    private function getRequiredFieldsByType(string $sectionType): array
    {
        $requiredFields = [
            'gallery' => ['images'],
            'features' => ['features'],
            'video' => ['video_url'],
            'image' => ['image_url'],
            'text' => [],
            'quote' => [],
        ];
        
        return $requiredFields[$sectionType] ?? [];
    }

    private function getTypeRulesBySection(string $sectionType): array
    {
        $typeRules = [
            'gallery' => [
                'images' => 'array',
                'total_images' => 'integer',
            ],
            'features' => [
                'features' => 'array',
                'total_features' => 'integer',
            ],
            'video' => [
                'video_url' => 'string',
                'video_type' => 'string',
            ],
            'image' => [
                'image_url' => 'string',
                'alt_text' => 'string',
            ],
        ];
        
        return $typeRules[$sectionType] ?? [];
    }

    private function isValidType($value, string $expectedType): bool
    {
        return match ($expectedType) {
            'string' => is_string($value),
            'integer', 'int' => is_int($value),
            'float', 'double' => is_float($value),
            'boolean', 'bool' => is_bool($value),
            'array' => is_array($value),
            'object' => is_object($value),
            default => true,
        };
    }

    private function isEmpty($value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }
        
        if (is_array($value)) {
            return empty($value);
        }
        
        return false;
    }

    private function detectVideoType(string $url): string
    {
        if (strpos($url, 'youtube.com') !== false || strpos($url, 'youtu.be') !== false) {
            return 'youtube';
        }
        
        if (strpos($url, 'vimeo.com') !== false) {
            return 'vimeo';
        }
        
        if (preg_match('/\.(mp4|webm|ogg)$/i', $url)) {
            return 'direct';
        }
        
        return 'unknown';
    }
}