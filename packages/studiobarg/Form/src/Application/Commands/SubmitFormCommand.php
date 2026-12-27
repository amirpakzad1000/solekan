<?php

declare(strict_types=1);

namespace Studiobarg\Form\Application\Commands;

/**
 * Command representing a form submission request.
 */
final class SubmitFormCommand
{
    /**
     * @param string $slug The target form slug
     * @param array $data Input scalar or array fields from request
     * @param array $files Uploaded file instances from request
     * @param string|null $ipAddress Client IP address
     * @param string|null $userAgent Client User-Agent
     * @param string|null $userId Authenticated user ID (if any)
     * @param string|null $locale Current request locale
     * @param string|null $captchaToken Optional CAPTCHA token
     */
    public function __construct(
        public readonly string $slug,
        public readonly array $data,
        public readonly array $files = [],
        public readonly ?string $ipAddress = null,
        public readonly ?string $userAgent = null,
        public readonly ?string $userId = null,
        public readonly ?string $locale = null,
        public readonly ?string $captchaToken = null,
    ) {
    }
}
