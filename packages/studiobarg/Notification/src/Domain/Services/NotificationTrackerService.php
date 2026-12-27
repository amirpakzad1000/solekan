<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\Services;

use InvalidArgumentException;

/**
 * Rewrites notification bodies so that opens and clicks resolve back to a
 * per-message tracking code:
 *  - email HTML gets an invisible 1x1 pixel (open) + tracked links (click)
 *  - SMS/plaintext gets tracked links only
 */
final class NotificationTrackerService
{
    private const OPEN_PIXEL_HTML = '<img src="%s" width="1" height="1" alt="" border="0" '
        . 'style="display:block;width:1px;height:1px;border:0;opacity:0" />';

    private const ANCHOR_HREF_PATTERN = '~<a\b[^>]*?href\s*=\s*(["\'])([^"\'<>]*)\1~i';

    private const BARE_URL_PATTERN = '~https?://[^\s<>"\']+~i';

    private const HTML_TAG_PATTERN = '~<[a-z!/][^>]*>~i';

    private const ABSOLUTE_HTTP_PATTERN = '~^https?://~i';

    private const DECODED_TARGET_PATTERN = '~^https?://[^\s<>"\']+$~i';

    private const TRACKING_CODE_PATTERN = '~^([a-f0-9]{8,64}|[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12})$~i';

    private const TRAILING_PUNCTUATION = ".,;:!?)]}";

    private readonly string $baseUrl;

    private readonly int $codeLength;

    public function __construct(
        string $baseUrl,
        private readonly string $linkPath = '/t',
        private readonly string $pixelPath = '/p',
        int $codeLength = 32,
    ) {
        if ($codeLength < 8 || $codeLength > 64) {
            throw new InvalidArgumentException('Tracking code length must be between 8 and 64 characters.');
        }

        $baseUrl = rtrim(trim($baseUrl), '/');

        if (! preg_match(self::ABSOLUTE_HTTP_PATTERN, $baseUrl)) {
            throw new InvalidArgumentException("Tracking base URL must be an absolute http(s) URL: {$baseUrl}");
        }

        $this->baseUrl = $baseUrl;
        $this->codeLength = $codeLength;
    }

    /**
     * Opaque, unguessable identifier embedded in every tracking link of one message.
     */
    public function generateTrackingCode(): string
    {
        $bytes = intdiv($this->codeLength + 1, 2);

        return substr(bin2hex(random_bytes($bytes)), 0, $this->codeLength);
    }

    public function openPixelUrl(string $trackingCode): string
    {
        return $this->baseUrl . $this->pixelPath . '/' . $this->assertCode($trackingCode) . '.gif';
    }

    public function clickUrl(string $trackingCode, string $targetUrl): string
    {
        return $this->baseUrl . $this->linkPath . '/' . $this->assertCode($trackingCode)
            . '?url=' . self::encodeTargetUrl($targetUrl);
    }

    /**
     * Standalone pixel markup for transports that escape the notification body
     * (see NotificationMail): the pixel must be appended outside the escaped text.
     */
    public function openPixelHtml(string $trackingCode): string
    {
        return sprintf(
            self::OPEN_PIXEL_HTML,
            $this->escapeAttribute($this->openPixelUrl($trackingCode))
        );
    }

    /**
     * Appends the tracking pixel, before </body> when the HTML exposes one.
     */
    public function injectOpenPixel(string $htmlBody, string $trackingCode): string
    {
        if (trim($htmlBody) === '') {
            return $htmlBody;
        }

        $pixelUrl = $this->openPixelUrl($trackingCode);

        if (str_contains($htmlBody, $pixelUrl)) {
            return $htmlBody;
        }

        $pixel = $this->openPixelHtml($trackingCode);

        $withPixel = preg_replace('~</body\b[^>]*>~i', $pixel . '$0', $htmlBody, 1, $replaced);

        if (is_string($withPixel) && $replaced === 1) {
            return $withPixel;
        }

        return $htmlBody . $pixel;
    }

    /**
     * Replaces trackable URLs with tracking links.
     *
     * HTML bodies only rewrite `href` attributes: URL-looking link labels are
     * reader-facing text and must not become opaque tracking URLs. Scheme-less
     * mentions (example.com) are left untouched rather than guessed at.
     */
    public function injectClickLinks(string $textOrHtmlBody, string $trackingCode): string
    {
        if (trim($textOrHtmlBody) === '' || preg_match(self::BARE_URL_PATTERN, $textOrHtmlBody) !== 1) {
            return $textOrHtmlBody;
        }

        $isHtml = preg_match(self::HTML_TAG_PATTERN, $textOrHtmlBody) === 1;

        return $isHtml
            ? $this->rewriteAnchorHrefs($textOrHtmlBody, $trackingCode)
            : $this->rewritePlainUrls($textOrHtmlBody, $trackingCode);
    }

    private function rewriteAnchorHrefs(string $html, string $trackingCode): string
    {
        $rewritten = preg_replace_callback(
            self::ANCHOR_HREF_PATTERN,
            function (array $matches) use ($trackingCode): string {
                $quote = $matches[1];

                if (! $this->isTrackableUrl($matches[2])) {
                    return $matches[0];
                }

                $tracked = $this->escapeAttribute($this->clickUrl($trackingCode, $matches[2]));

                return preg_replace(
                    '~href\s*=\s*(["\'])[^"\'<>]*\1~i',
                    'href=' . $quote . $tracked . $quote,
                    $matches[0],
                    1
                ) ?? $matches[0];
            },
            $html
        );

        return is_string($rewritten) ? $rewritten : $html;
    }

    private function rewritePlainUrls(string $text, string $trackingCode): string
    {
        $rewritten = preg_replace_callback(
            self::BARE_URL_PATTERN,
            function (array $matches) use ($trackingCode): string {
                $url = $matches[0];
                $suffix = '';

                // "See https://x.com." should not fold the sentence period into the link.
                while ($url !== '' && str_contains(self::TRAILING_PUNCTUATION, substr($url, -1))) {
                    $suffix = substr($url, -1) . $suffix;
                    $url = substr($url, 0, -1);
                }

                if (! $this->isTrackableUrl($url)) {
                    return $matches[0];
                }

                return $this->clickUrl($trackingCode, $url) . $suffix;
            },
            $text
        );

        return is_string($rewritten) ? $rewritten : $text;
    }

    /**
     * Rejects mailto/tel/fragment/relative/other-scheme targets and links that
     * already point at this tracker, so a retry never double-wraps a URL.
     */
    private function isTrackableUrl(string $url): bool
    {
        $url = trim($url);

        if ($url === '' || str_starts_with($url, $this->baseUrl . $this->linkPath . '/')) {
            return false;
        }

        return preg_match(self::ABSOLUTE_HTTP_PATTERN, $url) === 1
            && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    private function escapeAttribute(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * base64url keeps SMS bodies short and avoids & / = escaping in the query.
     */
    public static function encodeTargetUrl(string $url): string
    {
        return rtrim(strtr(base64_encode($url), '+/', '-_'), '=');
    }

    /**
     * @return string|null the absolute http(s) target, or null when the payload is
     *                      malformed or points at a non-web scheme (anti open-redirect)
     */
    public static function decodeTargetUrl(string $encoded): ?string
    {
        $decoded = base64_decode(strtr(trim($encoded), '-_', '+/'), true);

        if (! is_string($decoded) || ! preg_match(self::DECODED_TARGET_PATTERN, $decoded)) {
            return null;
        }

        if (filter_var($decoded, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        return $decoded;
    }

    private function assertCode(string $trackingCode): string
    {
        $code = trim($trackingCode);

        if (! preg_match(self::TRACKING_CODE_PATTERN, $code)) {
            throw new InvalidArgumentException('Invalid tracking code.');
        }

        return $code;
    }
}
