<?php

declare(strict_types=1);

namespace Studiobarg\Form\Presentation\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Studiobarg\Form\Application\Commands\SubmitFormCommand;
use Studiobarg\Form\Application\Handlers\GetFormBySlugHandler;
use Studiobarg\Form\Application\Handlers\SubmitFormHandler;
use Studiobarg\Form\Application\Queries\GetFormBySlugQuery;
use Studiobarg\Form\Domain\Exceptions\FormNotFoundException;
use Studiobarg\Form\Domain\Exceptions\FormValidationException;
use Studiobarg\Form\Domain\Exceptions\RateLimitExceededException;
use Studiobarg\Form\Domain\Exceptions\SpamDetectedException;
use Studiobarg\Form\Domain\Ports\FormSubmitterResolverInterface;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentFormSubmission;

/**
 * Front Form Controller
 *
 * Strictly delegates to standalone Application Handlers (zero Common coupling).
 */
class FormController extends Controller
{
    public function __construct(
        private readonly GetFormBySlugHandler $getFormBySlugHandler,
        private readonly SubmitFormHandler $submitFormHandler,
        private readonly FormSubmitterResolverInterface $submitterResolver,
    ) {
    }

    /**
     * Display the form.
     * Route is {locale}/forms/{slug}.
     */
    public function show(string $locale, string $slug): View
    {
        app()->setLocale($locale ?: config('form.base_locale', config('app.locale', 'en')));
        $currentLocale = app()->getLocale();

        /** @var EloquentForm|null $form */
        $form = $this->getFormBySlugHandler->handle(new GetFormBySlugQuery($slug, $currentLocale));

        if (! $form) {
            abort(404);
        }

        $canonicalUrl = route('forms.show', ['locale' => $currentLocale, 'slug' => $form->slug]);

        return view('form::front.show', compact('form', 'canonicalUrl'));
    }

    /**
     * Handle form submission via SubmitFormHandler.
     * Route is {locale}/forms/{slug} (or legacy /forms/{slug}).
     */
    public function submit(Request $request, string $locale, ?string $slug = null): RedirectResponse
    {
        // Support legacy /forms/{slug} route where first route parameter is $slug.
        if ($slug === null) {
            $slug = $locale;
            $locale = app()->getLocale() ?: (string) config('form.base_locale', config('app.locale', 'en'));
        }

        app()->setLocale($locale ?: config('form.base_locale', config('app.locale', 'en')));
        $currentLocale = app()->getLocale() ?: config('form.base_locale', config('app.locale', 'en'));

        try {
            $captchaField = (string) config('form.captcha.field', 'cf-turnstile-response');
            $captchaToken = $request->input($captchaField);

            $command = new SubmitFormCommand(
                slug: $slug,
                data: $request->input(),
                files: $request->allFiles(),
                ipAddress: $request->ip(),
                userAgent: $request->userAgent(),
                userId: $this->submitterResolver->resolveId(),
                locale: $currentLocale,
                captchaToken: is_string($captchaToken) ? $captchaToken : null,
            );

            /** @var EloquentFormSubmission $submission */
            $submission = $this->submitFormHandler->handle($command);

            $form = $submission->form;
            $settings = $form?->getSettingsForLocale($currentLocale) ?? [];
            $successMessage = $settings['success_message'] ?? config('form.default_settings.success_message');

            $redirectUrl = $settings['redirect_after_submit'] ?? config('form.default_settings.redirect_after_submit');
            if (is_string($redirectUrl) && $this->isSafeRedirectUrl($redirectUrl, $request)) {
                return redirect($redirectUrl)->with('success', $successMessage);
            }

            return back()->with('success', $successMessage);
        } catch (FormNotFoundException) {
            return back()->withErrors(['form' => __('form::form.form_not_found')]);
        } catch (RateLimitExceededException $e) {
            return back()->withErrors([
                'rate_limit' => __('form::form.rate_limit_exceeded', ['seconds' => $e->availableInSeconds]),
            ]);
        } catch (SpamDetectedException) {
            return back()->withErrors([
                'spam' => __('form::form.spam_detected'),
            ]);
        } catch (FormValidationException $e) {
            $form = $this->getFormBySlugHandler->handle(new GetFormBySlugQuery($slug, $currentLocale));
            $safeNames = $form?->activeFields->reject(fn ($field) => in_array($field->type, ['password', 'file', 'image'], true))->pluck('name')->all() ?? [];

            return back()->withErrors($e->errors)->withInput($request->only($safeNames));
        } catch (\Throwable $e) {
            Log::error('Form submission unexpected error', [
                'exception_type' => $e::class,
                'slug' => $slug,
            ]);

            return back()->withErrors(['form' => __('form::form.submission_failed')]);
        }
    }

    /**
     * Prevent open-redirect attacks via configured redirect_after_submit targets.
     */
    private function isSafeRedirectUrl(string $url, Request $request): bool
    {
        $trimmed = trim($url);
        if ($trimmed === '' || preg_match('/[\x00-\x20\x7F]/', $trimmed) || str_contains($trimmed, '\\')) {
            return false;
        }

        // Allow safe relative paths (/contact-thanks), reject protocol-relative (//evil.com)
        if (str_starts_with($trimmed, '/') && ! str_starts_with($trimmed, '//')) {
            return true;
        }

        $parsed = parse_url($trimmed);
        if (! is_array($parsed) || empty($parsed['host']) || isset($parsed['user']) || isset($parsed['pass'])) {
            return false;
        }

        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        $allowedHosts = array_filter([
            strtolower((string) $request->getHost()),
            strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST)),
        ]);

        return in_array(strtolower((string) $parsed['host']), $allowedHosts, true);
    }
}
