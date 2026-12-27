<?php

declare(strict_types=1);

namespace Studiobarg\Form\Application\Handlers;

use InvalidArgumentException;
use Studiobarg\Form\Application\Commands\SubmitFormCommand;
use Studiobarg\Form\Application\Services\FormPayloadValidator;
use Studiobarg\Form\Application\Services\FormSubmissionRateLimiter;
use Studiobarg\Form\Domain\Events\FormSubmitted;
use Studiobarg\Form\Domain\Exceptions\FormNotFoundException;
use Studiobarg\Form\Domain\Exceptions\FormValidationException;
use Studiobarg\Form\Domain\Exceptions\SpamDetectedException;
use Studiobarg\Form\Domain\Ports\FormCaptchaPortInterface;
use Studiobarg\Form\Domain\Ports\FormEventPublisherInterface;
use Studiobarg\Form\Domain\Ports\FormNotificationPortInterface;
use Studiobarg\Form\Domain\Ports\FormSubmissionContextResolverInterface;
use Studiobarg\Form\Domain\Repositories\FormCacheRepositoryInterface;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentFormSubmission;

/**
 * Command Handler for SubmitFormCommand.
 *
 * Enforces synchronous security guards (Honeypot, CAPTCHA, Rate Limiting) BEFORE any file I/O or DB query,
 * validates against dynamic form fields, strips unknown keys, stores files securely,
 * persists the submission, publishes FormSubmitted, and dispatches notifications via port.
 */
class SubmitFormHandler
{
    public function __construct(
        private readonly FormCacheRepositoryInterface $cacheRepository,
        private readonly FormSubmissionRateLimiter $rateLimiter,
        private readonly FormPayloadValidator $payloadValidator,
        private readonly ?FormEventPublisherInterface $eventPublisher = null,
        private readonly ?FormCaptchaPortInterface $captcha = null,
        private readonly ?FormNotificationPortInterface $notificationPort = null,
        private readonly ?FormSubmissionContextResolverInterface $contextResolver = null,
    ) {
    }

    public function handle(object $command): EloquentFormSubmission
    {
        if (! $command instanceof SubmitFormCommand) {
            throw new InvalidArgumentException('Expected instance of ' . SubmitFormCommand::class);
        }

        // 1. Retrieve the Form via cached repository
        $form = $this->cacheRepository->getBySlug($command->slug, $command->locale);
        if ($form === null) {
            throw new FormNotFoundException("Form with slug '{$command->slug}' was not found or is inactive.");
        }

        // 2. Synchronous Honeypot Check (Prior to file processing or DB)
        $honeypotEnabled = (bool) config('form.honeypot.enabled', config('form.spam_protection.enabled', true));
        $honeypotField = (string) config('form.honeypot.field', config('form.spam_protection.honeypot_field', 'website_url'));
        if ($honeypotEnabled && $honeypotField !== '' && ! empty($command->data[$honeypotField])) {
            throw new SpamDetectedException('Spam submission detected via honeypot.');
        }

        // 3. Synchronous Rate Limiting Check (Prior to file processing or DB)
        $clientIp = $command->ipAddress ?? '127.0.0.1';
        $this->rateLimiter->check($clientIp, (string) $form->id);
        $this->rateLimiter->hit($clientIp, (string) $form->id);

        // 4. Optional CAPTCHA Verification Check
        if ((bool) config('form.captcha.enabled', false)) {
            $captchaField = (string) config('form.captcha.field', 'cf-turnstile-response');
            $token = $command->captchaToken ?? (isset($command->data[$captchaField]) && is_string($command->data[$captchaField]) ? $command->data[$captchaField] : null);
            if ($this->captcha === null || ! $this->captcha->verify($token, $clientIp)) {
                throw new SpamDetectedException('CAPTCHA verification failed.');
            }
        }

        // A host-selected context is optional. Re-resolve its IDs after the anti-spam guards
        // and before file uploads, never trust submitted titles/amounts.
        $contextField = FormSubmissionContextResolverInterface::FIELD;
        $context = null;
        if (array_key_exists($contextField, $command->data)) {
            $input = $command->data[$contextField];
            if (is_array($input) && $this->contextResolver !== null) {
                $context = $this->contextResolver->resolve(
                    $command->slug,
                    $command->locale ?: app()->getLocale(),
                    $input
                );
            }
            if ($context === null) {
                throw new FormValidationException([
                    $contextField => [__('form::form.selection_unavailable')],
                ]);
            }
        }

        // 5. Dynamic Payload Validation, Unknown Key Stripping, XSS Sanitization & Secure File Uploads
        $processedData = $this->payloadValidator->validateAndProcess(
            $form,
            $command->data,
            $command->files,
            $command->locale
        );

        // Reserved field is owned only by the trusted context resolver, not the dynamic payload.
        unset($processedData[$contextField]);
        if ($context !== null) {
            $processedData[$contextField] = $context;
        }

        // 6. Database Persistence
        try {
            $submission = EloquentFormSubmission::create([
                'form_id' => $form->id,
                'user_id' => $command->userId,
                'data' => $processedData,
                'ip_address' => $clientIp,
                'user_agent' => $command->userAgent,
                'locale' => $command->locale ?: (function_exists('app') ? app()->getLocale() : 'fa'),
            ]);
        } catch (\Throwable $e) {
            $this->payloadValidator->discardUploads($form, $processedData, $command->files);
            throw $e;
        }
        $submission->setRelation('form', $form);

        // 8. Publish Domain Event (for cache/listeners/outbox)
        $event = new FormSubmitted((string) $submission->id, (string) $form->id);
        try {
            if ($this->eventPublisher !== null) {
                $this->eventPublisher->publish($event);
            } else {
                event($event);
            }
        } catch (\Throwable $e) {
            // A saved lead is still a success if an optional integration is offline.
            logger()->warning('Form submission event publishing failed.', ['submission_id' => $submission->id, 'type' => $e::class]);
        }

        // 9. Coordinate Admin & Auto-Reply Notifications via Port (zero duplicates when Notification module active)
        try {
            $this->notificationPort?->notifyAdmin($form, $submission);
            $this->notificationPort?->sendAutoReply($form, $submission);
        } catch (\Throwable $e) {
            logger()->warning('Form submission notification failed.', ['submission_id' => $submission->id, 'type' => $e::class]);
        }

        return $submission;
    }
}
