<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Application\Services;

/**
 * Interface for form data serialization service
 * Handles proper JSON serialization for dynamic fields with array indexing and field ordering preservation
 */
interface FormDataSerializationServiceInterface
{
    /**
     * Serialize form data with proper type casting and validation
     *
     * @param array $data Raw form data to serialize
     * @param string $sectionType Section type for context-aware serialization
     * @return array Properly serialized data structure
     * @throws \InvalidArgumentException If data cannot be serialized
     */
    public function serialize(array $data, string $sectionType): array;

    /**
     * Deserialize stored data back to form-friendly format
     *
     * @param array $serializedData Previously serialized data
     * @param string $sectionType Section type for context-aware deserialization
     * @return array Form-ready data structure
     * @throws \InvalidArgumentException If data cannot be deserialized
     */
    public function deserialize(array $serializedData, string $sectionType): array;

    /**
     * Validate field requirements based on section type
     *
     * @param array $data Data to validate
     * @param string $sectionType Section type to check requirements against
     * @return array List of missing required fields
     */
    public function validateRequiredFields(array $data, string $sectionType): array;

    /**
     * Normalize array indexes to ensure consistent ordering
     *
     * @param array $data Data with potentially inconsistent array indexes
     * @return array Data with normalized sequential array indexes
     */
    public function normalizeArrayIndexes(array $data): array;

    /**
     * Validate data types for form fields
     *
     * @param array $data Data to validate types for
     * @param string $sectionType Section type for type validation rules
     * @return array List of type validation errors
     */
    public function validateDataTypes(array $data, string $sectionType): array;
}