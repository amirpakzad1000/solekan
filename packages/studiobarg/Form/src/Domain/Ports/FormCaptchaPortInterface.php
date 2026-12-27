<?php

declare(strict_types=1);

namespace Studiobarg\Form\Domain\Ports;

/**
 * Port for optional CAPTCHA / anti-bot challenge verification on form submissions.
 */
interface FormCaptchaPortInterface
{
    public function verify(?string $token, ?string $ipAddress = null): bool;
}
