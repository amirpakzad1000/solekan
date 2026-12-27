<?php

declare(strict_types=1);

namespace Studiobarg\Service\Presentation\Support;

/** Keep sparse form keys and recover only a complete submitted section list. */
final class ServiceSectionEditorState
{
    public static function complete(mixed $count, mixed $end, mixed $sections): bool
    {
        $size = filter_var($count, FILTER_VALIDATE_INT);
        if ($size === false || $size < 0 || !in_array($end, [1, '1'], true)) return false;
        $sections = $sections ?? [];
        if (!is_array($sections) || count($sections) !== $size) return false;
        foreach ($sections as $index => $section) {
            if (!(is_int($index) && $index >= 0 && $index <= 1000000000) || !is_array($section)) return false;
            foreach (['id', 'type', 'order', 'is_active', 'translations'] as $key) {
                if (!array_key_exists($key, $section)) return false;
            }
        }
        return true;
    }

    /** @return list<array{index:int,section:?object,input:?array,isNew:bool}> */
    public static function rows(iterable $persisted, ?array $submitted = null): array
    {
        $models = [];
        foreach ($persisted as $model) $models[(string) $model->id] = $model;
        $result = [];
        if ($submitted === null) {
            foreach ($models as $model) {
                $result[] = ['index' => count($result), 'section' => $model, 'input' => null, 'isNew' => false];
            }
            return $result;
        }
        foreach ($submitted as $index => $row) {
            $id = $row['id'] ?? null;
            $model = is_string($id) ? ($models[$id] ?? null) : null;
            $result[] = ['index' => $index, 'section' => $model, 'input' => $row, 'isNew' => $model === null];
        }
        return $result;
    }

    public static function text(mixed $value, string $fallback = ''): string
    {
        return is_scalar($value) ? (string) $value : $fallback;
    }

    public static function translation(array $row, string $locale): object
    {
        $translations = is_array($row['translations'] ?? null) ? $row['translations'] : [];
        $trans = $translations[$locale] ?? [];
        $trans = is_array($trans) ? $trans : [];
        $result = [];
        foreach (['title', 'subtitle', 'description', 'button_text', 'button_link'] as $field) {
            $result[$field] = self::text($trans[$field] ?? null);
        }
        return (object) $result;
    }

    /** Coerce invalid submitted shapes to renderable form controls, not arbitrary objects. */
    public static function settings(mixed $value): array
    {
        if (!is_array($value)) return [];
        $out = [];
        foreach (['text_layout', 'feature_layout', 'portfolio_limit', 'related_services_limit', 'related_articles_limit'] as $key) {
            if (isset($value[$key]) && is_scalar($value[$key])) $out[$key] = $value[$key];
        }
        foreach (['team_member_ids', 'related_service_ids'] as $key) {
            if (is_array($value[$key] ?? null)) $out[$key] = array_values(array_filter($value[$key], 'is_string'));
        }
        $fields = [
            'features' => ['title', 'step_title', 'description'],
            'faqs' => ['q', 'a', 'question', 'answer'],
            'statistics' => ['value', 'label', 'description'],
            'testimonials' => ['name', 'position', 'quote'],
        ];
        foreach ($fields as $type => $localizedFields) {
            if (!is_array($value[$type] ?? null)) continue;
            $out[$type] = [];
            foreach ($value[$type] as $index => $item) {
                if (!is_int($index) || $index < 0 || !is_array($item)) continue;
                $clean = [];
                foreach (array_merge($localizedFields, ['image', 'image_id', 'source', 'rating', 'source_url', 'is_approved']) as $field) {
                    if (isset($item[$field]) && is_scalar($item[$field])) $clean[$field] = $item[$field];
                }
                foreach (['fa', 'en'] as $locale) {
                    if (!is_array($item[$locale] ?? null)) continue;
                    foreach ($localizedFields as $field) {
                        if (isset($item[$locale][$field]) && is_scalar($item[$locale][$field])) $clean[$locale][$field] = $item[$locale][$field];
                    }
                }
                $out[$type][$index] = $clean;
            }
        }
        return $out;
    }

}
