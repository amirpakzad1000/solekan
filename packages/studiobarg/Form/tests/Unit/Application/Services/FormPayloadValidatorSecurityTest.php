<?php

declare(strict_types=1);

namespace Studiobarg\Form\Tests\Unit\Application\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Studiobarg\Form\Application\Services\FormPayloadValidator;
use Studiobarg\Form\Domain\Exceptions\FormValidationException;
use Studiobarg\Form\Domain\Services\FormConditionEvaluator;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentFormField;
use Tests\TestCase;

final class FormPayloadValidatorSecurityTest extends TestCase
{
    private FormPayloadValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new FormPayloadValidator(new FormConditionEvaluator());
    }

    public function test_strips_unknown_payload_keys(): void
    {
        $form = new EloquentForm(['name' => 'Contact']);
        $field = new EloquentFormField([
            'name' => 'full_name',
            'type' => 'text',
            'is_required' => true,
        ]);
        $form->setRelation('activeFields', collect([$field]));

        $processed = $this->validator->validateAndProcess($form, [
            'full_name' => 'Jane Doe',
            'is_admin' => true,
            'arbitrary_json' => ['evil' => 'payload'],
        ]);

        $this->assertSame(['full_name' => 'Jane Doe'], $processed);
    }

    public function test_rejects_unlisted_select_and_checkbox_options(): void
    {
        $form = new EloquentForm(['name' => 'Survey']);
        $select = new EloquentFormField([
            'name' => 'plan',
            'type' => 'select',
            'is_required' => true,
            'options' => ['basic' => 'Basic', 'pro' => 'Pro'],
        ]);
        $checkboxes = new EloquentFormField([
            'name' => 'topics',
            'type' => 'checkbox',
            'is_required' => false,
            'options' => ['seo' => 'SEO', 'web' => 'Web'],
        ]);
        $form->setRelation('activeFields', collect([$select, $checkboxes]));

        try {
            $this->validator->validateAndProcess($form, [
                'plan' => 'enterprise_hack',
                'topics' => ['seo', 'invalid_topic'],
            ]);
            $this->fail('Expected FormValidationException for invalid option.');
        } catch (FormValidationException $e) {
            $this->assertArrayHasKey('plan', $e->errors);
            $this->assertArrayHasKey('topics.1', $e->errors);
        }
    }

    public function test_blocks_svg_and_double_extension_uploads_and_stores_ulid_filename(): void
    {
        Storage::fake('local');
        config()->set('form.uploads.disk', 'local');
        config()->set('form.uploads.path', 'form-uploads');

        $form = new EloquentForm(['name' => 'Upload']);
        $field = new EloquentFormField([
            'name' => 'document',
            'type' => 'file',
            'is_required' => true,
        ]);
        $form->setRelation('activeFields', collect([$field]));

        // 1. SVG must be rejected
        $svg = UploadedFile::fake()->create('xss.svg', 5, 'image/svg+xml');
        try {
            $this->validator->validateAndProcess($form, [], ['document' => $svg]);
            $this->fail('Expected FormValidationException for SVG upload.');
        } catch (FormValidationException $e) {
            $this->assertNotEmpty($e->errors);
        }

        // 2. Double extension payload.php.jpg must be rejected
        $doubleExt = UploadedFile::fake()->image('payload.php.jpg');
        try {
            $this->validator->validateAndProcess($form, [], ['document' => $doubleExt]);
            $this->fail('Expected FormValidationException for double extension upload.');
        } catch (FormValidationException $e) {
            $this->assertNotEmpty($e->errors);
        }

        // 3. Valid PNG must be stored with ULID filename (not raw client filename)
        $validPng = UploadedFile::fake()->image('my-secret-client-name.png');
        $processed = $this->validator->validateAndProcess($form, [], ['document' => $validPng]);

        $storedPath = $processed['document'] ?? '';
        $this->assertStringStartsWith('form-uploads/', $storedPath);
        $this->assertStringNotContainsString('my-secret-client-name', $storedPath);
        $this->assertStringEndsWith('.png', $storedPath);
        Storage::disk('local')->assertExists($storedPath);
    }

    public function test_rejects_oversized_payload(): void
    {
        config()->set('form.max_payload_kb', 1);

        $form = new EloquentForm(['name' => 'Contact']);
        $field = new EloquentFormField([
            'name' => 'message',
            'type' => 'textarea',
            'is_required' => true,
        ]);
        $form->setRelation('activeFields', collect([$field]));

        $this->expectException(FormValidationException::class);
        $this->validator->validateAndProcess($form, [
            'message' => str_repeat('A', 2048),
        ]);
    }
}
