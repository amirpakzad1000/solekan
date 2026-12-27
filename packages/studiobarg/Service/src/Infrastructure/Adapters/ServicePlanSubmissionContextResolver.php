<?php

declare(strict_types=1);

namespace Studiobarg\Service\Infrastructure\Adapters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Studiobarg\Form\Domain\Ports\FormSubmissionContextResolverInterface;
use Studiobarg\Service\Infrastructure\Models\ServicePlanModel;

/**
 * Service-owned public read adapter. Used on both GET (preview) and POST (save).
 */
final class ServicePlanSubmissionContextResolver implements FormSubmissionContextResolverInterface
{
    public function resolve(string $formSlug, string $locale, array $input): ?array
    {
        if ($formSlug !== 'contact-us' || ($input['type'] ?? null) !== 'service_plan') {
            return null;
        }

        $serviceId = $input['service_id'] ?? null;
        $planId = $input['plan_id'] ?? null;

        if (!is_string($serviceId) || !Str::isUuid($serviceId)
            || (!is_string($planId) && !is_int($planId))
            || !preg_match('/^[1-9][0-9]{0,18}$/D', (string) $planId)
            || filter_var($planId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            return null;
        }

        $localized = static fn ($query) => $query
            ->where('locale', $locale)
            ->whereNotNull('title')
            ->where('title', '<>', '');

        $plan = ServicePlanModel::query()
            ->whereKey((int) $planId)
            ->where('service_id', $serviceId)
            ->where('is_active', true)
            ->whereHas('translations', $localized)
            ->whereHas('service', static fn (Builder $query) => $query
                ->published()
                ->whereHas('translations', $localized)
                ->whereHas('slugs', static fn (Builder $slug) => $slug
                    ->where('locale', $locale)
                    ->where('status', 'active')))
            ->with(['translations' => $localized, 'service.translations' => $localized])
            ->first();

        $serviceTitle = trim((string) $plan?->service?->translations->first()?->title);
        $planTitle = trim((string) $plan?->translations->first()?->title);

        if (!$plan || $serviceTitle === '' || $planTitle === '') {
            return null;
        }

        return [
            'type' => 'service_plan',
            'fields' => [
                'service_id' => (string) $plan->service_id,
                'plan_id' => (string) $plan->getKey(),
            ],
            'summary' => [
                ($locale === 'fa' ? 'خدمت انتخاب‌شده' : 'Selected service') => $serviceTitle,
                ($locale === 'fa' ? 'پلن انتخاب‌شده' : 'Selected plan') => $planTitle,
            ],
        ];
    }
}
