<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Tests\Standalone;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Mail;
use Studiobarg\Form\Application\Commands\SubmitFormCommand;
use Studiobarg\Form\Application\Handlers\SubmitFormHandler;
use Studiobarg\Form\Domain\Ports\FormNotificationPortInterface;
use Studiobarg\Form\Infrastructure\Adapters\NotificationModuleFormAdapter;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;
use Studiobarg\Notification\Infrastructure\Mail\FormSubmissionMail;

final class FormCompatibilityTest extends TestCase
{
    public function createApplication(): Application
    {
        $app = require getcwd() . '/bootstrap/app.php';
        $this->traitsUsedByTest = array_flip(class_uses_recursive(static::class));
        $app->afterBootstrapping(LoadConfiguration::class, function (Application $app): void {
            $config = $app['config'];
            $config->set('database.default', 'sqlite');
            $config->set('database.connections.sqlite.database', ':memory:');
            $config->set('cache.default', 'array');
            $config->set('queue.default', 'sync');
            $config->set('form.base_locale', 'en');
            $config->set('form.locales', ['en', 'de']);
            $config->set('form.notifications.enabled', true);
            $config->set('form.notifications.admin_email', 'admin@example.test');
        });
        $app->make(Kernel::class)->bootstrap();
        return $app;
    }

    public function test_form_adapter_queues_one_admin_mail_and_honors_form_locale_settings(): void
    {
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        Mail::fake();
        self::assertInstanceOf(NotificationModuleFormAdapter::class, app(FormNotificationPortInterface::class));
        $form = EloquentForm::create(['name' => 'Contact', 'slug' => 'contact', 'is_active' => true, 'settings' => ['send_notification' => true]]);
        $form->fields()->create(['name' => 'message', 'label' => 'Message', 'type' => 'text', 'is_active' => true, 'is_required' => true, 'order' => 1]);
        $form->translations()->create(['locale' => 'de', 'name' => 'Kontakt', 'settings' => ['send_notification' => false]]);

        $handler = app(SubmitFormHandler::class);
        $handler->handle(new SubmitFormCommand('contact', ['message' => 'Hello'], ipAddress: '10.0.0.1', locale: 'en'));
        Mail::assertQueued(FormSubmissionMail::class, 1);
        $handler->handle(new SubmitFormCommand('contact', ['message' => 'Hallo'], ipAddress: '10.0.0.2', locale: 'de'));
        Mail::assertQueued(FormSubmissionMail::class, 1);
        config(['form.notifications.enabled' => false]);
        $handler->handle(new SubmitFormCommand('contact', ['message' => 'Hello again'], ipAddress: '10.0.0.3', locale: 'en'));
        Mail::assertQueued(FormSubmissionMail::class, 1);
    }
}
