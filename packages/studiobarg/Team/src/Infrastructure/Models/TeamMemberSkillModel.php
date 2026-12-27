<?php

declare(strict_types=1);

namespace Studiobarg\Team\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class TeamMemberSkillModel extends Model
{
    protected $table = 'team_member_skills';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'team_member_id',
        'title_fa',
        'title_en',
        'percentage',
        'sort_order',
    ];

    protected $casts = [
        'percentage' => 'integer',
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
