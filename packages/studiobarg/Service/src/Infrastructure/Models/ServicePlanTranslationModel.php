<?php


namespace Studiobarg\Service\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class ServicePlanTranslationModel extends Model
{
    protected $table = 'service_plan_translations';

    public $timestamps = false; // جدول ترجمه معمولاً نیاز به timestamp ندارد

    protected $fillable = [
        'service_plan_id', 'locale', 'title', 'description', 'button_text', 'features'
    ];

    protected $casts = [
        // این خط بسیار مهم است! به لاراول می‌گوید که این فیلد را هنگام خواندن به آرایه
        // و هنگام ذخیره به رشته JSON تبدیل کند.
        'features' => 'array',
    ];
}
