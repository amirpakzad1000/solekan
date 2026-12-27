<?php

declare(strict_types=1);

namespace Studiobarg\Service\Infrastructure\Support;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Studiobarg\Media\Infrastructure\Persistence\Models\MediaModel;
use Studiobarg\Media\Infrastructure\Support\PathGenerator\ModulesPathGenerator;
use Studiobarg\Service\Infrastructure\Models\ServiceSectionModel;

/** Restrict mutations to the selected section and unassigned/user-library media. */
final class SectionMediaGuard
{
    public static function isLibraryOwner(?string $type): bool
    {
        if (!$type || $type === 'Studiobarg\\Media\\Domain\\Entities\\MediaLibrary') return true;
        $userClass = (string) config('auth.providers.users.model', 'Studiobarg\\User\\Infrastructure\\Persistence\\Models\\UserModel');
        $user = auth()->user();
        return in_array($type, array_filter([$userClass, 'Studiobarg\\User\\Infrastructure\\Persistence\\Models\\User', 'Studiobarg\\User\\Infrastructure\\Persistence\\Models\\UserModel', $user ? get_class($user) : null, $user && method_exists($user, 'getMorphClass') ? $user->getMorphClass() : null]), true);
    }

    public static function check(ServiceSectionModel $section, array $data): void
    {
        $targets = [];
        $image = $data['featured_image_id'] ?? $data['image_id'] ?? null;
        if ($image && empty($data['remove_image']) && empty($data['image'])) $targets[] = [(string) $image, 'section_image'];
        if (empty($data['remove_gallery'])) {
            foreach (($data['gallery_ids'] ?? []) as $id) {
                if ($id) $targets[] = [(string) $id, 'section_gallery'];
            }
        }
        $ids = array_column($targets, 0);
        if (count($ids) !== count(array_unique($ids))) self::fail('یک رسانه را همزمان در چند جایگاه انتخاب نکنید.');
        $featureIds = [];
        foreach (($data['settings']['features'] ?? []) as $index => $item) {
            if (!empty($data['remove_feature_images'][$index]) || !empty($data['feature_images'][$index])) continue;
            if (is_array($item) && !empty($item['image_id'])) $featureIds[] = (string) $item['image_id'];
        }
        if (!$ids && !$featureIds) return;

        // Lock in deterministic order to avoid concurrent assignment by the new section writer.
        $media = MediaModel::query()->whereIn('id', array_unique(array_merge($ids, $featureIds)))
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $path = new ModulesPathGenerator();
        $destNames = [];
        if ($section->exists) {
            foreach ($section->media()->get() as $existing) {
                $destNames[$existing->disk.':'.$path->getPath($existing).$existing->file_name] = (string) $existing->id;
            }
        }
        foreach ($targets as [$id, $collection]) {
            $item = $media->get($id);
            if (!$item) self::fail('رسانه انتخابی پیدا نشد.');
            $same = $item->model_type === $section->getMorphClass()
                && (string) $item->model_id === (string) $section->id
                && $item->collection_name === $collection;
            if ($same) continue;
            if (!self::isLibraryOwner($item->model_type) || !Gate::allows('update', $item)) {
                self::fail('این رسانه به محتوای دیگری متصل است یا اجازه انتقال آن را ندارید. یک فایل مستقل از کتابخانه انتخاب یا بارگذاری کنید.');
            }
            $allowed = $collection === 'section_image'
                ? ['image/jpeg','image/png','image/webp']
                : ['image/jpeg','image/png','image/webp','video/mp4','video/quicktime'];
            if (!in_array($item->mime_type, $allowed, true)) self::fail('نوع فایل برای جایگاه انتخابی مجاز نیست.');
            $disk = Storage::disk($item->disk ?: (string) config('media.disk', 'modules'));
            $original = $path->getPath($item).$item->file_name;
            if (!$disk->exists($original)) self::fail('فایل اصلی رسانه در دسترس نیست؛ دوباره بارگذاری کنید.');
            $target = clone $item;
            $target->model_type = $section->getMorphClass();
            $target->model_id = (string) $section->id;
            $target->collection_name = $collection;
            $dest = $path->getPath($target).$item->file_name;
            $key = $item->disk.':'.$dest;
            if ((isset($destNames[$key]) && $destNames[$key] !== $id) || ($original !== $dest && $disk->exists($dest))) {
                self::fail('نام فایل در مسیر مقصد تکراری است. فایل دیگری با نام متفاوت انتخاب کنید.');
            }
            $destNames[$key] = $id;
        }
        // Feature images are read-only references, not media ownership transfers.
        foreach (array_unique($featureIds) as $id) {
            $item = $media->get($id);
            if (!$item || !Gate::allows('view', $item) || !str_starts_with((string) $item->mime_type, 'image/')) {
                self::fail('تصویر یکی از مراحل معتبر یا قابل انتخاب نیست.');
            }
        }
    }

    private static function fail(string $message): never
    {
        throw ValidationException::withMessages(['section.media' => $message]);
    }
}
