<?php

namespace Studiobarg\Service\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServicePlanModel extends Model
{
    protected $table = 'service_plans';

    protected $fillable = [
        'service_id', 'price', 'discounted_price', 'billing_cycle',
        'is_contact_for_price', 'is_recommended', 'is_active', 'order'
    ];

    protected $casts = [
        'price' => 'float',
        'discounted_price' => 'float',
        'is_contact_for_price' => 'boolean',
        'is_recommended' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function service(): BelongsTo
    {
        return $this->belongsTo(ServiceModel::class, 'service_id');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(ServicePlanTranslationModel::class, 'service_plan_id');
    }
}
