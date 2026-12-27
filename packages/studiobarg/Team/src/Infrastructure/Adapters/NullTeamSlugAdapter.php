<?php

declare(strict_types=1);

namespace Studiobarg\Team\Infrastructure\Adapters;

use Illuminate\Support\Str;
use Studiobarg\Team\Domain\Ports\TeamSlugPortInterface;
use Studiobarg\Team\Infrastructure\Models\TeamMemberModel;

final class NullTeamSlugAdapter implements TeamSlugPortInterface
{
    public function syncCreated(string $teamMemberId, array $translations): void
    {
        // Standalone fallback derives deterministic slugs directly from translations.
    }

    public function syncUpdated(string $teamMemberId, array $translations, array $oldTranslations): void
    {
        // Standalone fallback derives deterministic slugs directly from translations.
    }

    public function deactivate(string $teamMemberId): void
    {
        // No external slug table in standalone mode.
    }

    public function delete(string $teamMemberId): void
    {
        // No external slug table in standalone mode.
    }

    public function findTeamMemberIdBySlug(string $slug, string $locale): ?string
    {
        $normalized = trim($slug);
        if ($normalized === '') {
            return null;
        }

        if (TeamMemberModel::query()->where('id', $normalized)->exists()) {
            return $normalized;
        }

        $members = TeamMemberModel::query()
            ->with('translations')
            ->select('id')
            ->lazyById(100);

        foreach ($members as $member) {
            $trans = $member->translations->firstWhere('locale', $locale)
                ?? $member->translations->first();
            if ($trans === null) {
                continue;
            }

            if ($this->generateSlug((string) $trans->name, $locale) === $normalized) {
                return (string) $member->id;
            }
        }

        return null;
    }

    public function getActiveSlug(string $teamMemberId, string $locale): ?string
    {
        $member = TeamMemberModel::query()
            ->with('translations')
            ->find($teamMemberId);

        if ($member === null) {
            return null;
        }

        $trans = $member->translations->firstWhere('locale', $locale)
            ?? $member->translations->first();

        if ($trans === null || trim((string) $trans->name) === '') {
            return (string) $member->id;
        }

        return $this->generateSlug((string) $trans->name, $locale);
    }

    public function generateSlug(string $source, string $locale): string
    {
        $trimmed = trim($source);
        if ($trimmed === '') {
            return '';
        }

        $ascii = Str::slug($trimmed);
        if ($ascii !== '') {
            return $ascii;
        }

        $unicode = preg_replace('/[^\p{L}\p{N}]+/u', '-', mb_strtolower($trimmed, 'UTF-8'));

        return trim((string) $unicode, '-');
    }
}
