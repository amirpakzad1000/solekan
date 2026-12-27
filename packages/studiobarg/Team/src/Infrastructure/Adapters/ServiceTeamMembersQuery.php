<?php

declare(strict_types=1);

namespace Studiobarg\Team\Infrastructure\Adapters;

use Illuminate\Support\Facades\Route;
use Studiobarg\Service\Application\Contracts\ServiceTeamMembersQueryInterface;
use Studiobarg\Team\Domain\Ports\TeamSlugPortInterface;
use Studiobarg\Team\Domain\Ports\TeamMediaPortInterface;
use Studiobarg\Team\Domain\ValueObjects\SocialLinks;
use Studiobarg\Team\Infrastructure\Models\TeamMemberModel;

final readonly class ServiceTeamMembersQuery implements ServiceTeamMembersQueryInterface
{
    public function __construct(
        private TeamSlugPortInterface $slugPort,
        private TeamMediaPortInterface $mediaPort,
    ) {}

    public function options(): array
    {
        return TeamMemberModel::query()->with('translations')->orderBy('sort_order')->orderBy('id')
            ->get()->mapWithKeys(static function (TeamMemberModel $member): array {
                $name = $member->translations->firstWhere('locale', 'fa')?->name
                    ?: $member->translations->firstWhere('locale', 'en')?->name
                    ?: (string) $member->id;
                if (!$member->is_active) $name .= ' (غیرفعال)';
                return [(string) $member->id => $name];
            })->all();
    }

    public function selected(array $ids, string $locale): array
    {
        if (!Route::has('team.show')) return [];
        $ids = array_values(array_unique(array_filter(array_slice($ids, 0, 8),
            static fn ($id) => is_string($id) && trim($id) !== '' && mb_strlen($id) <= 64)));
        if ($ids === []) return [];

        $translation = static fn ($query) => $query->where('locale', $locale)
            ->whereNotNull('name')->whereRaw("TRIM(name) <> ''");
        $members = TeamMemberModel::query()->active()->whereIn('id', $ids)
            ->whereHas('translations', $translation)
            ->with(['translations' => $translation, 'media'])->get()->keyBy('id');

        $cards = [];
        foreach ($ids as $id) {
            $member = $members->get($id);
            if (!$member) continue;
            $local = $member->translations->first();
            // The existing Team profile route also accepts the member ID. Confirm a slug leads
            // to this person, especially with standalone fallback / shared names.
            $slug = $this->slugPort->getActiveSlug($id, $locale);
            if (!$slug || $this->slugPort->findTeamMemberIdBySlug($slug, $locale) !== $id) $slug = $id;

            $media = $member->getFirstMedia('card_image') ?? $member->getFirstMedia('portrait_image');
            // Reuse Team's Media port only when a real image exists; its normal
            // placeholder must not imply a stock portrait is the selected person.
            $image = $media ? $this->mediaPort->resolveCardImageUrl($member) : null;

            $cards[] = [
                'id' => $id,
                'name' => (string) $local->name,
                'position' => (string) $local->position,
                'image' => $image,
                'url' => route('team.show', ['locale' => $locale, 'slug' => $slug]),
                'social_links' => (new SocialLinks(is_array($member->social_links) ? $member->social_links : []))->toArray(),
            ];
        }
        return $cards;
    }
}
