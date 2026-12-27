<?php

declare(strict_types=1);

namespace Studiobarg\Team\Infrastructure\Adapters;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Studiobarg\Form\Application\Commands\SubmitFormCommand;
use Studiobarg\Form\Application\Handlers\SubmitFormHandler;
use Studiobarg\Form\Domain\Exceptions\FormNotFoundException;
use Studiobarg\Form\Domain\Repositories\FormCacheRepositoryInterface;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentFormField;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\FormFieldTranslationModel;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\FormTranslationModel;
use Studiobarg\Team\Application\DTO\TeamInquiryDTO;
use Studiobarg\Team\Domain\Ports\TeamInquiryPortInterface;

final class FormModuleTeamInquiryAdapter implements TeamInquiryPortInterface
{
    public function __construct(
        private readonly SubmitFormHandler $submitFormHandler,
        private readonly NullTeamInquiryAdapter $fallback,
        private readonly ?FormCacheRepositoryInterface $cacheRepository = null,
    ) {}

    public function isAvailable(): bool
    {
        return true;
    }

    public function submit(TeamInquiryDTO $inquiry): bool
    {
        $formSlug = (string) config('team.contact_form_slug', 'team-inquiry');
        $command = $this->makeCommand($formSlug, $inquiry);

        try {
            $this->submitFormHandler->handle($command);

            return true;
        } catch (FormNotFoundException) {
            if ($this->ensureInquiryFormExists($formSlug)) {
                try {
                    $this->submitFormHandler->handle($command);

                    return true;
                } catch (\Throwable $retryEx) {
                    Log::warning('FormModuleTeamInquiryAdapter: Retry after auto-provisioning failed', [
                        'team_member_id' => $inquiry->teamMemberId,
                        'error'          => $retryEx->getMessage(),
                    ]);
                }
            }

            return $this->fallback->submit($inquiry);
        } catch (\Throwable $e) {
            Log::warning('FormModuleTeamInquiryAdapter: Form submission failed, using fallback', [
                'team_member_id' => $inquiry->teamMemberId,
                'error'          => $e->getMessage(),
            ]);

            return $this->fallback->submit($inquiry);
        }
    }

    private function makeCommand(string $formSlug, TeamInquiryDTO $inquiry): SubmitFormCommand
    {
        return new SubmitFormCommand(
            slug: $formSlug,
            data: [
                'name'        => $inquiry->senderName,
                'email'       => $inquiry->senderEmail,
                'website'     => $inquiry->website ?? '',
                'message'     => $inquiry->message,
                'team_member' => $inquiry->teamMemberName,
            ],
            ipAddress: $inquiry->ipAddress,
            userAgent: $inquiry->userAgent,
            locale: $inquiry->locale,
        );
    }

    private function ensureInquiryFormExists(string $formSlug): bool
    {
        try {
            if (! class_exists(EloquentForm::class) || ! Schema::hasTable('forms') || ! Schema::hasTable('form_fields')) {
                return false;
            }

            $form = EloquentForm::firstOrCreate(
                ['slug' => $formSlug],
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

            foreach (['fa' => 'فرم تماس با اعضای تیم', 'en' => 'Team Member Inquiry'] as $loc => $title) {
                FormTranslationModel::firstOrCreate(
                    ['form_id' => $form->id, 'locale' => $loc],
                    ['name' => $title, 'settings' => $form->settings]
                );
            }

            $fields = [
                ['name' => 'name', 'type' => 'text', 'label_en' => 'Your Name', 'label_fa' => 'نام و نام خانوادگی', 'required' => true, 'order' => 1],
                ['name' => 'email', 'type' => 'email', 'label_en' => 'Your Email', 'label_fa' => 'ایمیل شما', 'required' => true, 'order' => 2],
                ['name' => 'website', 'type' => 'text', 'label_en' => 'Website', 'label_fa' => 'وب‌سایت', 'required' => false, 'order' => 3],
                ['name' => 'message', 'type' => 'textarea', 'label_en' => 'Message', 'label_fa' => 'پیام', 'required' => true, 'order' => 4],
                ['name' => 'team_member', 'type' => 'text', 'label_en' => 'Team Member', 'label_fa' => 'عضو تیم', 'required' => false, 'order' => 5],
            ];

            foreach ($fields as $def) {
                $field = EloquentFormField::firstOrCreate(
                    ['form_id' => $form->id, 'name' => $def['name']],
                    [
                        'form_id'     => $form->id,
                        'name'        => $def['name'],
                        'type'        => $def['type'],
                        'label'       => $def['label_en'],
                        'placeholder' => $def['label_en'],
                        'is_required' => $def['required'],
                        'is_active'   => true,
                        'order'       => $def['order'],
                    ]
                );

                FormFieldTranslationModel::firstOrCreate(
                    ['form_field_id' => $field->id, 'locale' => 'fa'],
                    ['label' => $def['label_fa'], 'placeholder' => $def['label_fa']]
                );
                FormFieldTranslationModel::firstOrCreate(
                    ['form_field_id' => $field->id, 'locale' => 'en'],
                    ['label' => $def['label_en'], 'placeholder' => $def['label_en']]
                );
            }

            $this->cacheRepository?->invalidate((string) $form->id, $formSlug);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
