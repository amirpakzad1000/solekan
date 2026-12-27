<?php

namespace Studiobarg\Service\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Studiobarg\Seo\Infrastructure\Traits\HasSeo;

class ServiceTranslationModel extends Model
{
    use HasSeo;
    // نام دقیق جدول ترجمه‌ها در دیتابیس
    protected $table = 'service_translations';

    // معمولاً جداول ترجمه به timestamps نیازی ندارند
    public $timestamps = false;

    // تمام فیلدهایی که ریپازیتوری ارسال می‌کند باید اینجا باشند
    protected $fillable = [
        'service_id',
        'locale',
        'title',
        'short_description',
        'description',
        'hero_data',
        'price',
    ];

    // اگر keywords به صورت آرایه پاس داده می‌شود، به دیتابیس بگویید آن را JSON ذخیره کند
    protected $casts = [
        'hero_data' => 'array',
    ];

    // ارتباط برگشتی به سرویس اصلی
    public function service(): BelongsTo
    {
        return $this->belongsTo(ServiceModel::class, 'service_id');
    }
}
