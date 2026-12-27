<?php

declare(strict_types=1);

namespace Studiobarg\Form\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Studiobarg\Form\Domain\Ports\FormCaptchaPortInterface;
use Studiobarg\Form\Domain\Ports\FormEventPublisherInterface;
use Studiobarg\Form\Domain\Ports\FormNotificationPortInterface;
use Studiobarg\Form\Domain\Ports\FormSubmitterResolverInterface;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentFormField;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentFormSubmission;
use Studiobarg\RolePermission\Infrastructure\Database\Seeders\RolePermissionTableSeeder;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\RoleModel;
use Studiobarg\User\Infrastructure\Persistence\Models\User;
use Tests\TestCase;

final class FormPackageSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionTableSeeder::class);
    }

    public function test_hexagonal_ports_are_bound(): void
    {
        $this->assertTrue(app()->bound(FormNotificationPortInterface::class));
        $this->assertTrue(app()->bound(FormCaptchaPortInterface::class));
        $this->assertTrue(app()->bound(FormEventPublisherInterface::class));
        $this->assertTrue(app()->bound(FormSubmitterResolverInterface::class));
    }

    public function test_admin_routes_fail_closed_for_unprivileged_users_and_allow_authorized_users(): void
    {
        $regularUser = User::factory()->create();
        $this->actingAs($regularUser, 'web')
            ->get(route('admin.forms.index'))
            ->assertStatus(403);

        $admin = User::factory()->create();
        $admin->assignRole(RoleModel::ROLE_SUPER_ADMIN);
        $admin->givePermissionTo('manage forms');

        $this->actingAs($admin, 'web')
            ->get(route('admin.forms.index'))
            ->assertOk();
    }

    public function test_prevents_idor_across_forms_for_fields_and_submissions(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(RoleModel::ROLE_SUPER_ADMIN);
        $admin->givePermissionTo('manage forms');

        $formA = EloquentForm::create(['name' => 'Form A', 'slug' => 'form-a', 'is_active' => true]);
        $formB = EloquentForm::create(['name' => 'Form B', 'slug' => 'form-b', 'is_active' => true]);

        $fieldB = EloquentFormField::create([
            'form_id' => $formB->id,
            'name' => 'email',
            'type' => 'email',
            'label' => 'Email',
            'is_required' => true,
            'order' => 1,
            'is_active' => true,
        ]);

        $submissionB = EloquentFormSubmission::create([
            'form_id' => $formB->id,
            'data' => ['email' => 'b@example.com'],
            'ip_address' => '127.0.0.1',
            'locale' => 'fa',
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('admin.forms.submissions.show', [$formA, $submissionB]))
            ->assertNotFound();

        $this->actingAs($admin, 'web')
            ->delete(route('admin.forms.fields.destroy', [$formA, $fieldB]))
            ->assertNotFound();
    }

    public function test_admin_submission_view_escapes_stored_xss_payloads(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(RoleModel::ROLE_SUPER_ADMIN);
        $admin->givePermissionTo('manage forms');

        $form = EloquentForm::create(['name' => '<script>alert("f")</script>Contact', 'slug' => 'xss-test', 'is_active' => true]);
        EloquentFormField::create([
            'form_id' => $form->id,
            'name' => 'note',
            'type' => 'text',
            'label' => '<img src=x onerror=alert(1)>Note',
            'is_required' => false,
            'order' => 1,
            'is_active' => true,
        ]);
        $submission = EloquentFormSubmission::create([
            'form_id' => $form->id,
            'data' => ['note' => '<script>alert("xss")</script>'],
            'ip_address' => '127.0.0.1',
            'locale' => 'fa',
        ]);

        $response = $this->actingAs($admin, 'web')
            ->get(route('admin.forms.submissions.show', [$form, $submission]));

        $response->assertOk();
        $response->assertDontSee('<script>alert("xss")</script>', false);
        $response->assertDontSee('<img src=x onerror=alert(1)>', false);
        $response->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);
    }

    public function test_public_submission_strips_unknown_keys_blocks_honeypot_and_avoids_duplicate_emails(): void
    {
        Mail::fake();
        config()->set('form.admin_email', 'admin@example.com');
        config()->set('form.default_settings.send_notification', true);

        $form = EloquentForm::create(['name' => 'Contact', 'slug' => 'public-contact', 'is_active' => true]);
        EloquentFormField::create([
            'form_id' => $form->id,
            'name' => 'subject',
            'type' => 'select',
            'label' => 'Subject',
            'options' => ['support' => 'Support', 'sales' => 'Sales'],
            'is_required' => true,
            'order' => 1,
            'is_active' => true,
        ]);

        // Honeypot hit should be rejected
        $this->post(route('forms.submit', ['locale' => 'fa', 'slug' => 'public-contact']), [
            'subject' => 'support',
            'website_url' => 'http://bot.spam',
        ])->assertSessionHasErrors('spam');

        $this->assertDatabaseCount('form_submissions', 0);

        // Valid submission with unknown key should strip unknown key & succeed
        $this->post(route('forms.submit', ['locale' => 'fa', 'slug' => 'public-contact']), [
            'subject' => 'support',
            'injected_key' => 'evil',
        ])->assertSessionHas('success');

        $submission = EloquentFormSubmission::firstOrFail();
        $this->assertSame(['subject' => 'support'], $submission->data);

        // Exactly 1 admin email (queued by Notification module), zero duplicates
        Mail::assertQueued(\Studiobarg\Notification\Infrastructure\Mail\FormSubmissionMail::class, 1);
        Mail::assertNothingSent();
    }
}
