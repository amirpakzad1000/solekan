<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Traits;

use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Studiobarg\Seo\Infrastructure\Persistence\EloquentSeoMeta;

trait HasSeo
{
    /**
     * گرفتن سئو برای زبان فعلی برنامه (حفظ سازگاری با کدهای قبلی)
     * با این کار کدهایی مثل $model->seoMeta->meta_title در Blade از کار نمی‌افتند.
     */
    public function seoMeta(): MorphOne
    {
        return $this->morphOne(EloquentSeoMeta::class, 'model', 'model_type', 'model_id')
            ->where(function ($query) {
                $morphClass = $this->getMorphClass();
                $actualClass = get_class($this);
                if ($morphClass !== $actualClass) {
                    $query->whereIn('model_type', [$morphClass, $actualClass]);
                }
            })
            ->where('locale', app()->getLocale());
    }

    /**
     * ارتباط با تمام رکوردهای سئو (برای دریافت همه زبان‌ها در فرم ویرایش)
     */
    public function seoMetas(): MorphMany
    {
        return $this->morphMany(EloquentSeoMeta::class, 'model', 'model_type', 'model_id')
            ->where(function ($query) {
                $morphClass = $this->getMorphClass();
                $actualClass = get_class($this);
                if ($morphClass !== $actualClass) {
                    $query->whereIn('model_type', [$morphClass, $actualClass]);
                }
            });
    }

    /**
     * ذخیره متادیتای سئو (بدون دستکاری یا رونویسی اسلاگ مسیریابی).
     */
    public function saveSeo(?array $seoData): void
    {
        if (empty($seoData)) {
            return;
        }

        $allowed = [
            'meta_title', 'meta_description', 'slug', 'context',
            'robots', 'canonical', 'schema_type', 'is_active',
        ];

        // تشخیص اینکه آیا دیتا به صورت آرایه چندبعدی (بر اساس زبان) ارسال شده است یا خیر
        $isMultiLingualFormat = is_array(reset($seoData));

        if ($isMultiLingualFormat) {
            foreach ($seoData as $locale => $data) {
                if (!is_array($data)) continue;

                // array_intersect_key فقط کلیدهای موجود را نگه می‌دارد و null را حذف می‌کند.
                // برای اینکه null-ها هم ذخیره شوند (مثلاً وقتی کاربر slug را خالی می‌کند)،
                // از array_filter استفاده نمی‌کنیم — فقط کلیدهای مجاز را فیلتر می‌کنیم.
                $filtered = array_intersect_key($data, array_flip($allowed));

                if (empty($filtered)) continue;

                // جداسازی فیلدهای nullable (که باید صریحاً null ذخیره شوند)
                $updatePayload = $filtered;

                // اگر 'slug' کلیداً وجود دارد ولی null است، باید slug در DB خالی ('') شود
                if (array_key_exists('slug', $data) && ($data['slug'] === null || $data['slug'] === '')) {
                    $updatePayload['slug'] = '';
                } elseif (!isset($updatePayload['slug'])) {
                    $updatePayload['slug'] = '';
                }

                if (!isset($updatePayload['context'])) {
                    $updatePayload['context'] = $data['context'] ?? ($this->seoContext ?? str_replace('model', '', strtolower(class_basename($this))));
                }

                $this->seoMetas()->updateOrCreate(
                    ['locale' => $locale],
                    $updatePayload
                );
            }
        } else {
            // ساختار قدیمی تک زبانه
            $filtered = array_intersect_key($seoData, array_flip($allowed));

            if (array_key_exists('slug', $seoData) && ($seoData['slug'] === null || $seoData['slug'] === '')) {
                $filtered['slug'] = '';
            } elseif (!isset($filtered['slug'])) {
                $filtered['slug'] = '';
            }

            if (!isset($filtered['context'])) {
                $filtered['context'] = $seoData['context'] ?? ($this->seoContext ?? str_replace('model', '', strtolower(class_basename($this))));
            }

            if (!empty($filtered)) {
                $this->seoMetas()->updateOrCreate(
                    ['locale' => config('app.fallback_locale', 'fa')],
                    $filtered
                );
            }
        }
    }
}
