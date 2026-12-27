<?php

declare(strict_types=1);

namespace Studiobarg\Service\Presentation\Services;

use Studiobarg\Service\Infrastructure\Models\ServiceModel;

/**
 * Builds hybrid content blocks by interleaving dynamic service sections
 * with static partials (CTA, portfolio, testimonials, video).
 *
 * Adheres to SRP: separates block-building logic from the controller.
 * Adheres to OCP: add new partials by editing the $partialSlots config array
 * without modifying the core algorithm.
 */
final class HybridBlockBuilder
{
    /**
     * Partials to insert after each section index (0-based).
     * Key = section index after which the partial appears.
     * Value = view path for the partial.
     *
     * To add a new partial, simply append to this array.
     */
    private array $partialSlots = [
        0 => 'service::frontend.partials.call-to-action',
        1 => 'service::frontend.partials.portfolio',
        2 => 'service::frontend.partials.testimonials',
    ];

    /**
     * Partial appended at the end when minimum section count is met.
     */
    private string $closingPartial = 'service::frontend.partials.video-section';

    private int $closingPartialMinSections = 3;

    /**
     * Build hybrid blocks array from a service's sections.
     *
     * @return array<int, array{type: string, data?: mixed, view?: string}>
     */
    public function build(ServiceModel $service): array
    {
        $sections = $service->sections;

        if ($sections === null || $sections->isEmpty()) {
            return [];
        }

        $blocks = [];
        $sectionIndex = 0;

        foreach ($sections as $section) {
            // Add the dynamic content section
            $blocks[] = [
                'type' => 'section',
                'data' => $section,
            ];

            // Insert a static partial after this section (if configured)
            if (isset($this->partialSlots[$sectionIndex])) {
                $blocks[] = [
                    'type' => 'partials',
                    'view' => $this->partialSlots[$sectionIndex],
                    'data' => ['service' => $service],
                ];
            }

            $sectionIndex++;
        }

        // Append closing partial when enough sections exist
        if ($sections->count() >= $this->closingPartialMinSections) {
            $blocks[] = [
                'type' => 'partials',
                'view' => $this->closingPartial,
                'data' => ['service' => $service],
            ];
        }

        return $blocks;
    }
}
