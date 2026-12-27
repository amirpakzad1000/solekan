<?php

declare(strict_types=1);

namespace Studiobarg\Team\Domain\ValueObjects;

final readonly class SocialLinks
{
    public const ALLOWED_KEYS = ['linkedin', 'github', 'twitter', 'instagram', 'website'];

    /** @var array<string, string> */
    public array $links;

    /**
     * @param array<string, mixed> $links
     */
    public function __construct(array $links = [])
    {
        $sanitized = [];
        foreach (self::ALLOWED_KEYS as $key) {
            $raw = $links[$key] ?? null;
            if (! is_string($raw)) {
                continue;
            }

            $url = trim($raw);
            if ($url === '') {
                continue;
            }

            $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
            if (! in_array($scheme, ['http', 'https'], true)) {
                continue;
            }

            $sanitized[$key] = $url;
        }

        $this->links = $sanitized;
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return $this->links;
    }
}
