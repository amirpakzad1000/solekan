<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Application\UseCases;

use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Studiobarg\Settings\Domain\Entities\Setting;
use Studiobarg\Settings\Domain\Enums\SettingType;
use Studiobarg\Settings\Domain\Ports\SettingsEventPublisherInterface;
use Studiobarg\Settings\Domain\Ports\SettingsMediaPortInterface;
use Studiobarg\Settings\Domain\Repositories\SettingRepositoryInterface;
use Studiobarg\Settings\Domain\Services\SettingDomainService;

final class UpdateSetting
{
    public function __construct(
        private readonly SettingRepositoryInterface $repository,
        private readonly SettingsMediaPortInterface $mediaPort,
        private readonly SettingsEventPublisherInterface $eventPublisher,
        private readonly SettingDomainService $domainService,
        private readonly ?SyncSettingsCache $syncSettingsCache = null,
    ) {}

    public function handle(
        string $key,
        mixed $value,
        ?UploadedFile $file = null,
        ?string $updatedBy = null,
        bool $allowRawHtml = false,
    ): Setting {
        $setting = $this->repository->findByKey($key);

        if ($setting === null) {
            throw new DomainException("Setting with key '{$key}' not found");
        }

        $type = $setting->getType();

        $previous = clone $setting;
        $newAsset = null;

        try {
            DB::transaction(function () use ($setting, $previous, $type, $value, $file, $updatedBy, $allowRawHtml, &$newAsset): void {
                if ($type === SettingType::IMAGE) {
                    if ($file instanceof UploadedFile) {
                        $stored = $this->mediaPort->storeAsset($setting, $file);
                        $setting->updatePayload($stored);
                        $newAsset = clone $setting;
                    } elseif (is_string($value) && trim($value) !== '') {
                        $trimmed = trim($value);
                        if (! $this->domainService->isSafeUrl($trimmed)) {
                            throw new DomainException("Unsafe URL rejected for setting '{$setting->getKey()}'");
                        }
                        $setting->updatePayload(['url' => $trimmed]);
                    }
                } elseif ($setting->isTranslatable()) {
                    $existing = is_array($setting->getPayload()) ? $setting->getPayload() : [];
                    $locales = (array) (function_exists('config') ? config('settings.locales', ['fa', 'en']) : ['fa', 'en']);

                    if (is_array($value)) {
                        foreach ($value as $locale => $transValue) {
                            $locKey = (string) $locale;
                            if ($locales !== [] && ! in_array($locKey, $locales, true)) {
                                continue;
                            }
                            $existing[$locKey] = $this->domainService->sanitizeValue($transValue, $type, $allowRawHtml);
                        }
                    } else {
                        $locale = function_exists('app') ? app()->getLocale() : 'fa';
                        $existing[$locale] = $this->domainService->sanitizeValue($value, $type, $allowRawHtml);
                    }

                    $setting->updatePayload($existing);
                } else {
                    $sanitized = $this->domainService->sanitizeValue($value, $type, $allowRawHtml);

                    if ($type === SettingType::JSON) {
                        $setting->updatePayload($sanitized);
                    } else {
                        $setting->updatePayload(['value' => $sanitized]);
                    }
                }

                if ($updatedBy !== null) {
                    $setting->setUpdatedBy($updatedBy);
                }

                $this->repository->save($setting);

                if ($type === SettingType::IMAGE && $setting->getPayload() !== $previous->getPayload()) {
                    DB::afterCommit(function () use ($previous): void {
                        try {
                            $this->mediaPort->deleteAsset($previous);
                        } catch (\Throwable $exception) {
                            report($exception);
                        }
                    });
                }
            });
        } catch (\Throwable $exception) {
            if ($newAsset !== null) {
                try {
                    $this->mediaPort->deleteAsset($newAsset);
                } catch (\Throwable $cleanupError) {
                    report($cleanupError);
                }
            }

            throw $exception;
        }

        // Invalidate cache synchronously as a guarantee alongside event listeners
        $this->syncSettingsCache?->handle($setting->getKey(), $setting->getGroup());

        $this->eventPublisher->publishUpdated(
            key: $setting->getKey(),
            group: $setting->getGroup(),
            payload: $setting->getPayload(),
            updatedBy: $setting->getUpdatedBy(),
        );

        return $setting;
    }
}
