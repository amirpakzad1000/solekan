<?php

declare(strict_types=1);

namespace Studiobarg\Service\Presentation\Support;

/** Build a read-only comparison from the same localized features shown by the plan cards. */
final class ServicePlanComparison
{
    /** @return list<object> */
    public static function visiblePlans(iterable $plans, string $locale): array
    {
        $visible = [];
        foreach ($plans as $plan) {
            $translation = $plan->translations->firstWhere('locale', $locale);
            if ($plan->is_active && self::text($translation?->title) !== '') $visible[] = $plan;
        }
        return $visible;
    }

    /** @return array{plans:list<array{id:string,service_id:string,title:string,button:string}>,rows:list<array{label:string,cells:array<string,list<string|null>>}>} */
    public static function build(iterable $plans, string $locale): array
    {
        $columns = [];
        $rows = [];
        $visiblePlans = self::visiblePlans($plans, $locale);
        $keysByLabel = [];
        foreach ($visiblePlans as $plan) {
            $features = $plan->translations->firstWhere('locale', $locale)->features ?? [];
            foreach (is_array($features) ? $features : [] as $feature) {
                $label = self::label($feature);
                $key = self::featureKey($feature);
                if ($label !== '' && $key !== null) $keysByLabel[$label][$key] = true;
            }
        }
        foreach ($visiblePlans as $plan) {
            $translation = $plan->translations->firstWhere('locale', $locale);
            $title = self::text($translation?->title);
            $id = (string) $plan->id;
            $columns[] = [
                'id' => $id,
                'service_id' => (string) $plan->service_id,
                'title' => $title,
                'button' => self::text($translation->button_text ?? null),
            ];

            $features = $translation->features ?? [];
            foreach (is_array($features) ? $features : [] as $feature) {
                $label = self::label($feature);
                if ($label === '') continue;

                $rawValue = is_array($feature) ? ($feature['value'] ?? null) : null;
                $value = self::text($rawValue);
                // null explicitly means the label is listed without a recorded value.
                // Missing cells mean no data; never infer that a service is excluded.
                $value = $value === '' ? null : $value;
                $explicitKey = self::featureKey($feature);
                $matchingKeys = $keysByLabel[$label] ?? [];
                // Legacy records join an explicit key only if the matching label is unambiguous.
                if ($explicitKey === null && count($matchingKeys) === 1) $explicitKey = array_key_first($matchingKeys);
                $key = $explicitKey === null ? 'label:' . $label : 'key:' . $explicitKey;
                if (!isset($rows[$key])) {
                    $rows[$key] = ['label' => $label, 'cells' => []];
                }
                $rows[$key]['cells'][$id] ??= [];
                if (!in_array($value, $rows[$key]['cells'][$id], true)) {
                    $rows[$key]['cells'][$id][] = $value;
                }
            }
        }

        return ['plans' => $columns, 'rows' => array_values($rows)];
    }

    private static function label(mixed $feature): string
    {
        if (!is_array($feature)) return self::text($feature);
        foreach (['title', 'name', 'key'] as $field) {
            $value = self::text($feature[$field] ?? null);
            if ($value !== '') return $value;
        }
        return '';
    }

    private static function featureKey(mixed $feature): ?string
    {
        $key = is_array($feature) ? ($feature['feature_key'] ?? null) : null;
        return is_string($key) && preg_match('/^[a-z][a-z0-9_-]{0,63}$/D', $key) === 1 ? $key : null;
    }

    private static function text(mixed $value): string
    {
        if (is_bool($value)) return $value ? '1' : '0';
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
