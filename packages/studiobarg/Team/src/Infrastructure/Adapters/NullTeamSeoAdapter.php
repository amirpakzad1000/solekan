<?php

declare(strict_types=1);

namespace Studiobarg\Team\Infrastructure\Adapters;

use Studiobarg\Team\Application\DTO\TeamMemberDTO;
use Studiobarg\Team\Application\DTO\TeamSeoHeadDTO;
use Studiobarg\Team\Domain\Ports\TeamSeoPortInterface;

final class NullTeamSeoAdapter implements TeamSeoPortInterface
{
    private const JSON_FLAGS = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    public function buildArchiveMeta(string $locale, string $canonicalUrl, array $hreflangUrls = []): TeamSeoHeadDTO
    {
        $siteName = $this->siteName($locale);
        $title = __('team::team.archive.meta_title', [], $locale) . ' | ' . $siteName;
        $description = (string) __('team::team.archive.meta_description', [], $locale);

        $jsonLd = [
            '@context'    => 'https://schema.org',
            '@type'       => 'CollectionPage',
            'name'        => $title,
            'description' => $description,
            'url'         => $canonicalUrl,
            'inLanguage'  => $locale,
        ];

        return new TeamSeoHeadDTO(
            title: $title,
            description: $description,
            canonicalUrl: $canonicalUrl,
            hreflangAlternates: $hreflangUrls,
            jsonLd: $jsonLd,
            html: $this->renderHtml($title, $description, $canonicalUrl, $hreflangUrls, $jsonLd),
        );
    }

    public function buildMemberMeta(TeamMemberDTO $member, string $locale, string $canonicalUrl, array $hreflangUrls = []): TeamSeoHeadDTO
    {
        $siteName = $this->siteName($locale);
        $title = trim($member->name . ($member->position !== '' ? ' - ' . $member->position : '')) . ' | ' . $siteName;
        $rawDesc = $member->shortBio ?: strip_tags((string) ($member->biography ?? ''));
        $description = mb_substr(trim((string) preg_replace('/\s+/u', ' ', $rawDesc)), 0, 160);
        if ($description === '') {
            $description = trim($member->name . ' - ' . $member->position);
        }

        $imageUrl = $member->portraitImageUrl === ''
            ? null
            : (str_starts_with($member->portraitImageUrl, 'http')
                ? $member->portraitImageUrl
                : url('/' . ltrim($member->portraitImageUrl, '/')));

        $jsonLd = [
            '@context'   => 'https://schema.org',
            '@type'      => 'Person',
            'name'       => $member->name,
            'jobTitle'   => $member->position,
            'description' => $description,
            'url'        => $canonicalUrl,
            'worksFor'   => [
                '@type' => 'Organization',
                'name'  => $siteName,
            ],
        ];

        if ($imageUrl !== null) {
            $jsonLd['image'] = $imageUrl;
        }

        if ($member->email) {
            $jsonLd['email'] = 'mailto:' . $member->email;
        }
        if ($member->phone) {
            $jsonLd['telephone'] = $member->phone;
        }
        if ($member->socialLinks !== []) {
            $jsonLd['sameAs'] = array_values($member->socialLinks);
        }
        if ($member->skills !== []) {
            $jsonLd['knowsAbout'] = array_map(
                static fn ($skill): string => $skill->title,
                $member->skills
            );
        }

        return new TeamSeoHeadDTO(
            title: $title,
            description: $description,
            canonicalUrl: $canonicalUrl,
            hreflangAlternates: $hreflangUrls,
            jsonLd: $jsonLd,
            html: $this->renderHtml($title, $description, $canonicalUrl, $hreflangUrls, $jsonLd, $imageUrl, 'profile'),
        );
    }

    public function syncMemberSeo(string $teamMemberId, array $translations, bool $isActive): void
    {
        // Standalone fallback does not persist to external seo_meta table.
    }

    public function deleteMemberSeo(string $teamMemberId): void
    {
        // Standalone fallback does not persist to external seo_meta table.
    }

    public function renderJsonLdScript(array $jsonLd): string
    {
        $encoded = json_encode($jsonLd, self::JSON_FLAGS);
        if (! is_string($encoded) || $encoded === '') {
            return '';
        }

        return '<script type="application/ld+json">' . $encoded . '</script>';
    }

    /**
     * @param array<string, string> $hreflangUrls
     * @param array<string, mixed> $jsonLd
     */
    private function renderHtml(
        string $title,
        string $description,
        string $canonicalUrl,
        array $hreflangUrls,
        array $jsonLd,
        ?string $ogImage = null,
        string $ogType = 'website',
    ): string {
        $e = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $lines = [
            '<title>' . $e($title) . '</title>',
            '<meta name="description" content="' . $e($description) . '">',
            '<link rel="canonical" href="' . $e($canonicalUrl) . '">',
            '<meta property="og:type" content="' . $e($ogType) . '">',
            '<meta property="og:title" content="' . $e($title) . '">',
            '<meta property="og:description" content="' . $e($description) . '">',
            '<meta property="og:url" content="' . $e($canonicalUrl) . '">',
        ];

        if ($ogImage !== null && $ogImage !== '') {
            $lines[] = '<meta property="og:image" content="' . $e($ogImage) . '">';
        }

        foreach ($hreflangUrls as $lang => $href) {
            $lines[] = '<link rel="alternate" hreflang="' . $e((string) $lang) . '" href="' . $e($href) . '">';
        }

        $script = $this->renderJsonLdScript($jsonLd);
        if ($script !== '') {
            $lines[] = $script;
        }

        return implode("\n", $lines);
    }

    private function siteName(string $locale): string
    {
        if (function_exists('setting')) {
            $val = setting('site_name');
            if (is_string($val) && trim($val) !== '') {
                return trim($val);
            }
        }

        return (string) config("team.site_name.{$locale}", config('app.name', 'Laravel'));
    }
}
