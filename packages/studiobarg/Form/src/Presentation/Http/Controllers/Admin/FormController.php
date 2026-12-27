<?php

declare(strict_types=1);

namespace Studiobarg\Form\Presentation\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Studiobarg\Form\Application\Commands\CreateFormCommand;
use Studiobarg\Form\Application\Commands\CreateFormFieldCommand;
use Studiobarg\Form\Application\Commands\DeleteFormCommand;
use Studiobarg\Form\Application\Commands\DeleteFormFieldCommand;
use Studiobarg\Form\Application\Commands\UpdateFormCommand;
use Studiobarg\Form\Application\Commands\UpdateFormFieldCommand;
use Studiobarg\Form\Application\Handlers\CreateFormFieldHandler;
use Studiobarg\Form\Application\Handlers\CreateFormHandler;
use Studiobarg\Form\Application\Handlers\DeleteFormFieldHandler;
use Studiobarg\Form\Application\Handlers\DeleteFormHandler;
use Studiobarg\Form\Application\Handlers\ListAdminFormsHandler;
use Studiobarg\Form\Application\Handlers\UpdateFormFieldHandler;
use Studiobarg\Form\Application\Handlers\UpdateFormHandler;
use Studiobarg\Form\Application\Queries\ListAdminFormsQuery;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentFormField;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentFormSubmission;

/**
 * Admin Form Controller
 *
 * Fail-closed RBAC via FormPolicy, strict $form->id ownership scoping on nested resources,
 * and direct handler injection (zero Common coupling).
 */
class FormController extends Controller
{
    public function __construct(
        private readonly ListAdminFormsHandler $listAdminFormsHandler,
        private readonly CreateFormHandler $createFormHandler,
        private readonly UpdateFormHandler $updateFormHandler,
        private readonly DeleteFormHandler $deleteFormHandler,
        private readonly CreateFormFieldHandler $createFormFieldHandler,
        private readonly UpdateFormFieldHandler $updateFormFieldHandler,
        private readonly DeleteFormFieldHandler $deleteFormFieldHandler,
    ) {
    }

    public function index(): View
    {
        Gate::authorize('viewAny', EloquentForm::class);

        $perPage = (int) config('form.pagination.per_page', 15);
        $forms = $this->listAdminFormsHandler->handle(new ListAdminFormsQuery($perPage));

        return view('form::admin.forms.index', compact('forms'));
    }

    public function create(): View
    {
        Gate::authorize('create', EloquentForm::class);

        return view('form::admin.forms.create');
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', EloquentForm::class);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:forms,slug',
            'settings' => 'nullable|string',
            'is_active' => 'boolean',
            'name_en' => 'nullable|string|max:255',
            'settings_en' => 'nullable|string',
        ]);

        if (! empty($validated['settings'])) {
            $decodedSettings = json_decode($validated['settings'], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decodedSettings)) {
                $validated['settings'] = $decodedSettings;
            } else {
                return back()->withErrors(['settings' => __('form::admin.invalid_json_format')]);
            }
        }

        /** @var EloquentForm $form */
        $form = $this->createFormHandler->handle(new CreateFormCommand(
            attributes: $validated,
            nameEn: $request->input('name_en'),
            settingsEn: $request->input('settings_en')
        ));

        return redirect()
            ->route('admin.forms.edit', $form)
            ->with('success', __('form::admin.form_created_successfully'));
    }

    public function show(EloquentForm $form): View
    {
        Gate::authorize('view', $form);

        $form->load([
            'fields' => fn ($query) => $query->orderBy('order'),
            'fields.translations',
            'translations',
            'submissions' => fn ($query) => $query->with('user')->latest()->limit(10),
        ]);

        $form->loadCount('submissions');

        return view('form::admin.forms.show', compact('form'));
    }

    public function edit(EloquentForm $form): View
    {
        Gate::authorize('update', $form);

        $form->load([
            'fields' => fn ($query) => $query->orderBy('order'),
            'fields.translations',
            'translations',
        ]);

        return view('form::admin.forms.edit', compact('form'));
    }

    public function update(Request $request, EloquentForm $form): RedirectResponse
    {
        Gate::authorize('update', $form);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('forms', 'slug')->ignore($form->id)],
            'settings' => 'nullable|string',
            'is_active' => 'boolean',
            'name_en' => 'nullable|string|max:255',
            'settings_en' => 'nullable|string',
        ]);

        if (! empty($validated['settings'])) {
            $decodedSettings = json_decode($validated['settings'], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decodedSettings)) {
                $validated['settings'] = $decodedSettings;
            } else {
                return back()->withErrors(['settings' => __('form::admin.invalid_json_format')]);
            }
        }

        $form = $this->updateFormHandler->handle(new UpdateFormCommand(
            formId: (string) $form->id,
            attributes: $validated,
            nameEn: $request->input('name_en'),
            settingsEn: $request->input('settings_en')
        ));

        return redirect()
            ->route('admin.forms.edit', $form)
            ->with('success', __('form::admin.form_updated_successfully'));
    }

    public function destroy(EloquentForm $form): RedirectResponse
    {
        Gate::authorize('delete', $form);

        $this->deleteFormHandler->handle(new DeleteFormCommand((string) $form->id));

        return redirect()
            ->route('admin.forms.index')
            ->with('success', __('form::admin.form_deleted_successfully'));
    }

    public function storeField(Request $request, EloquentForm $form): RedirectResponse|JsonResponse
    {
        Gate::authorize('manageFields', $form);

        $maxFields = (int) config('form.max_fields_per_form', 50);
        if ($form->fields()->count() >= $maxFields) {
            return $this->fieldErrorResponse($request, $form, [
                'field_name' => [__('form::admin.max_fields_exceeded', ['max' => $maxFields])],
            ]);
        }

        $allowedTypes = $this->allowedFieldTypes();

        $validator = Validator::make($request->all(), [
            'field_name' => ['required', 'string', 'max:255', 'regex:/^[a-zA-Z_][a-zA-Z0-9_]*$/', Rule::notIn($this->reservedFieldNames())],
            'field_type' => ['required', 'string', Rule::in($allowedTypes)],
            'field_label' => 'required|string|max:255',
            'field_placeholder' => 'nullable|string|max:255',
            'field_help_text' => 'nullable|string|max:500',
            'field_is_required' => 'nullable|boolean',
            'field_order' => 'nullable|integer|min:0',
            'field_is_active' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return $this->fieldErrorResponse($request, $form, $validator->errors()->toArray());
        }

        $validated = $validator->validated();

        $data = [
            'name' => $validated['field_name'],
            'type' => $validated['field_type'],
            'label' => $validated['field_label'],
            'placeholder' => $validated['field_placeholder'] ?? null,
            'help_text' => $validated['field_help_text'] ?? null,
            'is_required' => $request->has('field_is_required') ? (bool) $request->input('field_is_required') : false,
            'is_active' => $request->has('field_is_active') ? (bool) $request->input('field_is_active') : true,
            'order' => $validated['field_order'] ?? ((int) $form->fields()->max('order') + 1),
        ];

        if ($form->fields()->where('name', $data['name'])->exists()) {
            return $this->fieldErrorResponse($request, $form, [
                'field_name' => [__('form::admin.field_name_already_exists')],
            ]);
        }

        $conditionsResult = $this->parseConditionsJson($request->input('field_conditions'));
        if ($conditionsResult === false) {
            return $this->fieldErrorResponse($request, $form, [
                'field_conditions' => ['Invalid JSON'],
            ]);
        }
        $data['conditions'] = $conditionsResult;
        if ($request->has('field_options')) {
            $options = $this->parseConditionsJson($request->input('field_options'));
            if ($options === false) {
                return $this->fieldErrorResponse($request, $form, ['field_options' => [__('form::admin.invalid_json_format')]]);
            }
            $data['options'] = $options;
        }

        $field = $this->createFormFieldHandler->handle(new CreateFormFieldCommand(
            formId: (string) $form->id,
            attributes: $data,
            labelEn: $request->input('field_label_en'),
            placeholderEn: $request->input('field_placeholder_en'),
            helpTextEn: $request->input('field_help_text_en'),
            optionsEn: $request->input('field_options_en')
        ));

        if ($this->wantsJsonResponse($request)) {
            return response()->json([
                'success' => true,
                'message' => __('form::admin.field_created_successfully'),
                'data' => $field,
            ], 201);
        }

        return redirect()->route('admin.forms.edit', $form)->with('success', __('form::admin.field_created_successfully'));
    }

    public function updateField(Request $request, EloquentForm $form, EloquentFormField $field): RedirectResponse|JsonResponse
    {
        Gate::authorize('manageFields', $form);
        $this->ensureFieldBelongsToForm($form, $field);

        $allowedTypes = $this->allowedFieldTypes();

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255', 'regex:/^[a-zA-Z_][a-zA-Z0-9_]*$/', Rule::notIn($this->reservedFieldNames())],
            'type' => ['required', 'string', Rule::in($allowedTypes)],
            'label' => 'required|string|max:255',
            'validation' => 'nullable|string',
            'options' => ['nullable'],
            'placeholder' => 'nullable|string|max:255',
            'help_text' => 'nullable|string|max:500',
            'is_required' => 'nullable|boolean',
            'order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return $this->fieldErrorResponse($request, $form, $validator->errors()->toArray());
        }

        $validated = $validator->validated();
        $validated['is_required'] = $request->has('is_required') ? (bool) $request->input('is_required') : false;
        $validated['is_active'] = $request->has('is_active') ? (bool) $request->input('is_active') : true;

        $conditionsResult = $this->parseConditionsJson($request->input('conditions'));
        if ($conditionsResult === false) {
            return $this->fieldErrorResponse($request, $form, [
                'conditions' => ['Invalid JSON'],
            ]);
        }
        if ($request->has('conditions')) {
            $validated['conditions'] = $conditionsResult;
        }
        if ($request->has('options')) {
            $options = $this->parseConditionsJson($request->input('options'));
            if ($options === false) {
                return $this->fieldErrorResponse($request, $form, ['options' => [__('form::admin.invalid_json_format')]]);
            }
            $validated['options'] = $options;
        }

        if ($form->fields()->where('name', $validated['name'])->where('id', '!=', $field->id)->exists()) {
            return $this->fieldErrorResponse($request, $form, [
                'name' => [__('form::admin.field_name_already_exists')],
            ]);
        }

        $updatedField = $this->updateFormFieldHandler->handle(new UpdateFormFieldCommand(
            formId: (string) $form->id,
            fieldId: (string) $field->id,
            attributes: $validated,
            labelEn: $request->input('label_en'),
            placeholderEn: $request->input('placeholder_en'),
            helpTextEn: $request->input('help_text_en'),
            optionsEn: $request->input('options_en')
        ));

        if ($this->wantsJsonResponse($request)) {
            return response()->json([
                'success' => true,
                'message' => __('form::admin.field_updated_successfully'),
                'data' => $updatedField,
            ]);
        }

        return redirect()->route('admin.forms.edit', $form)->with('success', __('form::admin.field_updated_successfully'));
    }

    public function destroyField(Request $request, EloquentForm $form, EloquentFormField $field): RedirectResponse|JsonResponse
    {
        Gate::authorize('manageFields', $form);
        $this->ensureFieldBelongsToForm($form, $field);

        $this->deleteFormFieldHandler->handle(new DeleteFormFieldCommand(
            formId: (string) $form->id,
            fieldId: (string) $field->id
        ));

        if ($this->wantsJsonResponse($request)) {
            return response()->json([
                'success' => true,
                'message' => __('form::admin.field_deleted_successfully'),
            ]);
        }

        return redirect()->route('admin.forms.edit', $form)->with('success', __('form::admin.field_deleted_successfully'));
    }

    public function submissions(EloquentForm $form): View
    {
        Gate::authorize('manageSubmissions', $form);

        $submissions = $form->submissions()
            ->with('user')
            ->latest()
            ->paginate((int) config('form.pagination.per_page', 15));

        return view('form::admin.forms.submissions', compact('form', 'submissions'));
    }

    public function showSubmission(EloquentForm $form, EloquentFormSubmission $submission): View
    {
        Gate::authorize('manageSubmissions', $form);
        $this->ensureSubmissionBelongsToForm($form, $submission);

        $submission->load('user');

        if (! $submission->is_read) {
            $submission->markAsRead();
        }

        return view('form::admin.forms.submission', compact('form', 'submission'));
    }

    public function toggleSubmissionRead(EloquentForm $form, EloquentFormSubmission $submission): RedirectResponse
    {
        Gate::authorize('manageSubmissions', $form);
        $this->ensureSubmissionBelongsToForm($form, $submission);

        if ($submission->is_read) {
            $submission->markAsUnread();
            $message = __('form::admin.submission_marked_unread');
        } else {
            $submission->markAsRead();
            $message = __('form::admin.submission_marked_read');
        }

        return back()->with('success', $message);
    }

    public function destroySubmission(EloquentForm $form, EloquentFormSubmission $submission): RedirectResponse
    {
        Gate::authorize('manageSubmissions', $form);
        $this->ensureSubmissionBelongsToForm($form, $submission);

        $submission->delete();

        return redirect()
            ->route('admin.forms.submissions', $form)
            ->with('success', __('form::admin.submission_deleted_successfully'));
    }

    public function getFieldData(EloquentForm $form, EloquentFormField $field): JsonResponse
    {
        Gate::authorize('manageFields', $form);

        if ((string) $field->form_id !== (string) $form->id) {
            return response()->json(['error' => 'Field not found'], 404);
        }

        return response()->json([
            'id' => $field->id,
            'name' => $field->name,
            'type' => $field->type,
            'label' => $field->label,
            'placeholder' => $field->placeholder,
            'help_text' => $field->help_text,
            'is_required' => $field->is_required,
            'is_active' => $field->is_active,
            'order' => $field->order,
            'options' => $field->options,
            'validation' => $field->validation,
        ]);
    }

    private function ensureFieldBelongsToForm(EloquentForm $form, EloquentFormField $field): void
    {
        if ((string) $field->form_id !== (string) $form->id) {
            abort(404);
        }
    }

    private function wantsJsonResponse(Request $request): bool
    {
        return $request->expectsJson() || $request->ajax();
    }

    /**
     * @param array<string, array<int, string>> $errors
     */
    private function fieldErrorResponse(Request $request, EloquentForm $form, array $errors, int $status = 422): RedirectResponse|JsonResponse
    {
        if ($this->wantsJsonResponse($request)) {
            $firstMessage = collect($errors)->flatten()->first() ?? __('The given data was invalid.');

            return response()->json([
                'success' => false,
                'message' => (string) $firstMessage,
                'errors' => $errors,
            ], $status);
        }

        return redirect()
            ->route('admin.forms.edit', $form)
            ->withErrors($errors)
            ->withInput();
    }

    private function ensureSubmissionBelongsToForm(EloquentForm $form, EloquentFormSubmission $submission): void
    {
        if ((string) $submission->form_id !== (string) $form->id) {
            abort(404);
        }
    }

    private function reservedFieldNames(): array
    {
        return array_values(array_filter([
            '_token', '_method', '_submission_context',
            config('form.honeypot.field', 'website_url'),
            config('form.captcha.field', 'cf-turnstile-response'),
        ]));
    }

    private function allowedFieldTypes(): array
    {
        $configured = config('form.allowed_field_types', config('form.field_types', []));
        if (! is_array($configured) || $configured === []) {
            return ['text', 'email', 'textarea', 'select', 'radio', 'checkbox', 'file', 'number', 'tel', 'mobile', 'url', 'date', 'time', 'datetime-local', 'password', 'hidden'];
        }

        return array_is_list($configured)
            ? array_map('strval', $configured)
            : array_map('strval', array_keys($configured));
    }

    private function parseConditionsJson(mixed $input): array|null|false
    {
        if ($input === null) {
            return null;
        }

        if (is_array($input)) {
            return $input;
        }

        if (! is_string($input)) {
            return false;
        }

        $trimmed = trim($input);
        if ($trimmed === '') {
            return null;
        }

        $decoded = json_decode($trimmed, true);
        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
            return false;
        }

        return $decoded;
    }
}
