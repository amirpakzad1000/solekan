<?php

declare(strict_types=1);

namespace Studiobarg\Team\Domain\Ports;

interface TeamSlugPortInterface
{
    /**
     * @param array<string, array<string, mixed>> $translations
     */
    public function syncCreated(string $teamMemberId, array $translations): void;

    /**
     * @param array<string, array<string, mixed>> $translations
     * @param array<string, array<string, mixed>> $oldTranslations
     */
    public function syncUpdated(string $teamMemberId, array $translations, array $oldTranslations): void;

    public function deactivate(string $teamMemberId): void;

    public function delete(string $teamMemberId): void;

    public function findTeamMemberIdBySlug(string $slug, string $locale): ?string;

    public function getActiveSlug(string $teamMemberId, string $locale): ?string;

    public function generateSlug(string $source, string $locale): string;
}
