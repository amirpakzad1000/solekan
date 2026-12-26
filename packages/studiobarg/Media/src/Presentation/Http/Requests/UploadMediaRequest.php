<?php

declare(strict_types=1);

namespace Studiobarg\Media\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Authorization handled by middleware and controller policies
    }

    public function rules(): array
    {
        $maxKb = (int) config('media.max_upload_kb', 20480);
        $allowedMimes = (array) config('media.allowed_mimes', [
            'jpeg', 'jpg', 'jfif', 'png', 'gif', 'webp', 'avif',
            'mp4', 'mov', 'avi', 'webm',
            'mp3', 'wav', 'ogg', 'aac',
            'pdf', 'doc', 'docx', 'xls', 'xlsx', 'txt',
        ]);

        if (!(bool) config('media.allow_svg', false)) {
            $allowedMimes = array_values(array_filter(
                $allowedMimes,
                static fn (string $ext): bool => strtolower($ext) !== 'svg'
            ));
        } elseif (!in_array('svg', $allowedMimes, true)) {
            $allowedMimes[] = 'svg';
        }

        $allowedMimeTypes = (array) config('media.allowed_mimetypes', [
            'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/avif',
            'video/mp4', 'video/quicktime', 'video/x-msvideo', 'video/webm',
            'audio/mpeg', 'audio/wav', 'audio/ogg', 'audio/aac',
            'application/pdf', 'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'text/plain',
        ]);

        if (!(bool) config('media.allow_svg', false)) {
            $allowedMimeTypes = array_values(array_filter(
                $allowedMimeTypes,
                static fn (string $mime): bool => strtolower($mime) !== 'image/svg+xml'
            ));
        } elseif (!in_array('image/svg+xml', $allowedMimeTypes, true)) {
            $allowedMimeTypes[] = 'image/svg+xml';
        }

        return [
            'file' => [
                'required',
                'file',
                'max:' . $maxKb,
                'mimes:' . implode(',', $allowedMimes),
                'mimetypes:' . implode(',', $allowedMimeTypes),
            ],
            'collection' => ['nullable', 'string', 'max:255'],
            'name' => ['nullable', 'string', 'max:255'],
            'alt' => ['nullable', 'string', 'max:500'],
            'alt_text' => ['nullable', 'string', 'max:500'],
            'caption' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:1000'],
            'title' => ['nullable', 'string', 'max:255'],
            'model_type' => ['nullable', 'string', 'max:255'],
            'model_id' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'فایل الزامی است.',
            'file.file' => 'فایل ارسالی معتبر نیست.',
            'file.max' => 'حجم فایل بیشتر از حد مجاز است.',
            'file.mimes' => 'نوع فایل مجاز نیست.',
            'file.mimetypes' => 'محتوای فایل با فرمت مجاز مطابقت ندارد.',
        ];
    }
}

