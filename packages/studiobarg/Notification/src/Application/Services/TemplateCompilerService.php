<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Services;

use Studiobarg\Notification\Domain\Services\TemplateCompilerInterface;

/**
 * TemplateCompilerService
 * 
 * Secure Application Service for compiling notification templates.
 * Enforces strict sanitization against:
 * 1. Server-Side Template Injection (SSTI) & Recursive Expansion.
 * 2. Stored Cross-Site Scripting (XSS).
 * 3. Dangerous control characters and malformed UTF-8 payloads.
 */
final class TemplateCompilerService implements TemplateCompilerInterface
{
    private const PLACEHOLDER_PATTERN = '/\{\{\s*([a-zA-Z0-9_.]+)\s*\}\}/';
    private const DANGEROUS_PROTOCOLS = ['javascript:', 'data:', 'vbscript:'];

    /**
     * Compiles mustache-style placeholders ({{key}} or {{nested.key}}) against a payload map.
     * Guaranteed single-pass non-recursive replacement to eliminate SSTI.
     *
     * @param string $template The template string with placeholders
     * @param array<string, mixed> $payload The key-value payload map
     * @param bool $escapeHtml Whether to encode HTML special characters for XSS prevention
     * @return string Compiled and sanitized output string
     */
    public function compile(string $template, array $payload, bool $escapeHtml = true): string
    {
        if ($template === '') {
            return '';
        }

        // Single-pass replacement ensures substituted values are NEVER re-parsed for placeholders
        return (string) preg_replace_callback(
            self::PLACEHOLDER_PATTERN,
            function (array $matches) use ($payload, $escapeHtml): string {
                $key = $matches[1];
                $resolvedValue = $this->resolveValue($key, $payload);

                if ($resolvedValue === null) {
                    // Check if key existed with null value vs missing key
                    if ($this->hasKey($key, $payload)) {
                        return '';
                    }
                    return $matches[0]; // Preserve unrecognized placeholders
                }

                return $this->sanitizeValue($resolvedValue, $escapeHtml);
            },
            $template
        );
    }

    /**
     * Resolves a key from the payload supporting both direct and nested dot notation (e.g., 'user.profile.name').
     */
    public function resolveValue(string $key, array $payload): mixed
    {
        if (array_key_exists($key, $payload)) {
            return $payload[$key];
        }

        if (!str_contains($key, '.')) {
            return null;
        }

        $current = $payload;
        foreach (explode('.', $key) as $segment) {
            if (is_array($current) && array_key_exists($segment, $current)) {
                $current = $current[$segment];
            } else {
                return null;
            }
        }

        return $current;
    }

    /**
     * Checks if a key exists in payload (direct or dot-notated).
     */
    public function hasKey(string $key, array $payload): bool
    {
        if (array_key_exists($key, $payload)) {
            return true;
        }

        if (!str_contains($key, '.')) {
            return false;
        }

        $current = $payload;
        foreach (explode('.', $key) as $segment) {
            if (is_array($current) && array_key_exists($segment, $current)) {
                $current = $current[$segment];
            } else {
                return false;
            }
        }

        return true;
    }

    /**
     * Strict sanitization of individual placeholder values:
     * - Strips null bytes and control chars.
     * - Neutralizes downstream template tags (e.g. {{ }}, {!! !!}, @directives).
     * - Encodes HTML special characters to prevent XSS.
     * - Defangs dangerous URI protocols.
     */
    public function sanitizeValue(mixed $value, bool $escapeHtml = true): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        if (!is_scalar($value)) {
            if ($value instanceof \Stringable) {
                $value = (string) $value;
            } elseif (is_array($value)) {
                return $this->sanitizeValue(json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), $escapeHtml);
            } else {
                return '';
            }
        }

        $string = (string) $value;

        // 1. Strip null bytes and control characters (except newline, carriage return, and tab)
        $string = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $string) ?? str_replace("\0", '', $string);

        // 2. Strict HTML entity encoding for bulletproof XSS prevention (without double-encoding existing entities)
        if ($escapeHtml) {
            $string = htmlspecialchars($string, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
        }

        // 3. Defang dangerous URI schemes if value begins with or contains a protocol
        foreach (self::DANGEROUS_PROTOCOLS as $protocol) {
            if (stripos(ltrim($string), $protocol) === 0) {
                $string = 'unsafe:' . substr(ltrim($string), strlen($protocol));
            }
        }

        // 4. Defang template injection tokens in values (prevent downstream Blade/Mustache evaluation)
        $string = str_replace(
            ['{{', '}}', '{!!', '!!}', '<%', '%>', '<?', '?>'],
            ['&#123;&#123;', '&#125;&#125;', '&#123;&#33;&#33;', '&#33;&#33;&#125;', '&lt;%', '%&gt;', '&lt;?', '?&gt;'],
            $string
        );

        // 5. Defang Blade compiler directives (e.g. @php, @include, @eval)
        $string = preg_replace('/@([a-zA-Z]+)/', '&#64;$1', $string) ?? $string;

        return $string;
    }

    /**
     * Sanitizes an entire array of payload parameters recursively.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function sanitizePayload(array $payload, bool $escapeHtml = true): array
    {
        $sanitized = [];
        foreach ($payload as $key => $value) {
            $cleanKey = preg_replace('/[^a-zA-Z0-9_.]/', '', (string) $key) ?? (string) $key;
            if (is_array($value)) {
                $sanitized[$cleanKey] = $this->sanitizePayload($value, $escapeHtml);
            } else {
                $sanitized[$cleanKey] = $this->sanitizeValue($value, $escapeHtml);
            }
        }

        return $sanitized;
    }

    /**
     * Helper to sanitize a standalone string (such as raw title or body).
     */
    public function sanitizeString(string $input, bool $escapeHtml = true): string
    {
        return $this->sanitizeValue($input, $escapeHtml);
    }
}
