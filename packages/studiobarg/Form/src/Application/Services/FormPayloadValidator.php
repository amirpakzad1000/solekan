<?php

declare(strict_types=1);

namespace Studiobarg\Form\Application\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Studiobarg\Form\Domain\Exceptions\FormValidationException;
use Studiobarg\Form\Domain\Services\FormConditionEvaluator;
use Studiobarg\Form\Domain\Services\FormOptionNormalizer;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentFormField;

/**
 * Validates dynamic form payloads against FormField definitions, strips unknown keys,
 * enforces option whitelists and upload security (ULID filenames, MIME/extension checks),
 * and sanitizes text inputs against stored XSS.
 */
class FormPayloadValidator
{
    private const DANGEROUS_EXTENSIONS = [
        'php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'phps',
        'html', 'htm', 'svg', 'svgz', 'js', 'mjs',
        'exe', 'sh', 'bat', 'cmd', 'cgi', 'pl', 'py', 'vbs', 'scr', 'jar', 'htaccess',
    ];

    public function __construct(
        private readonly FormConditionEvaluator $evaluator
    ) {
    }

    /**
     * Validate payload, strip unknown keys, sanitize inputs, process secure file uploads,
     * and return clean submission data.
     *
     * @param EloquentForm $form
     * @param array $data Input scalar/array values
     * @param array<string, UploadedFile|UploadedFile[]> $files
     * @return array Processed, sanitized data ready for database persistence
     * @throws FormValidationException
     */
    public function validateAndProcess(EloquentForm $form, array $data, array $files = [], ?string $locale = null): array
    {
        $this->enforcePayloadSizeLimit($data);

        $activeFields = $form->activeFields;
        $allowedFieldNames = $activeFields
            ->map(static fn ($f): string => (string) $f->name)
            ->filter(static fn (string $name): bool => $name !== '')
            ->values()
            ->all();

        $allowedKeyMap = array_flip($allowedFieldNames);
        $whitelistedData = array_intersect_key($data, $allowedKeyMap);
        $whitelistedFiles = array_intersect_key($files, $allowedKeyMap);

        $allInputs = array_merge($whitelistedData, $whitelistedFiles);
        $rules = [];
        $visibleFields = [];

        foreach ($activeFields as $field) {
            /** @var EloquentFormField $field */
            if (! $this->evaluator->isVisible($field->conditions, $whitelistedData)) {
                continue;
            }

            $visibleFields[$field->name] = $field;

            $isRequired = $this->evaluator->isRequired($field->conditions, $whitelistedData)
                ? true
                : (bool) $field->is_required;

            foreach ($this->buildFieldRules($field, $isRequired, $locale) as $ruleKey => $fieldRuleList) {
                $rules[$ruleKey] = $fieldRuleList;
            }
        }

        $validator = Validator::make($allInputs, $rules);

        if ($validator->fails()) {
            throw new FormValidationException($validator->errors()->toArray());
        }

        $validatedData = array_intersect_key($validator->validated(), $visibleFields);

        return $this->processAndSanitize($visibleFields, $validatedData);
    }

    /**
     * Enforce configured maximum payload size (KB) to protect storage and JSON parsing.
     */
    private function enforcePayloadSizeLimit(array $data): void
    {
        $maxKb = 512;
        try {
            if (function_exists('config')) {
                $configured = config('form.max_payload_kb');
                if (is_numeric($configured) && (int) $configured > 0) {
                    $maxKb = (int) $configured;
                }
            }
        } catch (\Throwable) {
            // Pure unit test fallback
        }

        $encoded = json_encode($data, JSON_UNESCAPED_UNICODE);
        if ($encoded === false || strlen($encoded) > ($maxKb * 1024)) {
            throw new FormValidationException([
                'form' => ["Submission payload exceeds maximum allowed size of {$maxKb} KB."],
            ]);
        }
    }

    /**
     * Build dynamic validation rules for a single form field (may include nested item rules).
     *
     * @return array<string, array<int, mixed>>
     */
    private function buildFieldRules(EloquentFormField $field, bool $isRequired, ?string $locale): array
    {
        $fieldRules = [$isRequired ? 'required' : 'nullable'];

        if ($field->validation) {
            $customRules = is_string($field->validation)
                ? json_decode($field->validation, true)
                : $field->validation;

            if (is_array($customRules)) {
                $fieldRules = array_merge($fieldRules, $customRules);
            }
        }

        $rulesMap = [];
        $hasMaxRule = $this->hasMaxRule($fieldRules);
        $locale ??= function_exists('app') ? (string) app()->getLocale() : 'en';
        $options = FormOptionNormalizer::normalize($field->getOptionsForLocale($locale));
        $allowedOptionValues = array_keys($options);

        switch ($field->type) {
            case 'email':
                $fieldRules[] = 'email';
                if (! $hasMaxRule) {
                    $fieldRules[] = 'max:255';
                }
                break;
            case 'number':
                $fieldRules[] = 'numeric';
                break;
            case 'url':
                $fieldRules[] = 'url';
                if (! $hasMaxRule) {
                    $fieldRules[] = 'max:2048';
                }
                break;
            case 'tel':
                $fieldRules[] = 'regex:/^[0-9\s\-\+\(\)]+$/';
                if (! $hasMaxRule) {
                    $fieldRules[] = 'max:32';
                }
                break;
            case 'mobile':
                $fieldRules[] = 'regex:/^09\d{9}$/';
                break;
            case 'date':
                $fieldRules[] = 'date';
                break;
            case 'time':
                $fieldRules[] = 'date_format:H:i';
                break;
            case 'datetime-local':
                $fieldRules[] = 'date';
                break;
            case 'select':
            case 'radio':
                $fieldRules[] = 'string';
                $fieldRules[] = Rule::in($allowedOptionValues);
                break;
            case 'checkbox':
                if (count($allowedOptionValues) > 1) {
                    $fieldRules = [
                        $isRequired ? 'required' : 'nullable',
                        'array',
                        'max:' . count($allowedOptionValues),
                    ];
                    $rulesMap["{$field->name}.*"] = [
                        'string',
                        Rule::in($allowedOptionValues),
                    ];
                } elseif (count($allowedOptionValues) === 1) {
                    $allowedSingle = array_unique(array_merge(
                        ['0', '1', 'true', 'false', 'on', 'off'],
                        $allowedOptionValues
                    ));
                    $fieldRules = [
                        $isRequired ? 'required' : 'nullable',
                        Rule::in($allowedSingle),
                    ];
                } else {
                    $fieldRules = [
                        $isRequired ? 'accepted' : 'nullable',
                        'boolean',
                    ];
                }
                break;
            case 'file':
            case 'image':
                $allowedTypes = $this->resolveAllowedMimes();
                if ($field->type === 'image') {
                    $allowedTypes = array_values(array_intersect($allowedTypes, ['jpg', 'jpeg', 'png', 'gif', 'webp']));
                    $fieldRules[] = 'image';
                }
                $maxSize = $this->resolveMaxUploadKb();
                $fieldRules[] = 'file';
                $fieldRules[] = 'mimes:' . implode(',', $allowedTypes);
                $fieldRules[] = 'max:' . $maxSize;
                break;
            case 'textarea':
                $fieldRules[] = 'string';
                if (! $hasMaxRule) {
                    $fieldRules[] = 'max:5000';
                }
                break;
            case 'text':
            case 'password':
            case 'hidden':
            default:
                $fieldRules[] = 'string';
                if (! $hasMaxRule) {
                    $fieldRules[] = 'max:255';
                }
                break;
        }

        $rulesMap[$field->name] = $fieldRules;

        return $rulesMap;
    }

    private function hasMaxRule(array $rules): bool
    {
        foreach ($rules as $rule) {
            if (is_string($rule) && str_starts_with(strtolower(trim($rule)), 'max:')) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    private function resolveAllowedMimes(): array
    {
        $default = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'doc', 'docx', 'txt'];

        try {
            if (function_exists('config')) {
                $configured = config('form.uploads.allowed_mimes') ?? config('form.file_upload.allowed_types');
                if (is_array($configured) && $configured !== []) {
                    $filtered = array_values(array_diff(
                        array_map(static fn ($ext): string => strtolower(trim((string) $ext)), $configured),
                        self::DANGEROUS_EXTENSIONS
                    ));

                    return $filtered;
                }
            }
        } catch (\Throwable) {
            // Pure unit test fallback
        }

        return $default;
    }

    private function resolveMaxUploadKb(): int
    {
        try {
            if (function_exists('config')) {
                $configured = config('form.uploads.max_size_kb') ?? config('form.file_upload.max_size');
                if (is_numeric($configured) && (int) $configured > 0) {
                    return (int) $configured;
                }
            }
        } catch (\Throwable) {
            // Pure unit test fallback
        }

        return 10240;
    }

    /**
     * Sanitize inputs against XSS and store uploaded files with generated ULID filenames.
     */
    private function processAndSanitize(array $visibleFields, array $validatedData): array
    {
        $processed = [];
        $storedPaths = [];
        $disk = (string) (config('form.uploads.disk') ?? config('form.file_upload.storage_disk', 'local'));

        try {
            foreach ($visibleFields as $name => $field) {
                /** @var EloquentFormField $field */
                $value = $validatedData[$name] ?? null;

                if (($field->type === 'file' || $field->type === 'image') && $value instanceof UploadedFile) {
                    $file = $value;
                    if ($file instanceof UploadedFile && $file->isValid()) {
                        $safeExt = $this->guardAgainstDangerousExtensions($file);

                        $path = trim((string) (config('form.uploads.path') ?? config('form.file_upload.storage_path', 'form-uploads')), '/');
                        $generatedName = (string) Str::ulid() . ($safeExt !== '' ? '.' . $safeExt : '');

                        $storedPath = $file->storeAs($path, $generatedName, $disk);
                        if (! is_string($storedPath) || $storedPath === '') {
                            throw new FormValidationException([$name => ['Unable to store uploaded file.']]);
                        }
                        $storedPaths[] = $storedPath;
                        $processed[$name] = $storedPath;
                        continue;
                    }
                }

                if ($field->type === 'password') {
                    // Dynamic contact/lead forms must not persist authentication credentials.
                    continue;
                }

                if (is_string($value)) {
                    $processed[$name] = $this->sanitizeString($value);
                } elseif (is_array($value)) {
                    $processed[$name] = array_map(
                        fn ($item) => is_string($item) ? $this->sanitizeString($item) : $item,
                        $value
                    );
                } else {
                    $processed[$name] = $value;
                }
            }
        } catch (\Throwable $e) {
            $this->deleteStoredPaths($storedPaths, $disk);
            throw $e;
        }

        return $processed;
    }

    /**
     * Called only with server-generated paths and the actual uploaded field map,
     * never user-provided paths, when persistence fails.
     */
    public function discardUploads(EloquentForm $form, array $processed, array $files): void
    {
        $paths = [];
        foreach ($form->activeFields as $field) {
            if (in_array($field->type, ['file', 'image'], true)
                && ($files[$field->name] ?? null) instanceof UploadedFile
                && is_string($processed[$field->name] ?? null)) {
                $paths[] = $processed[$field->name];
            }
        }

        $this->deleteStoredPaths($paths, (string) (config('form.uploads.disk') ?? config('form.file_upload.storage_disk', 'local')));
    }

    private function deleteStoredPaths(array $paths, string $disk): void
    {
        if ($paths !== []) {
            try {
                Storage::disk($disk)->delete($paths);
            } catch (\Throwable) {
                // Preserve the original storage or persistence exception.
            }
        }
    }

    /**
     * Ensure uploaded files cannot slip dangerous executable/script extensions through
     * (including double extensions like payload.php.jpg) and return a safe extension.
     */
    private function guardAgainstDangerousExtensions(UploadedFile $file): string
    {
        $originalName = $file->getClientOriginalName();
        $clientExtension = strtolower((string) $file->getClientOriginalExtension());
        $guessedExtension = strtolower((string) $file->guessExtension());
        $allowedMimes = $this->resolveAllowedMimes();

        $segments = explode('.', strtolower($originalName));
        if (count($segments) > 1) {
            foreach (array_slice($segments, 1) as $segment) {
                if (in_array($segment, self::DANGEROUS_EXTENSIONS, true)) {
                    throw new FormValidationException([
                        $originalName => ['The uploaded file has a prohibited executable extension.'],
                    ]);
                }
            }
        }

        if (
            in_array($clientExtension, self::DANGEROUS_EXTENSIONS, true)
            || in_array($guessedExtension, self::DANGEROUS_EXTENSIONS, true)
        ) {
            throw new FormValidationException([
                $originalName => ['The uploaded file has a prohibited executable extension.'],
            ]);
        }

        if ($guessedExtension !== '' && in_array($guessedExtension, $allowedMimes, true)) {
            return $guessedExtension;
        }

        if (in_array($guessedExtension, ['jpg', 'jpeg'], true) && in_array($clientExtension, ['jpg', 'jpeg'], true) && in_array($clientExtension, $allowedMimes, true)) {
            return $clientExtension;
        }

        throw new FormValidationException([
            $originalName => ['The uploaded file type is not permitted.'],
        ]);
    }

    /**
     * Sanitize string against XSS injection while preserving legitimate Unicode/multilingual content.
     */
    private function sanitizeString(string $input): string
    {
        return trim(strip_tags($input));
    }
}
