<?php

declare(strict_types=1);

namespace Studiobarg\Form\Tests\Unit\Application\Services;

use Illuminate\Http\UploadedFile;
use Studiobarg\Form\Application\Services\FormPayloadValidator;
use Studiobarg\Form\Domain\Exceptions\FormValidationException;
use Studiobarg\Form\Domain\Services\FormConditionEvaluator;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentFormField;
use Tests\TestCase;

class FormPayloadValidatorTest extends TestCase
{
    private FormPayloadValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new FormPayloadValidator(new FormConditionEvaluator());
    }

    public function test_validates_and_sanitizes_scalar_fields(): void
    {
        $form = new EloquentForm(['name' => 'Contact']);
        $field1 = new EloquentFormField([
            'name' => 'name',
            'type' => 'text',
            'is_required' => true,
        ]);
        $field2 = new EloquentFormField([
            'name' => 'email',
            'type' => 'email',
            'is_required' => true,
        ]);

        $form->setRelation('activeFields', collect([$field1, $field2]));

        $rawInput = [
            'name' => '<b>John Doe</b><script>alert("xss")</script>',
            'email' => 'john@example.com',
        ];

        $processed = $this->validator->validateAndProcess($form, $rawInput);

        $this->assertSame('John Doealert("xss")', $processed['name']);
        $this->assertSame('john@example.com', $processed['email']);
    }

    public function test_throws_validation_exception_on_invalid_email(): void
    {
        $form = new EloquentForm(['name' => 'Contact']);
        $field = new EloquentFormField([
            'name' => 'email',
            'type' => 'email',
            'is_required' => true,
        ]);

        $form->setRelation('activeFields', collect([$field]));

        $this->expectException(FormValidationException::class);
        $this->validator->validateAndProcess($form, ['email' => 'not-an-email']);
    }

    public function test_blocks_prohibited_executable_file_extensions(): void
    {
        $form = new EloquentForm(['name' => 'Upload Form']);
        $field = new EloquentFormField([
            'name' => 'attachment',
            'type' => 'file',
            'is_required' => false,
        ]);
        $form->setRelation('activeFields', collect([$field]));

        // Fake php upload file
        $file = UploadedFile::fake()->create('malicious.php', 10, 'text/x-php');

        $this->expectException(FormValidationException::class);
        $this->validator->validateAndProcess($form, [], ['attachment' => $file]);
    }

    public function test_skips_hidden_conditional_fields(): void
    {
        $form = new EloquentForm(['name' => 'Conditional Form']);
        $field1 = new EloquentFormField([
            'name' => 'category',
            'type' => 'text',
            'is_required' => true,
        ]);
        $field2 = new EloquentFormField([
            'name' => 'extra_info',
            'type' => 'text',
            'is_required' => true,
            'conditions' => [
                'visible_when' => [
                    'all' => [
                        ['field' => 'category', 'op' => '=', 'value' => 'special'],
                    ],
                ],
            ],
        ]);

        $form->setRelation('activeFields', collect([$field1, $field2]));

        // When category is normal, extra_info is hidden and should not be required or present in output
        $processed = $this->validator->validateAndProcess($form, ['category' => 'normal']);

        $this->assertArrayHasKey('category', $processed);
        $this->assertArrayNotHasKey('extra_info', $processed);
    }
}

