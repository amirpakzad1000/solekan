<?php

declare(strict_types=1);

namespace Studiobarg\Form\Infrastructure\Adapters;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Studiobarg\Form\Domain\Ports\FormCaptchaPortInterface;

/**
 * HTTP-based CAPTCHA adapter (Turnstile / reCAPTCHA) when captcha.enabled = true.
 */
final class HttpCaptchaAdapter implements FormCaptchaPortInterface
{
    public function verify(?string $token, ?string $ipAddress = null): bool
    {
        if (! (bool) config('form.captcha.enabled', false)) {
            return true;
        }

        if (! is_string($token) || trim($token) === '') {
            return false;
        }

        $secret = (string) config('form.captcha.secret', '');
        $verifyUrl = (string) config('form.captcha.verify_url', '');

        if ($secret === '' || $verifyUrl === '') {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout(5)
                ->post($verifyUrl, array_filter([
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => $ipAddress,
                ]));

            return $response->successful() && (bool) $response->json('success', false);
        } catch (\Throwable $e) {
            Log::warning('Form CAPTCHA verification failed.', ['type' => $e::class]);

            return false;
        }
    }
}
