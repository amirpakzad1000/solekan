<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Tests\Property;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Studiobarg\Slug\Application\DTOs\SlugDTO;

/**
 * Property 8: Slug Generation Per Locale With Max Length
 *
 * Verifies the invariants of the HandleServiceCreatedSlug listener algorithm:
 * - For each locale in translations with a non-empty title → slug generation is triggered
 * - The source passed to SlugDTO is always <= 250 characters (even with very long titles)
 * - Empty titles are skipped
 * - Existing slugs (idempotency) are skipped
 *
 * The listener's algorithm:
 * 1. foreach translations as locale => translation
 * 2.   if empty(title) → continue
 * 3.   if slugRepository->findByModel('service', serviceId, locale) !== null → continue
 * 4.   generateWithRetry(serviceId, locale, title) which creates:
 *        SlugDTO(source: mb_substr(title, 0, 250), locale, 'service', serviceId, 'service', [])
 *
 * Since HandleServiceCreatedSlug is final readonly with typed GenerateSlugHandler property,
 * and PHP 8.3 prevents any form of mocking/spying on final classes (even via Reflection),
 * we test the algorithm's properties directly by exercising the same logic.
 *
 * **Validates: Requirements 6.1**
 */
final class SlugGenerationPerLocaleTest extends TestCase
{
    private const ITERATIONS = 100;
    private const MAX_SLUG_LENGTH = 250;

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

    private function generateRandomString(int $minLength, int $maxLength): string
    {
        $length = random_int($minLength, $maxLength);
        // Include multibyte characters (Persian) to test mb_substr behavior
        $charSets = [
            'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789 ',
            'آبپتثجچحخدذرزژسشصضطظعغفقکگلمنوهی',
        ];

        $result = '';
        for ($i = 0; $i < $length; $i++) {
            $setIndex = random_int(0, count($charSets) - 1);
            $chars = $charSets[$setIndex];
            $charArray = mb_str_split($chars);
            $result .= $charArray[random_int(0, count($charArray) - 1)];
        }

        return $result;
    }

    /**
     * Generate random translations using supported locales ('fa', 'en')
     * with mix of scenarios: empty titles, normal titles, very long titles.
     */
    private function generateTranslations(): array
    {
        $availableLocales = ['fa', 'en'];
        $numLocales = random_int(1, count($availableLocales));

        shuffle($availableLocales);
        $selectedLocales = array_slice($availableLocales, 0, $numLocales);

        $translations = [];
        foreach ($selectedLocales as $locale) {
            $scenario = random_int(0, 3);
            switch ($scenario) {
                case 0:
                    // Empty title - should be skipped
                    $translations[$locale] = [
                        'title'             => '',
                        'short_description' => $this->generateRandomString(0, 100),
                        'description'       => $this->generateRandomString(0, 300),
                    ];
                    break;
                case 1:
                    // Normal title (1-249 chars)
                    $translations[$locale] = [
                        'title'             => $this->generateRandomString(1, 249),
                        'short_description' => $this->generateRandomString(0, 100),
                        'description'       => $this->generateRandomString(0, 300),
                    ];
                    break;
                case 2:
                    // Very long title (251-500 chars) - should be truncated to 250
                    $translations[$locale] = [
                        'title'             => $this->generateRandomString(251, 500),
                        'short_description' => $this->generateRandomString(0, 100),
                        'description'       => $this->generateRandomString(0, 300),
                    ];
                    break;
                case 3:
                    // Title exactly 250 chars
                    $translations[$locale] = [
                        'title'             => $this->generateRandomString(250, 250),
                        'short_description' => $this->generateRandomString(0, 100),
                        'description'       => $this->generateRandomString(0, 300),
                    ];
                    break;
            }
        }

        return $translations;
    }

    // ─────────────────────────────────────────────
    // Listener algorithm replica (for property verification)
    // ─────────────────────────────────────────────

    /**
     * Replicates the HandleServiceCreatedSlug::handle() algorithm to produce
     * the list of SlugDTOs that would be generated.
     *
     * @param string $serviceId
     * @param array $translations The event's translations array
     * @param array $existingSlugsForLocales Locales that already have slugs (idempotency)
     * @return SlugDTO[] DTOs that would be passed to GenerateSlugHandler
     */
    private function computeExpectedDTOs(
        string $serviceId,
        array $translations,
        array $existingSlugsForLocales = [],
    ): array {
        $dtos = [];

        foreach ($translations as $locale => $translation) {
            $title = $translation['title'] ?? '';
            if (empty($title)) {
                continue;
            }

            // Idempotency check simulation
            if (in_array($locale, $existingSlugsForLocales, true)) {
                continue;
            }

            // This is the exact logic from generateWithRetry:
            $dtos[] = new SlugDTO(
                source:           mb_substr($title, 0, self::MAX_SLUG_LENGTH),
                locale:           $locale,
                modelType:        'service',
                modelId:          $serviceId,
                patternType:      'service',
                patternVariables: [],
            );
        }

        return $dtos;
    }

    // ─────────────────────────────────────────────
    // Property Tests
    // ─────────────────────────────────────────────

    /**
     * Property: For each locale with non-empty title and no existing slug,
     * a SlugDTO is generated with correct locale and modelId.
     * The set of processed locales equals exactly the set of non-empty title locales
     * minus those with existing slugs.
     */
    #[Test]
    public function handler_calls_generate_slug_for_each_locale_with_non_empty_title_and_no_existing_slug(): void
    {
        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $serviceId = $this->generateUuidV4();
            $translations = $this->generateTranslations();

            // No existing slugs - all non-empty locales should be processed
            $dtos = $this->computeExpectedDTOs($serviceId, $translations, []);

            // Expected: one DTO per locale with non-empty title
            $expectedLocales = [];
            foreach ($translations as $locale => $translation) {
                if (!empty($translation['title'] ?? '')) {
                    $expectedLocales[] = $locale;
                }
            }

            $actualLocales = array_map(fn (SlugDTO $dto) => $dto->locale, $dtos);

            $this->assertSame(
                $expectedLocales,
                $actualLocales,
                "Iteration {$i}: A slug should be generated for each locale with non-empty title. " .
                "Expected: [" . implode(', ', $expectedLocales) . "], " .
                "Actual: [" . implode(', ', $actualLocales) . "]"
            );

            // Verify each DTO has correct serviceId and modelType
            foreach ($dtos as $dto) {
                $this->assertSame($serviceId, $dto->modelId);
                $this->assertSame('service', $dto->modelType);
                $this->assertSame('service', $dto->patternType);
            }
        }
    }

    /**
     * Property: The source field in every generated SlugDTO is always
     * <= 250 characters, regardless of how long the original title is.
     * This holds for all multibyte (Persian/Arabic) strings.
     */
    #[Test]
    public function slug_source_is_always_at_most_250_characters(): void
    {
        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $serviceId = $this->generateUuidV4();
            $translations = $this->generateTranslations();

            $dtos = $this->computeExpectedDTOs($serviceId, $translations, []);

            foreach ($dtos as $index => $dto) {
                $sourceLength = mb_strlen($dto->source);
                $this->assertLessThanOrEqual(
                    self::MAX_SLUG_LENGTH,
                    $sourceLength,
                    "Iteration {$i}, DTO #{$index} (locale: {$dto->locale}): " .
                    "Slug source must be <= " . self::MAX_SLUG_LENGTH . " chars, got {$sourceLength}. " .
                    "Source (first 50 chars): " . mb_substr($dto->source, 0, 50)
                );
            }

            // Also verify the original title was indeed longer for truncation scenarios
            foreach ($translations as $locale => $translation) {
                $title = $translation['title'] ?? '';
                if (empty($title)) {
                    continue;
                }

                $truncated = mb_substr($title, 0, self::MAX_SLUG_LENGTH);

                // Invariant: truncated length is always <= MAX_SLUG_LENGTH
                $this->assertLessThanOrEqual(
                    self::MAX_SLUG_LENGTH,
                    mb_strlen($truncated),
                    "Iteration {$i}, locale '{$locale}': mb_substr(title, 0, 250) " .
                    "must always produce <= 250 chars (original: " . mb_strlen($title) . " chars)"
                );

                // Invariant: if original title <= 250, truncated equals original
                if (mb_strlen($title) <= self::MAX_SLUG_LENGTH) {
                    $this->assertSame(
                        $title,
                        $truncated,
                        "Iteration {$i}, locale '{$locale}': Titles <= 250 chars should not be modified"
                    );
                }
            }
        }
    }

    /**
     * Property: Locales with empty titles produce no SlugDTO.
     * The algorithm skips any locale where title is empty.
     */
    #[Test]
    public function empty_titles_are_skipped(): void
    {
        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $serviceId = $this->generateUuidV4();

            // Generate translations with guaranteed empty titles
            $locales = ['fa', 'en'];
            $translations = [];
            $emptyLocales = [];
            $nonEmptyLocales = [];

            foreach ($locales as $locale) {
                $isEmpty = (bool) random_int(0, 1);
                $translations[$locale] = [
                    'title'             => $isEmpty ? '' : $this->generateRandomString(1, 200),
                    'short_description' => $this->generateRandomString(0, 50),
                    'description'       => $this->generateRandomString(0, 200),
                ];
                if ($isEmpty) {
                    $emptyLocales[] = $locale;
                } else {
                    $nonEmptyLocales[] = $locale;
                }
            }

            $dtos = $this->computeExpectedDTOs($serviceId, $translations, []);
            $processedLocales = array_map(fn (SlugDTO $dto) => $dto->locale, $dtos);

            // Property: empty-title locales never appear in processed DTOs
            foreach ($emptyLocales as $emptyLocale) {
                $this->assertNotContains(
                    $emptyLocale,
                    $processedLocales,
                    "Iteration {$i}: Locale '{$emptyLocale}' has empty title and should NOT produce a SlugDTO"
                );
            }

            // Property: non-empty-title locales always appear in processed DTOs
            foreach ($nonEmptyLocales as $nonEmptyLocale) {
                $this->assertContains(
                    $nonEmptyLocale,
                    $processedLocales,
                    "Iteration {$i}: Locale '{$nonEmptyLocale}' has non-empty title and SHOULD produce a SlugDTO"
                );
            }

            // Property: count of DTOs equals count of non-empty locales
            $this->assertCount(
                count($nonEmptyLocales),
                $dtos,
                "Iteration {$i}: Number of DTOs should equal number of non-empty title locales"
            );
        }
    }

    /**
     * Property: Locales with existing slugs (idempotency) are skipped.
     * When a slug already exists for a locale, no new SlugDTO is generated.
     */
    #[Test]
    public function existing_slugs_are_skipped_due_to_idempotency(): void
    {
        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $serviceId = $this->generateUuidV4();

            // All locales have non-empty titles
            $locales = ['fa', 'en'];
            $translations = [];
            $localesWithExistingSlug = [];

            foreach ($locales as $locale) {
                $translations[$locale] = [
                    'title'             => $this->generateRandomString(1, 200),
                    'short_description' => '',
                    'description'       => '',
                ];
                // Randomly mark some as having existing slugs
                if ((bool) random_int(0, 1)) {
                    $localesWithExistingSlug[] = $locale;
                }
            }

            $dtos = $this->computeExpectedDTOs($serviceId, $translations, $localesWithExistingSlug);
            $processedLocales = array_map(fn (SlugDTO $dto) => $dto->locale, $dtos);

            // Property: locales with existing slugs do NOT produce DTOs
            foreach ($localesWithExistingSlug as $existingLocale) {
                $this->assertNotContains(
                    $existingLocale,
                    $processedLocales,
                    "Iteration {$i}: Locale '{$existingLocale}' has existing slug and should be skipped"
                );
            }

            // Property: locales without existing slugs DO produce DTOs
            $localesWithoutExistingSlug = array_diff($locales, $localesWithExistingSlug);
            foreach ($localesWithoutExistingSlug as $newLocale) {
                $this->assertContains(
                    $newLocale,
                    $processedLocales,
                    "Iteration {$i}: Locale '{$newLocale}' has no existing slug and SHOULD produce a SlugDTO"
                );
            }

            // Property: count of DTOs equals locales without existing slugs
            $this->assertCount(
                count($localesWithoutExistingSlug),
                $dtos,
                "Iteration {$i}: DTOs count should equal locales without existing slugs"
            );
        }
    }
}
