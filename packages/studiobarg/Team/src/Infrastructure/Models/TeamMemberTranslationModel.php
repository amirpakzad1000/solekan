<?php

declare(strict_types=1);

namespace Studiobarg\Team\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class TeamMemberTranslationModel extends Model
{
    protected $table = 'team_member_translations';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'team_member_id',
        'locale',
        'name',
        'position',
        'department_label',
        'short_bio',
        'bio_title',
        'biography',
        'skills_heading',
        'skills_summary',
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
