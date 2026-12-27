<?php

declare(strict_types=1);

namespace Studiobarg\Form\Infrastructure\Adapters;

use Studiobarg\Form\Domain\Ports\FormCaptchaPortInterface;

/**
 * Default safe no-op CAPTCHA adapter when CAPTCHA verification is disabled or standalone.
 */
final class NullCaptchaAdapter implements FormCaptchaPortInterface
{
    public function verify(?string $token, ?string $ipAddress = null): bool
    {
        return ! (bool) config('form.captcha.enabled', false);
    }
}
