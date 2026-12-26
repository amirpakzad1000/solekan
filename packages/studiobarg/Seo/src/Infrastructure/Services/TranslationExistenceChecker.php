<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Services;

use Illuminate\Support\Facades\DB;
use Studiobarg\Seo\Domain\Contracts\TranslationExistenceCheckerInterface;
use Studiobarg\Seo\Domain\Ports\SeoableResolverInterface;
use Studiobarg\Seo\Infrastructure\Persistence\EloquentSeoMeta;

final class TranslationExistenceChecker implements TranslationExistenceCheckerInterface
{
    public function __construct(private readonly ?SeoableResolverInterface $entities = null) {}

    public function hasTranslation(string $entityId, string $entityType, string $locale): bool
    {
        return $this->getSlugForLocale($entityId, $entityType, $locale) !== null;
    }

    public function getSlugForLocale(string $entityId, string $entityType, string $locale): ?string
    {
        $context = $this->entities?->resolveContext($entityType)->value ?? strtolower($entityType);
        $source = config("seo.translation_sources.{$context}");
        if (is_array($source)) {
            if ($locale === config('seo.default_locale') && isset($source['base_table'])) {
                $table = $source['base_table'];
                if (DB::getSchemaBuilder()->hasColumn($table, 'slug')) {
                    $slug = DB::table($table)->where('id', $entityId)->value('slug');
                    if (is_string($slug) && $slug !== '') { return $slug; }
                }
            }
            if (DB::getSchemaBuilder()->hasColumn($source['table'], 'slug')) {
                $slug = DB::table($source['table'])->where($source['fk'], $entityId)->where('locale', $locale)->value('slug');
                if (is_string($slug) && $slug !== '') { return $slug; }
            }
        }
        $types = [$entityType];
        foreach ($this->entities?->registered() ?? [] as $alias => $definition) {
            if ($entityType === $alias || $entityType === ($definition['model'] ?? null)) {
                $types[] = $alias;
                if (isset($definition['model'])) { $types[] = $definition['model']; }
            }
        }
        if (!DB::getSchemaBuilder()->hasTable('seo_meta')) { return null; }
        $slug = EloquentSeoMeta::query()->whereIn('model_type', array_unique($types))
            ->where('model_id', $entityId)->where('locale', $locale)->where('is_active', true)->value('slug');
        return is_string($slug) && $slug !== '' ? $slug : null;
    }
}
