<?php

declare(strict_types=1);

namespace Studiobarg\Form\Tests\Unit\Presentation\ViewModels;

use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentFormField;
use Studiobarg\Form\Presentation\ViewModels\FormFieldViewModel;
use Studiobarg\Form\Presentation\ViewModels\FormStructureViewModel;
use Tests\TestCase;

class FormStructureViewModelTest extends TestCase
{
    public function test_has_files_returns_false_when_no_file_fields_exist(): void
    {
        $form = new EloquentForm([
            'id' => 'form-1',
            'name' => 'Contact Us',
            'slug' => 'contact-us',
        ]);
        $field1 = new EloquentFormField(['id' => 'f1', 'name' => 'name', 'type' => 'text', 'is_active' => true]);
        $field2 = new EloquentFormField(['id' => 'f2', 'name' => 'email', 'type' => 'email', 'is_active' => true]);
        $form->setRelation('activeFields', collect([$field1, $field2]));

        $vm = new FormStructureViewModel($form, 'fa');

        $this->assertFalse($vm->hasFiles());
        $this->assertNull($vm->enctype());
    }

    public function test_has_files_returns_true_and_renders_multipart_enctype(): void
    {
        $form = new EloquentForm([
            'id' => 'form-2',
            'name' => 'Resume Form',
            'slug' => 'resume',
        ]);
        $field1 = new EloquentFormField(['id' => 'f1', 'name' => 'name', 'type' => 'text', 'is_active' => true]);
        $field2 = new EloquentFormField(['id' => 'f2', 'name' => 'cv', 'type' => 'file', 'is_active' => true]);
        $form->setRelation('activeFields', collect([$field1, $field2]));

        $vm = new FormStructureViewModel($form, 'en');

        $this->assertTrue($vm->hasFiles());
        $this->assertSame('multipart/form-data', $vm->enctype());
    }

    public function test_field_view_model_normalizes_options_and_resolves_old_input(): void
    {
        $field = new EloquentFormField([
            'id' => 'f-select',
            'name' => 'department',
            'type' => 'select',
            'options' => [
                ['value' => 'sales', 'label' => 'Sales Dept'],
                ['value' => 'tech', 'label' => 'Technical Dept'],
            ],
            'is_required' => true,
        ]);

        $fieldVm = new FormFieldViewModel($field, 'en', 0, 1);

        $options = $fieldVm->options();
        $this->assertSame(['sales' => 'Sales Dept', 'tech' => 'Technical Dept'], $options);
        $this->assertTrue($fieldVm->isSelect());
        $this->assertFalse($fieldVm->isFile());
    }

    public function test_field_view_model_show_if_attribute(): void
    {
        $field = new EloquentFormField([
            'id' => 'f-cond',
            'name' => 'budget',
            'type' => 'number',
            'conditions' => [
                'visible_when' => [
                    'all' => [
                        ['field' => 'service_type', 'op' => '=', 'value' => 'custom'],
                    ],
                ],
            ],
        ]);

        $fieldVm = new FormFieldViewModel($field, 'fa', 1, 2);

        $this->assertSame('service_type:custom', $fieldVm->showIfAttribute());
    }
}

