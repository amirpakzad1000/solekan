<?php

declare(strict_types=1);

namespace Studiobarg\Form\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentFormField;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\FormFieldTranslationModel;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\FormTranslationModel;

class FormSeeder extends Seeder
{
    private const LOCALES = ['fa', 'en'];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Contact Us Form
        $contactForm = EloquentForm::firstOrCreate(
            ['slug' => 'contact-us'],
            [
                'name' => 'Contact Us',
                'settings' => [
                    'send_notification' => true,
                    'auto_reply' => false,
                    'success_message' => 'Thank you for contacting us! We will get back to you soon.',
                ],
                'is_active' => true,
            ]
        );
        $this->seedFormTranslations($contactForm);

        // Contact Us Form Fields
        $contactFields = [
            [
                'name' => 'name',
                'type' => 'text',
                'label' => 'Full Name',
                'placeholder' => 'Enter your full name',
                'is_required' => true,
                'order' => 1,
            ],
            [
                'name' => 'email',
                'type' => 'email',
                'label' => 'Email Address',
                'placeholder' => 'Enter your email address',
                'is_required' => true,
                'order' => 2,
            ],
            [
                'name' => 'phone',
                'type' => 'tel',
                'label' => 'Phone Number',
                'placeholder' => 'Enter your phone number',
                'is_required' => false,
                'order' => 3,
            ],
            [
                'name' => 'subject',
                'type' => 'text',
                'label' => 'Subject',
                'placeholder' => 'Enter the subject',
                'is_required' => true,
                'order' => 4,
            ],
            [
                'name' => 'message',
                'type' => 'textarea',
                'label' => 'Message',
                'placeholder' => 'Enter your message',
                'help_text' => 'Please provide as much detail as possible',
                'is_required' => true,
                'order' => 5,
            ],
        ];

        foreach ($contactFields as $fieldData) {
            $field = EloquentFormField::firstOrCreate(
                ['form_id' => $contactForm->id, 'name' => $fieldData['name']],
                array_merge($fieldData, ['form_id' => $contactForm->id])
            );
            $this->seedFieldTranslations($field);
        }

        // SEO Analysis Form
        $seoForm = EloquentForm::firstOrCreate(
            ['slug' => 'seo-analysis'],
            [
                'name' => 'SEO Analysis Request',
                'settings' => [
                    'send_notification' => true,
                    'auto_reply' => true,
                    'success_message' => 'Thank you for your SEO analysis request! We will analyze your website and get back to you within 24 hours.',
                ],
                'is_active' => true,
            ]
        );
        $this->seedFormTranslations($seoForm);

        // SEO Analysis Form Fields
        $seoFields = [
            [
                'name' => 'company_name',
                'type' => 'text',
                'label' => 'Company Name',
                'placeholder' => 'Enter your company name',
                'is_required' => true,
                'order' => 1,
            ],
            [
                'name' => 'website_url',
                'type' => 'url',
                'label' => 'Website URL',
                'placeholder' => 'https://yourwebsite.com',
                'is_required' => true,
                'order' => 2,
            ],
            [
                'name' => 'contact_name',
                'type' => 'text',
                'label' => 'Contact Name',
                'placeholder' => 'Enter your name',
                'is_required' => true,
                'order' => 3,
            ],
            [
                'name' => 'contact_email',
                'type' => 'email',
                'label' => 'Contact Email',
                'placeholder' => 'Enter your email address',
                'is_required' => true,
                'order' => 4,
            ],
            [
                'name' => 'business_type',
                'type' => 'select',
                'label' => 'Business Type',
                'options' => [
                    'E-commerce',
                    'Service Provider',
                    'Blog/Content',
                    'Corporate',
                    'Non-profit',
                    'Other'
                ],
                'is_required' => true,
                'order' => 5,
            ],
            [
                'name' => 'current_seo_issues',
                'type' => 'textarea',
                'label' => 'Current SEO Issues',
                'placeholder' => 'Describe any SEO issues you are experiencing',
                'help_text' => 'Optional: Tell us about specific SEO problems you want us to focus on',
                'is_required' => false,
                'order' => 6,
            ],
        ];

        foreach ($seoFields as $fieldData) {
            $field = EloquentFormField::firstOrCreate(
                ['form_id' => $seoForm->id, 'name' => $fieldData['name']],
                array_merge($fieldData, ['form_id' => $seoForm->id])
            );
            $this->seedFieldTranslations($field);
        }

        // Consultation Request Form
        $consultationForm = EloquentForm::firstOrCreate(
            ['slug' => 'consultation'],
            [
                'name' => 'Free Consultation',
                'settings' => [
                    'send_notification' => true,
                    'auto_reply' => true,
                    'success_message' => 'Thank you for requesting a consultation! We will contact you to schedule a meeting.',
                ],
                'is_active' => true,
            ]
        );
        $this->seedFormTranslations($consultationForm);

        // Consultation Form Fields
        $consultationFields = [
            [
                'name' => 'name',
                'type' => 'text',
                'label' => 'Full Name',
                'placeholder' => 'Enter your full name',
                'is_required' => true,
                'order' => 1,
            ],
            [
                'name' => 'email',
                'type' => 'email',
                'label' => 'Email Address',
                'placeholder' => 'Enter your email address',
                'is_required' => true,
                'order' => 2,
            ],
            [
                'name' => 'phone',
                'type' => 'tel',
                'label' => 'Phone Number',
                'placeholder' => 'Enter your phone number',
                'is_required' => true,
                'order' => 3,
            ],
            [
                'name' => 'company',
                'type' => 'text',
                'label' => 'Company Name',
                'placeholder' => 'Enter your company name',
                'is_required' => false,
                'order' => 4,
            ],
            [
                'name' => 'service_interest',
                'type' => 'select',
                'label' => 'Service of Interest',
                'options' => [
                    'Web Design',
                    'Web Development',
                    'SEO Services',
                    'Digital Marketing',
                    'E-commerce Solutions',
                    'Mobile App Development',
                    'Branding & Design',
                    'Other'
                ],
                'is_required' => true,
                'order' => 5,
            ],
            [
                'name' => 'budget_range',
                'type' => 'select',
                'label' => 'Budget Range',
                'options' => [
                    'Under $1,000',
                    '$1,000 - $5,000',
                    '$5,000 - $10,000',
                    '$10,000 - $25,000',
                    '$25,000 - $50,000',
                    'Over $50,000',
                    'Not sure yet'
                ],
                'is_required' => false,
                'order' => 6,
            ],
            [
                'name' => 'project_description',
                'type' => 'textarea',
                'label' => 'Project Description',
                'placeholder' => 'Tell us about your project',
                'help_text' => 'Please provide details about your project goals and requirements',
                'is_required' => true,
                'order' => 7,
            ],
            [
                'name' => 'preferred_contact_time',
                'type' => 'select',
                'label' => 'Preferred Contact Time',
                'options' => [
                    'Morning (9 AM - 12 PM)',
                    'Afternoon (12 PM - 5 PM)',
                    'Evening (5 PM - 8 PM)',
                    'Weekend',
                    'Any time'
                ],
                'is_required' => false,
                'order' => 8,
            ],
        ];

        foreach ($consultationFields as $fieldData) {
            $field = EloquentFormField::firstOrCreate(
                ['form_id' => $consultationForm->id, 'name' => $fieldData['name']],
                array_merge($fieldData, ['form_id' => $consultationForm->id])
            );
            $this->seedFieldTranslations($field);
        }

        // Support Ticket Form
        $supportForm = EloquentForm::firstOrCreate(
            ['slug' => 'support'],
            [
                'name' => 'Support Ticket',
                'settings' => [
                    'send_notification' => true,
                    'auto_reply' => true,
                    'success_message' => 'Your support ticket has been submitted! We will respond within 24 hours.',
                ],
                'is_active' => true,
            ]
        );
        $this->seedFormTranslations($supportForm);

        // Support Form Fields
        $supportFields = [
            [
                'name' => 'name',
                'type' => 'text',
                'label' => 'Full Name',
                'placeholder' => 'Enter your full name',
                'is_required' => true,
                'order' => 1,
            ],
            [
                'name' => 'email',
                'type' => 'email',
                'label' => 'Email Address',
                'placeholder' => 'Enter your email address',
                'is_required' => true,
                'order' => 2,
            ],
            [
                'name' => 'priority',
                'type' => 'select',
                'label' => 'Priority Level',
                'options' => [
                    'Low',
                    'Medium',
                    'High',
                    'Urgent'
                ],
                'is_required' => true,
                'order' => 3,
            ],
            [
                'name' => 'category',
                'type' => 'select',
                'label' => 'Issue Category',
                'options' => [
                    'Technical Issue',
                    'Billing Question',
                    'Feature Request',
                    'Bug Report',
                    'General Question',
                    'Other'
                ],
                'is_required' => true,
                'order' => 4,
            ],
            [
                'name' => 'subject',
                'type' => 'text',
                'label' => 'Subject',
                'placeholder' => 'Brief description of the issue',
                'is_required' => true,
                'order' => 5,
            ],
            [
                'name' => 'description',
                'type' => 'textarea',
                'label' => 'Issue Description',
                'placeholder' => 'Please provide detailed information about the issue',
                'help_text' => 'Include steps to reproduce the issue, error messages, and any relevant details',
                'is_required' => true,
                'order' => 6,
            ],
            [
                'name' => 'attachments',
                'type' => 'file',
                'label' => 'Attachments',
                'help_text' => 'Upload screenshots, error logs, or other relevant files (optional)',
                'is_required' => false,
                'order' => 7,
            ],
        ];

        foreach ($supportFields as $fieldData) {
            $field = EloquentFormField::firstOrCreate(
                ['form_id' => $supportForm->id, 'name' => $fieldData['name']],
                array_merge($fieldData, ['form_id' => $supportForm->id])
            );
            $this->seedFieldTranslations($field);
        }

        // Team Member Inquiry Form
        $teamInquiryForm = EloquentForm::firstOrCreate(
            ['slug' => 'team-inquiry'],
            [
                'name'      => 'Team Member Inquiry',
                'settings'  => [
                    'send_notification' => true,
                    'auto_reply'        => false,
                    'success_message'   => 'Your message has been sent successfully. Our team member will respond shortly.',
                ],
                'is_active' => true,
            ]
        );
        $this->seedBilingualFormTranslations($teamInquiryForm, [
            'fa' => [
                'name'     => 'فرم تماس با اعضای تیم',
                'settings' => [
                    'send_notification' => true,
                    'auto_reply'        => false,
                    'success_message'   => 'پیام شما با موفقیت ثبت شد. همکار ما در کوتاه‌ترین زمان با شما تماس می‌گیرد.',
                ],
            ],
            'en' => [
                'name'     => 'Team Member Inquiry',
                'settings' => [
                    'send_notification' => true,
                    'auto_reply'        => false,
                    'success_message'   => 'Your message has been sent successfully. Our team member will respond shortly.',
                ],
            ],
        ]);

        $teamInquiryFields = [
            [
                'name'        => 'name',
                'type'        => 'text',
                'label'       => 'Your Name',
                'label_fa'    => 'نام و نام خانوادگی',
                'placeholder' => 'Enter your name',
                'is_required' => true,
                'is_active'   => true,
                'order'       => 1,
            ],
            [
                'name'        => 'email',
                'type'        => 'email',
                'label'       => 'Your Email',
                'label_fa'    => 'ایمیل شما',
                'placeholder' => 'Enter your email address',
                'is_required' => true,
                'is_active'   => true,
                'order'       => 2,
            ],
            [
                'name'        => 'website',
                'type'        => 'text',
                'label'       => 'Website',
                'label_fa'    => 'وب‌سایت',
                'placeholder' => 'https://example.com',
                'is_required' => false,
                'is_active'   => true,
                'order'       => 3,
            ],
            [
                'name'        => 'message',
                'type'        => 'textarea',
                'label'       => 'Message',
                'label_fa'    => 'پیام',
                'placeholder' => 'Write your message',
                'is_required' => true,
                'is_active'   => true,
                'order'       => 4,
            ],
            [
                'name'        => 'team_member',
                'type'        => 'text',
                'label'       => 'Team Member',
                'label_fa'    => 'عضو تیم',
                'placeholder' => 'Team Member',
                'is_required' => false,
                'is_active'   => true,
                'order'       => 5,
            ],
        ];

        foreach ($teamInquiryFields as $fieldData) {
            $labelFa = $fieldData['label_fa'];
            unset($fieldData['label_fa']);

            $field = EloquentFormField::firstOrCreate(
                ['form_id' => $teamInquiryForm->id, 'name' => $fieldData['name']],
                array_merge($fieldData, ['form_id' => $teamInquiryForm->id])
            );

            FormFieldTranslationModel::updateOrCreate(
                ['form_field_id' => $field->id, 'locale' => 'fa'],
                [
                    'label'       => $labelFa,
                    'placeholder' => $labelFa,
                    'help_text'   => $field->help_text,
                    'options'     => $field->options,
                ]
            );
            FormFieldTranslationModel::updateOrCreate(
                ['form_field_id' => $field->id, 'locale' => 'en'],
                [
                    'label'       => $field->label,
                    'placeholder' => $field->placeholder,
                    'help_text'   => $field->help_text,
                    'options'     => $field->options,
                ]
            );
        }
    }

    /**
     * @param array<string, array<string, mixed>> $translations
     */
    private function seedBilingualFormTranslations(EloquentForm $form, array $translations): void
    {
        foreach (self::LOCALES as $locale) {
            $payload = $translations[$locale] ?? ['name' => $form->name, 'settings' => $form->settings];
            FormTranslationModel::updateOrCreate(
                ['form_id' => $form->id, 'locale' => $locale],
                [
                    'name'     => $payload['name'],
                    'settings' => $payload['settings'],
                ]
            );
        }
    }

    /**
     * Seed form_translations for FA and EN (copy from base columns).
     */
    private function seedFormTranslations(EloquentForm $form): void
    {
        foreach (self::LOCALES as $locale) {
            FormTranslationModel::updateOrCreate(
                ['form_id' => $form->id, 'locale' => $locale],
                ['name' => $form->name, 'settings' => $form->settings]
            );
        }
    }

    /**
     * Seed form_field_translations for FA and EN (copy from base columns).
     */
    private function seedFieldTranslations(EloquentFormField $field): void
    {
        foreach (self::LOCALES as $locale) {
            FormFieldTranslationModel::updateOrCreate(
                ['form_field_id' => $field->id, 'locale' => $locale],
                [
                    'label' => $field->label,
                    'placeholder' => $field->placeholder,
                    'help_text' => $field->help_text,
                    'options' => $field->options,
                ]
            );
        }
    }
}
