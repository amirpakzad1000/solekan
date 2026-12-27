<?php

declare(strict_types=1);

namespace Studiobarg\Form\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentFormSubmission;
use Studiobarg\RolePermission\Infrastructure\Database\Seeders\RolePermissionTableSeeder;
use Studiobarg\RolePermission\Infrastructure\Persistence\Models\RoleModel;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Tests\TestCase;

final class FormFieldManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionTableSeeder::class);
    }

    private function createAuthorizedAdmin(): UserModel
    {
        $admin = UserModel::factory()->create();
        $admin->assignRole(RoleModel::ROLE_SUPER_ADMIN);
        $admin->givePermissionTo('manage forms');

        return $admin;
    }

    public function test_admin_can_store_update_and_destroy_form_field_via_json_without_405(): void
    {
        $admin = $this->createAuthorizedAdmin();
        $form = EloquentForm::create([
            'name' => 'Test Contact Form',
            'slug' => 'sdsdsdsdsdsd',
            'is_active' => true,
        ]);

        // Edit view renders #addFieldForm and #editFieldForm with slug route key
        $this->actingAs($admin, 'web')
            ->get(route('admin.forms.edit', $form))
            ->assertOk()
            ->assertSee('id="addFieldForm"', false)
            ->assertSee(route('admin.forms.fields.store', $form), false);

        // GET /fields directly remains 405 Method Not Allowed
        $this->actingAs($admin, 'web')
            ->get(route('admin.forms.fields.store', $form))
            ->assertStatus(405);

        // AJAX / JSON field creation returns 201 JSON (never 302 -> GET /fields)
        $storeResponse = $this->actingAs($admin, 'web')
            ->postJson(route('admin.forms.fields.store', $form), [
                'field_name' => 'full_name',
                'field_type' => 'text',
                'field_label' => 'Full Name',
                'field_is_required' => '1',
                'field_is_active' => '1',
            ]);

        $storeResponse->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'full_name');

        $fieldId = (string) $storeResponse->json('data.id');
        $this->assertDatabaseHas('form_fields', [
            'id' => $fieldId,
            'form_id' => $form->id,
            'name' => 'full_name',
        ]);

        // AJAX / JSON validation failure returns 422 JSON
        $this->actingAs($admin, 'web')
            ->postJson(route('admin.forms.fields.store', $form), [
                'field_name' => 'full_name',
                'field_type' => 'text',
                'field_label' => 'Duplicate',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['field_name']);

        // AJAX / JSON update returns 200 JSON
        $this->actingAs($admin, 'web')
            ->putJson(route('admin.forms.fields.update', [$form, $fieldId]), [
                'name' => 'full_name_updated',
                'type' => 'text',
                'label' => 'Updated Name',
                'is_required' => '1',
                'is_active' => '1',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'full_name_updated');

        // AJAX / JSON delete returns 200 JSON
        $this->actingAs($admin, 'web')
            ->deleteJson(route('admin.forms.fields.destroy', [$form, $fieldId]))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('form_fields', ['id' => $fieldId]);
    }

    public function test_standard_web_form_field_submission_and_validation_redirect_to_edit_page(): void
    {
        $admin = $this->createAuthorizedAdmin();
        $form = EloquentForm::create([
            'name' => 'Standard Web Form',
            'slug' => 'standard-web-form',
            'is_active' => true,
        ]);

        // Valid standard web POST redirects explicitly to admin.forms.edit (not back to /fields)
        $response = $this->actingAs($admin, 'web')
            ->post(route('admin.forms.fields.store', $form), [
                'field_name' => 'phone_number',
                'field_type' => 'tel',
                'field_label' => 'Phone',
            ]);

        $response->assertRedirect(route('admin.forms.edit', $form));
        $this->assertDatabaseHas('form_fields', [
            'form_id' => $form->id,
            'name' => 'phone_number',
        ]);

        // Invalid standard web POST without Referer also redirects explicitly to admin.forms.edit (never /fields -> 405)
        $invalidResponse = $this->actingAs($admin, 'web')
            ->post(route('admin.forms.fields.store', $form), [
                'field_name' => 'phone_number',
                'field_type' => 'invalid_type',
                'field_label' => '',
            ]);

        $invalidResponse->assertRedirect(route('admin.forms.edit', $form));
        $invalidResponse->assertSessionHasErrors(['field_type', 'field_label']);
    }

    public function test_destroying_submission_from_detail_page_redirects_to_submissions_list(): void
    {
        $admin = $this->createAuthorizedAdmin();
        $form = EloquentForm::create([
            'name' => 'Team Member Inquiry',
            'slug' => 'team-inquiry',
            'is_active' => true,
        ]);

        $submission = EloquentFormSubmission::create([
            'form_id' => $form->id,
            'data' => ['name' => 'Test User', 'email' => 'test@example.com'],
            'locale' => 'en',
        ]);

        $showUrl = route('admin.forms.submissions.show', [$form, $submission]);
        $destroyUrl = route('admin.forms.submissions.destroy', [$form, $submission]);

        $this->actingAs($admin, 'web')
            ->from($showUrl)
            ->delete($destroyUrl)
            ->assertRedirect(route('admin.forms.submissions', $form));

        $this->assertDatabaseMissing('form_submissions', ['id' => $submission->id]);
    }
}
