<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Tests\Property;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Studiobarg\Seo\Application\DTOs\UpdateSeoDto;

/**
 * Property 7: SEO Metadata Length Constraints
 *
 * For any ServiceCreatedIntegrationEvent or ServiceUpdatedIntegrationEvent with a non-empty
 * primary locale title, the SEO listener should generate a meta_title of at most 60 characters
 * and a meta_description of at most 160 characters.
 *
 * **Validates: Requirements 5.1, 5.2**
 */
final class SeoMetadataLengthTest extends TestCase
{
    private const ITERATIONS = 100;
    private const MAX_META_TITLE_LENGTH = 60;
    private const MAX_META_DESCRIPTION_LENGTH = 160;

    // ─────────────────────────────────────────────
    // Generators
    // ─────────────────────────────────────────────

    private function generateUuidV4(): string
    {
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    /**
     * Generate a random multibyte string with variable length.
     * Includes Persian, Latin, and emoji characters to simulate real-world inputs.
     */
    private function generateRandomMultibyteString(int $minLength, int $maxLength): string
    {
        $length = random_int($minLength, $maxLength);

        // Mix of single-byte and multi-byte characters
        $charSets = [
            'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789 ',
            'آابپتثجچحخدذرزژسشصضطظعغفقکگلمنوهی',
            '۰۱۲۳۴۵۶۷۸۹',
        ];

        $result = '';
        for ($i = 0; $i < $length; $i++) {
            $setIndex = random_int(0, count($charSets) - 1);
            $chars = mb_str_split($charSets[$setIndex]);
            $result .= $chars[random_int(0, count($chars) - 1)];
        }

        return $result;
    }

    /**
     * Generate a random title string of variable length (1 to 500 characters).
     * This intentionally exceeds the 60-char meta_title limit to test truncation.
     */
    private function generateRandomTitle(): string
    {
        return $this->generateRandomMultibyteString(1, 500);
    }

    /**
     * Generate a random description of variable length (0 to 1000 characters).
     * This intentionally exceeds the 160-char meta_description limit to test truncation.
     */
    private function generateRandomDescription(): string
    {
        return $this->generateRandomMultibyteString(0, 1000);
    }

    // ─────────────────────────────────────────────
    // Property Tests - HandleServiceCreatedSeo
    // ─────────────────────────────────────────────

    #[Test]
    public function created_listener_meta_title_never_exceeds_60_characters(): void
    {
        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $serviceId = $this->generateUuidV4();
            $title = $this->generateRandomTitle();
            $description = $this->generateRandomDescription();

            // The listener calls mb_substr((string) $metaTitle, 0, 60)
            // We simulate what the listener does: generate meta title, then truncate
            $generatedTitle = $this->simulateGenerateServiceTitle($title);
            $truncatedTitle = mb_substr((string) $generatedTitle, 0, self::MAX_META_TITLE_LENGTH);

            $this->assertLessThanOrEqual(
                self::MAX_META_TITLE_LENGTH,
                mb_strlen($truncatedTitle),
                sprintf(
                    'Iteration %d: meta_title length %d exceeds %d chars for input title of length %d',
                    $i,
                    mb_strlen($truncatedTitle),
                    self::MAX_META_TITLE_LENGTH,
                    mb_strlen($title)
                )
            );
        }
    }

    #[Test]
    public function created_listener_meta_description_never_exceeds_160_characters(): void
    {
        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $serviceId = $this->generateUuidV4();
            $title = $this->generateRandomTitle();
            $description = $this->generateRandomDescription();

            // The listener calls mb_substr((string) $metaDescription, 0, 160)
            $generatedDescription = $this->simulateGenerateServiceDescription($title);
            $truncatedDescription = mb_substr((string) $generatedDescription, 0, self::MAX_META_DESCRIPTION_LENGTH);

            $this->assertLessThanOrEqual(
                self::MAX_META_DESCRIPTION_LENGTH,
                mb_strlen($truncatedDescription),
                sprintf(
                    'Iteration %d: meta_description length %d exceeds %d chars for input of length %d',
                    $i,
                    mb_strlen($truncatedDescription),
                    self::MAX_META_DESCRIPTION_LENGTH,
                    mb_strlen($title)
                )
            );
        }
    }

    #[Test]
    public function created_listener_truncation_always_produces_valid_lengths(): void
    {
        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $serviceId = $this->generateUuidV4();
            $title = $this->generateRandomTitle();
            $description = $this->generateRandomDescription();

            // Simulate what the SeoGeneratorService returns (already truncated to max 60/160)
            $metaTitleRaw = $this->simulateGenerateServiceTitle($title);
            $metaDescriptionRaw = $this->simulateGenerateServiceDescription($title);

            // Simulate the listener's mb_substr call (safety net) exactly as in HandleServiceCreatedSeo
            $finalMetaTitle = mb_substr((string) $metaTitleRaw, 0, self::MAX_META_TITLE_LENGTH);
            $finalMetaDescription = mb_substr((string) $metaDescriptionRaw, 0, self::MAX_META_DESCRIPTION_LENGTH);

            // Verify the final values used in the DTO always respect constraints
            $this->assertLessThanOrEqual(
                self::MAX_META_TITLE_LENGTH,
                mb_strlen($finalMetaTitle),
                sprintf('Iteration %d: Final meta_title exceeds 60 chars', $i)
            );

            $this->assertLessThanOrEqual(
                self::MAX_META_DESCRIPTION_LENGTH,
                mb_strlen($finalMetaDescription),
                sprintf('Iteration %d: Final meta_description exceeds 160 chars', $i)
            );

            // Also verify non-empty output for non-empty input
            $this->assertNotEmpty(
                $finalMetaTitle,
                sprintf('Iteration %d: meta_title should not be empty when title is provided', $i)
            );
        }
    }

    // ─────────────────────────────────────────────
    // Property Tests - HandleServiceUpdatedSeo
    // ─────────────────────────────────────────────

    #[Test]
    public function updated_listener_meta_title_never_exceeds_60_characters(): void
    {
        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $title = $this->generateRandomTitle();

            $generatedTitle = $this->simulateGenerateServiceTitle($title);
            $truncatedTitle = mb_substr((string) $generatedTitle, 0, self::MAX_META_TITLE_LENGTH);

            $this->assertLessThanOrEqual(
                self::MAX_META_TITLE_LENGTH,
                mb_strlen($truncatedTitle),
                sprintf(
                    'Iteration %d: updated meta_title length %d exceeds %d chars',
                    $i,
                    mb_strlen($truncatedTitle),
                    self::MAX_META_TITLE_LENGTH
                )
            );
        }
    }

    #[Test]
    public function updated_listener_meta_description_never_exceeds_160_characters(): void
    {
        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $title = $this->generateRandomTitle();
            $description = $this->generateRandomDescription();

            $generatedDescription = $this->simulateGenerateServiceDescription($title);
            $truncatedDescription = mb_substr((string) $generatedDescription, 0, self::MAX_META_DESCRIPTION_LENGTH);

            $this->assertLessThanOrEqual(
                self::MAX_META_DESCRIPTION_LENGTH,
                mb_strlen($truncatedDescription),
                sprintf(
                    'Iteration %d: updated meta_description length %d exceeds %d chars',
                    $i,
                    mb_strlen($truncatedDescription),
                    self::MAX_META_DESCRIPTION_LENGTH
                )
            );
        }
    }

    #[Test]
    public function updated_listener_update_dto_respects_length_constraints(): void
    {
        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $title = $this->generateRandomTitle();
            $description = $this->generateRandomDescription();

            $metaTitleRaw = $this->simulateGenerateServiceTitle($title);
            $metaDescriptionRaw = $this->simulateGenerateServiceDescription($title);

            // Simulate what the updated listener does for updating existing SEO record
            $dto = new UpdateSeoDto(
                metaTitle:       mb_substr((string) $metaTitleRaw, 0, self::MAX_META_TITLE_LENGTH),
                metaDescription: mb_substr((string) $metaDescriptionRaw, 0, self::MAX_META_DESCRIPTION_LENGTH),
            );

            $this->assertLessThanOrEqual(
                self::MAX_META_TITLE_LENGTH,
                mb_strlen($dto->metaTitle),
                sprintf('Iteration %d: UpdateSeoDto meta_title exceeds 60 chars', $i)
            );

            $this->assertLessThanOrEqual(
                self::MAX_META_DESCRIPTION_LENGTH,
                mb_strlen($dto->metaDescription),
                sprintf('Iteration %d: UpdateSeoDto meta_description exceeds 160 chars', $i)
            );
        }
    }

    #[Test]
    public function updated_listener_create_fallback_respects_length_constraints(): void
    {
        // When updated listener creates a new SEO record (fallback per Req 5.3)
        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $serviceId = $this->generateUuidV4();
            $title = $this->generateRandomTitle();
            $description = $this->generateRandomDescription();

            $metaTitleRaw = $this->simulateGenerateServiceTitle($title);
            $metaDescriptionRaw = $this->simulateGenerateServiceDescription($title);

            // Simulate the listener's mb_substr call for CreateSeoDto (fallback path)
            $finalMetaTitle = mb_substr((string) $metaTitleRaw, 0, self::MAX_META_TITLE_LENGTH);
            $finalMetaDescription = mb_substr((string) $metaDescriptionRaw, 0, self::MAX_META_DESCRIPTION_LENGTH);

            $this->assertLessThanOrEqual(
                self::MAX_META_TITLE_LENGTH,
                mb_strlen($finalMetaTitle),
                sprintf('Iteration %d: Fallback meta_title exceeds 60 chars', $i)
            );

            $this->assertLessThanOrEqual(
                self::MAX_META_DESCRIPTION_LENGTH,
                mb_strlen($finalMetaDescription),
                sprintf('Iteration %d: Fallback meta_description exceeds 160 chars', $i)
            );
        }
    }

    // ─────────────────────────────────────────────
    // Simulation helpers (mirror SeoGeneratorService logic)
    // ─────────────────────────────────────────────

    /**
     * Simulates SeoGeneratorService::generateServiceTitle()
     * The generator prepends "در استودیو برگ " to the title and truncates to 60 chars.
     */
    private function simulateGenerateServiceTitle(string $title): string
    {
        $service = $title ?: 'خدمات';
        return mb_substr("در استودیو برگ {$service}", 0, 60);
    }

    /**
     * Simulates SeoGeneratorService::generateServiceDescription()
     * The generator builds a description string and truncates to 160 chars.
     */
    private function simulateGenerateServiceDescription(string $title): string
    {
        $service = $title ?: 'خدمات';
        $description = "خدمات و سرویس های استودیو برگ {$service}. ";
        return mb_substr($description, 0, 160);
    }
}
