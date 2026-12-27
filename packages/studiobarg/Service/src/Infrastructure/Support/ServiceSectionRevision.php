<?php

declare(strict_types=1);

namespace Studiobarg\Service\Infrastructure\Support;

use Illuminate\Validation\ValidationException;
use Studiobarg\Service\Infrastructure\Models\ServiceModel;

final class ServiceSectionRevision
{
    /** Snapshot of content, translations, and assigned media; not a timestamp or authorization token. */
    public static function fromLoaded(ServiceModel $service): string
    {
        $rows = [];
        foreach ($service->sections as $section) {
            $translations = [];
            foreach ($section->translations as $translation) {
                $translations[(string) $translation->locale] = $translation->only(['title','subtitle','description','button_text','button_link']);
            }
            ksort($translations);
            $media = [];
            foreach ($section->media as $item) {
                $media[(string) $item->id] = $item->only(['collection_name','order_column','file_name','disk','mime_type','size']);
            }
            ksort($media);
            $rows[(string) $section->id] = [
                'type' => $section->type,
                'order' => (int) $section->order,
                'active' => (bool) $section->is_active,
                'settings' => $section->getRawOriginal('settings'),
                'video_url' => $section->getRawOriginal('video_url'),
                'translations' => $translations,
                'media' => $media,
            ];
        }
        ksort($rows);
        return hash('sha256', json_encode([(string) $service->id, $rows], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
    }

    /** Caller holds a write lock on the aggregate root. */
    public static function current(ServiceModel $service): string
    {
        $service->load(['sections.translations','sections.media']);
        return self::fromLoaded($service);
    }

    public static function assertCurrent(ServiceModel $service, string $expected): void
    {
        if (!hash_equals(self::current($service), $expected)) {
            throw ValidationException::withMessages([
                'sections_revision' => 'سکشن‌های این خدمت از زمان باز کردن فرم تغییر کرده‌اند. تغییرات ذخیره‌نشده را نگه دارید و صفحه ویرایش را مجدداً باز کنید.',
            ]);
        }
    }
}
