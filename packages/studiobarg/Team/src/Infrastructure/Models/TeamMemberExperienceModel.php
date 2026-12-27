<?php

declare(strict_types=1);

namespace Studiobarg\Team\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class TeamMemberExperienceModel extends Model
{
    protected $table = 'team_member_experiences';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'team_member_id',
        'company_fa',
        'company_en',
        'role_fa',
        'role_en',
        'period_label',
        'sort_order',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(static function (self $model): void {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
        });
    }

    public function teamMember(): BelongsTo
    {
        return $this->belongsTo(TeamMemberModel::class, 'team_member_id');
    }
}
