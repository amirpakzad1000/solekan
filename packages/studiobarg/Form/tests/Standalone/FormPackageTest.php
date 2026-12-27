<?php

declare(strict_types=1);

namespace Studiobarg\Form\Tests\Standalone;

use App\Models\User;
use Composer\InstalledVersions;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Studiobarg\Form\Application\Commands\SubmitFormCommand;
use Studiobarg\Form\Application\Handlers\SubmitFormHandler;
use Studiobarg\Form\Domain\Exceptions\SpamDetectedException;
use Studiobarg\Form\Domain\Exceptions\RateLimitExceededException;
use Studiobarg\Form\Domain\Exceptions\FormValidationException;
use Studiobarg\Form\Domain\Ports\FormNotificationPortInterface;
use Studiobarg\Form\Domain\Ports\FormSubmissionContextResolverInterface;
use Studiobarg\Form\Domain\Repositories\FormCacheRepositoryInterface;
use Studiobarg\Form\Infrastructure\Adapters\LaravelMailFormNotificationAdapter;
use Studiobarg\Form\Infrastructure\Mail\StandaloneFormSubmissionMail;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentFormSubmission;
use Studiobarg\Form\Providers\FormServiceProvider;

final class FormPackageTest extends TestCase
{
    private bool $routes = false;

    public function createApplication(): Application
    {
        $app = require getcwd() . '/bootstrap/app.php';
        $this->traitsUsedByTest = array_flip(class_uses_recursive(static::class));
        $app->afterBootstrapping(LoadConfiguration::class, function (Application $app): void {
            $config = $app['config'];
            $config->set('database.default', 'sqlite');
            $config->set('database.connections.sqlite.database', ':memory:');
            $config->set('cache.default', 'file');
            $config->set('cache.stores.file.path', storage_path('framework/cache/form-fixture-' . uniqid()));
            $config->set('session.driver', 'array');
            $config->set('app.locale', 'en');
            $config->set('app.fallback_locale', 'en');
            $config->set('form.base_locale', 'en');
            $config->set('form.locales', ['en', 'de']);
            $config->set('form.admin_routes_enabled', $this->routes);
            $config->set('form.public_routes_enabled', $this->routes);
            $config->set('form.legacy_routes_enabled', $this->routes);
            $config->set('form.admin_prefix', 'manage/forms');
        });
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    private function migrate(): void
    {
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        Cache::flush();
    }

    private function makeForm(string $slug = 'contact-us', array $settings = []): EloquentForm
    {
        return EloquentForm::create(['name' => 'Contact', 'slug' => $slug, 'settings' => $settings, 'is_active' => true]);
    }

    private function field(EloquentForm $form, string $name, string $type = 'text', array $extra = [])
    {
        return $form->fields()->create(array_replace([
            'name' => $name, 'type' => $type, 'label' => ucfirst($name),
            'is_active' => true, 'is_required' => true, 'order' => 1,
        ], $extra));
    }

    public function test_install_is_independent_and_cache_is_locale_independent(): void
    {
        $installed = array_values(array_filter(InstalledVersions::getInstalledPackages(), static fn ($p) => str_starts_with($p, 'studiobarg/')));
        self::assertSame(['studiobarg/form'], $installed);
        self::assertCount(1, $this->app->getProviders(FormServiceProvider::class));
        self::assertFalse(Route::has('forms.submit'));
        self::assertFalse(Route::has('admin.forms.index'));
        self::assertInstanceOf(LaravelMailFormNotificationAdapter::class, app(FormNotificationPortInterface::class));
        $this->migrate();
        $form = $this->makeForm();
        $field = $this->field($form, 'message');
        $form->translations()->create(['locale' => 'de', 'name' => 'Kontakt']);
        $translation = $field->translations()->create(['locale' => 'de', 'label' => 'Nachricht']);

        DB::enableQueryLog();
        DB::flushQueryLog();
        $repo = app(FormCacheRepositoryInterface::class);
        $loaded = $repo->getBySlug('contact-us', 'en');
        self::assertSame('Contact', $loaded->getNameForLocale('en'));
        self::assertSame('Kontakt', $loaded->getNameForLocale('de'));
        self::assertSame('Nachricht', $loaded->activeFields->first()->getLabelForLocale('de'));
        self::assertCount(4, DB::getQueryLog());
        self::assertSame('Kontakt', $repo->getBySlug('contact-us', 'de')->getNameForLocale('de'));
        self::assertCount(4, DB::getQueryLog());
        $this->app->forgetScopedInstances();
        $repo = app(FormCacheRepositoryInterface::class);
        self::assertNotNull($repo->getBySlug('contact-us', 'de'));
        self::assertCount(4, DB::getQueryLog());

        $translation->update(['label' => 'Neue Nachricht']);
        self::assertSame('Neue Nachricht', $repo->getBySlug('contact-us', 'de')->activeFields->first()->getLabelForLocale('de'));
        $field->update(['is_active' => false]);
        self::assertCount(0, $repo->getBySlug('contact-us')->activeFields);
        $form->update(['slug' => 'new-contact']);
        self::assertNull($repo->getBySlug('contact-us'));
        self::assertNotNull($repo->getBySlug('new_contact'));
        $form->update(['is_active' => false]);
        self::assertNull($repo->getBySlug('new_contact'));
        DB::disableQueryLog();
    }

    public function test_cache_disabled_and_rollback_do_not_publish_uncommitted_form_structure(): void
    {
        $this->migrate();
        $form = $this->makeForm();
        $this->field($form, 'message');
        $repo = app(FormCacheRepositoryInterface::class);
        self::assertSame('Contact', $repo->getBySlug($form->slug)->name);
        DB::beginTransaction();
        $form->update(['name' => 'Uncommitted']);
        self::assertSame('Uncommitted', $repo->getBySlug($form->slug)->name);
        DB::rollBack();
        self::assertSame('Contact', $repo->getBySlug($form->slug)->name);
        config(['form.cache.enabled' => false]);
        DB::enableQueryLog();
        DB::flushQueryLog();
        self::assertSame('Contact', $repo->getBySlug($form->slug)->name);
        self::assertCount(4, DB::getQueryLog());
        self::assertSame('Contact', $repo->getBySlug($form->slug)->name);
        self::assertCount(8, DB::getQueryLog());
        DB::disableQueryLog();
    }

    public function test_public_form_renders_submits_and_keeps_context_untrusted(): void
    {
        $this->routes = true;
        $this->refreshApplication();
        $this->migrate();
        Mail::fake();
        config(['form.notifications.admin_email' => 'admin@example.test', 'form.rate_limits.submit.max_attempts' => 20]);

        $form = $this->makeForm(settings: ['send_notification' => true, 'redirect_after_submit' => '/thanks']);
        $form->translations()->create(['locale' => 'de', 'name' => 'Kontakt']);
        $this->field($form, 'email', 'email');
        $this->field($form, 'choice', 'select', ['options' => ['a' => 'A', 'b' => 'B']]);
        try {
            app(SubmitFormHandler::class)->handle(new SubmitFormCommand(
                $form->slug, ['email' => 'test@example.test', 'choice' => 'a', '_submission_context' => ['id' => 'valid']], ipAddress: '10.99.0.1', locale: 'de'
            ));
            self::fail('Context was trusted without a host resolver.');
        } catch (FormValidationException $e) {
            self::assertArrayHasKey('_submission_context', $e->errors);
        }

        $this->app->bind(FormSubmissionContextResolverInterface::class, fn () => new class implements FormSubmissionContextResolverInterface {
            public function resolve(string $formSlug, string $locale, array $input): ?array
            {
                return ($input['id'] ?? null) === 'valid' ? [
                    'type' => 'service', 'fields' => ['id' => 'valid'], 'summary' => ['Service' => 'Verified'],
                ] : null;
            }
        });

        $this->get(route('forms.show', ['locale' => 'de', 'slug' => $form->slug]))
            ->assertOk()->assertSee('Kontakt')->assertSee('vendor/form/js/dynamic-form.js')->assertSee('name="email"', false);
        $this->get('/forms/contact-us')->assertRedirect(route('forms.show', ['locale' => 'de', 'slug' => $form->slug]));
        $this->get('/xx/forms/contact-us')->assertNotFound();
        $this->get(route('forms.show', ['locale' => 'de', 'slug' => $form->slug]) . '?email[]=invalid')->assertOk();
        $url = route('forms.submit', ['locale' => 'de', 'slug' => $form->slug]);
        $this->from($url)->post($url, ['email' => 'test@example.test', 'choice' => 'wrong'])->assertSessionHasErrors('choice');
        $this->from($url)->post($url, ['email' => 'test@example.test', 'choice' => 'a', 'website_url' => 'spam'])->assertSessionHasErrors('spam');
        $this->from($url)->post($url, ['email' => 'test@example.test', 'choice' => 'a', '_submission_context' => ['price' => '0']])->assertSessionHasErrors('_submission_context');
        self::assertSame(0, EloquentFormSubmission::count());


        $this->post($url, ['email' => 'test@example.test', 'choice' => 'a', 'unknown' => 'ignore', '_submission_context' => ['id' => 'valid', 'price' => '0']])
            ->assertRedirect('/thanks')->assertSessionHas('success');
        $submission = EloquentFormSubmission::firstOrFail();
        self::assertSame('de', $submission->locale);
        self::assertSame('a', $submission->data['choice']);
        self::assertArrayNotHasKey('unknown', $submission->data);
        self::assertSame(['Service' => 'Verified'], $submission->data['_submission_context']['summary']);
        Mail::assertSent(StandaloneFormSubmissionMail::class, 1);
    }

    public function test_native_gate_and_admin_crud_field_ownership_and_submissions(): void
    {
        $this->routes = true;
        $this->refreshApplication();
        $this->migrate();
        Gate::define('manage forms', fn (User $user) => $user->email === 'manager@example.test');
        $this->getJson(route('admin.forms.index'))->assertUnauthorized();
        $regular = User::factory()->create();
        $this->actingAs($regular)->get(route('admin.forms.index'))->assertForbidden();
        $manager = User::factory()->create(['email' => 'manager@example.test']);
        $this->actingAs($manager)->get(route('admin.forms.index'))->assertOk();
        $this->get(route('admin.forms.create'))->assertOk();
        $this->post(route('admin.forms.store'), ['name' => 'My Form', 'slug' => 'my-form', 'is_active' => 1])->assertRedirect();
        $form = EloquentForm::where('slug', 'my-form')->firstOrFail();
        $this->get(route('admin.forms.edit', $form))->assertOk()->assertSee('id="addFieldForm"', false);
        $result = $this->postJson(route('admin.forms.fields.store', $form), [
            'field_name' => 'choice', 'field_type' => 'select', 'field_label' => 'Choose', 'field_options' => '{"a":"A","b":"B"}',
        ])->assertCreated();
        $field = $form->fields()->firstOrFail();
        self::assertSame(['a' => 'A', 'b' => 'B'], $field->options);
        self::assertSame((string) $field->id, $result->json('data.id'));
        $this->postJson(route('admin.forms.fields.store', $form), ['field_name' => '_submission_context', 'field_type' => 'text', 'field_label' => 'Reserved'])->assertUnprocessable();
        $other = $this->makeForm('other-form');
        $this->deleteJson(route('admin.forms.fields.destroy', [$other, $field]))->assertNotFound();
        $this->putJson(route('admin.forms.fields.update', [$form, $field]), ['name' => 'choice', 'type' => 'select', 'label' => 'New', 'options' => '{"c":"C"}'])->assertOk();
        self::assertSame(['c' => 'C'], $field->fresh()->options);

        $submission = $form->submissions()->create(['data' => ['choice' => 'c'], 'locale' => 'en']);
        $this->get(route('admin.forms.show', $form))->assertOk();
        $this->get(route('admin.forms.submissions', $form))->assertOk();
        $this->get(route('admin.forms.submissions.show', [$other, $submission]))->assertNotFound();
        $this->get(route('admin.forms.submissions.show', [$form, $submission]))->assertOk();
        self::assertTrue($submission->fresh()->is_read);
        $this->delete(route('admin.forms.destroy', $form))->assertRedirect(route('admin.forms.index'));
        self::assertNull(EloquentForm::find($form->id));
    }

    public function test_excluded_upload_is_not_stored_and_translated_submission_labels_are_eager_loaded(): void
    {
        $this->migrate();
        Storage::fake('local');
        config(['form.notifications.enabled' => false]);
        $form = $this->makeForm();
        for ($i = 1; $i <= 4; $i++) {
            $field = $this->field($form, 'message' . $i);
            $field->translations()->create(['locale' => 'de', 'label' => 'Nachricht ' . $i]);
        }
        $this->field($form, 'attachment', 'file', ['validation' => json_encode(['exclude']), 'is_required' => false]);

        $submission = app(SubmitFormHandler::class)->handle(new SubmitFormCommand(
            $form->slug,
            ['message1' => 'One', 'message2' => 'Two', 'message3' => 'Three', 'message4' => 'Four'],
            ['attachment' => UploadedFile::fake()->create('file.pdf', 5, 'application/pdf')],
            '10.0.0.1',
            locale: 'de'
        ));
        self::assertNull($submission->data['attachment'] ?? null);
        self::assertSame([], Storage::disk('local')->allFiles());

        $fresh = $submission->fresh();
        DB::enableQueryLog();
        DB::flushQueryLog();
        $formatted = $fresh->getFormattedData();
        self::assertSame('One', $formatted['Nachricht 1']);
        self::assertSame('Four', $formatted['Nachricht 4']);
        self::assertCount(3, DB::getQueryLog());
        DB::disableQueryLog();
    }

    public function test_captcha_uploads_and_invalid_attempt_limits_fail_closed(): void
    {
        $this->migrate();
        Storage::fake('local');
        Mail::fake();
        config(['form.notifications.enabled' => false, 'form.captcha.enabled' => true, 'form.captcha.driver' => 'null']);
        $form = $this->makeForm();
        $this->field($form, 'picture', 'image');
        try {
            app(SubmitFormHandler::class)->handle(new SubmitFormCommand($form->slug, [], ['picture' => UploadedFile::fake()->image('photo.png')], '10.0.0.1'));
            self::fail('CAPTCHA bypassed.');
        } catch (SpamDetectedException) {
            self::assertSame([], Storage::disk('local')->allFiles());
        }
        config(['form.captcha.enabled' => false, 'form.rate_limits.submit.max_attempts' => 2]);
        $handler = app(SubmitFormHandler::class);
        for ($i = 0; $i < 2; $i++) {
            try {
                $handler->handle(new SubmitFormCommand($form->slug, [], ['picture' => UploadedFile::fake()->create('file.pdf', 5, 'application/pdf')], '10.0.0.2'));
                self::fail('Non-image file accepted.');
            } catch (FormValidationException) {
                self::assertSame([], Storage::disk('local')->allFiles());
            }
        }
        try {
            $handler->handle(new SubmitFormCommand($form->slug, [], ['picture' => UploadedFile::fake()->image('photo.png')], '10.0.0.2'));
            self::fail('Invalid attempts did not count toward limit.');
        } catch (RateLimitExceededException) {
            self::assertSame(0, EloquentFormSubmission::count());
        }
        $submission = $handler->handle(new SubmitFormCommand($form->slug, [], ['picture' => UploadedFile::fake()->image('photo.png')], '10.0.0.3'));
        $path = $submission->data['picture'];
        Storage::disk('local')->assertExists($path);
        self::assertNotSame('photo.png', basename($path));
        Mail::assertNothingSent();
    }
}
