<?php

declare(strict_types=1);

namespace Studiobarg\Team\Infrastructure\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Studiobarg\Team\Domain\Entities\TeamMember;
use Studiobarg\Team\Domain\Entities\TeamMemberExperience;
use Studiobarg\Team\Domain\Entities\TeamMemberSkill;
use Studiobarg\Team\Domain\Entities\TeamMemberTranslation;
use Studiobarg\Team\Domain\ValueObjects\SocialLinks;
use Studiobarg\Team\Domain\ValueObjects\TeamMemberId;

class TeamMemberModel extends Model implements HasMedia
{
    use SoftDeletes;
    use InteractsWithMedia;

    protected $table = 'team_members';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'user_id',
        'department',
        'experience_years',
        'email',
        'phone',
        'social_links',
        'is_featured',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'experience_years' => 'integer',
        'social_links'     => 'array',
        'is_featured'      => 'boolean',
        'is_active'        => 'boolean',
        'sort_order'       => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(static function (self $model): void {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
        });
    }

    public function translations(): HasMany
    {
        return $this->hasMany(TeamMemberTranslationModel::class, 'team_member_id');
    }

    public function skills(): HasMany
    {
        return $this->hasMany(TeamMemberSkillModel::class, 'team_member_id')->orderBy('sort_order');
    }

    public function experiences(): HasMany
    {
        return $this->hasMany(TeamMemberExperienceModel::class, 'team_member_id')->orderBy('sort_order');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function getTranslation(?string $locale = null): ?TeamMemberTranslationModel
    {
        $locale = $locale ?: app()->getLocale();
        $fallback = (string) config('app.fallback_locale', 'fa');

        if ($this->relationLoaded('translations')) {
            return $this->translations->firstWhere('locale', $locale)
                ?? $this->translations->firstWhere('locale', $fallback)
                ?? $this->translations->first();
        }

        return $this->translations()->where('locale', $locale)->first()
            ?? $this->translations()->where('locale', $fallback)->first()
            ?? $this->translations()->first();
    }

    public function getNameAttribute(): string
    {
        return (string) ($this->getTranslation()?->name ?? '');
    }

    public function getPositionAttribute(): string
    {
        return (string) ($this->getTranslation()?->position ?? '');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('card_image')
            ->useDisk('public')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);

        $this->addMediaCollection('portrait_image')
            ->useDisk('public')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $collections = ['card_image', 'portrait_image'];

        $this->addMediaConversion('list')
            ->width(370)
            ->height(420)
            ->format('webp')
            ->quality(82)
            ->nonOptimized()
            ->nonQueued()
            ->performOnCollections(...$collections);

        $this->addMediaConversion('public')
            ->width(800)
            ->height(900)
            ->format('webp')
            ->quality(85)
            ->nonOptimized()
            ->nonQueued()
            ->performOnCollections(...$collections);

        $this->addMediaConversion('thumb')
            ->width(150)
            ->height(150)
            ->format('webp')
            ->quality(75)
            ->nonOptimized()
            ->nonQueued()
            ->performOnCollections(...$collections);
    }

    public function toDomainEntity(): TeamMember
    {
        $translations = [];
        $loadedTranslations = $this->relationLoaded('translations')
            ? $this->translations
            : $this->translations()->get();

        foreach ($loadedTranslations as $trans) {
            $translations[(string) $trans->locale] = new TeamMemberTranslation(
                locale: (string) $trans->locale,
                name: (string) $trans->name,
                position: (string) $trans->position,
                departmentLabel: $trans->department_label !== null ? (string) $trans->department_label : null,
                shortBio: $trans->short_bio !== null ? (string) $trans->short_bio : null,
                bioTitle: $trans->bio_title !== null ? (string) $trans->bio_title : null,
                biography: $trans->biography !== null ? (string) $trans->biography : null,
                skillsHeading: $trans->skills_heading !== null ? (string) $trans->skills_heading : null,
                skillsSummary: $trans->skills_summary !== null ? (string) $trans->skills_summary : null,
            );
        }

        $skills = [];
        $loadedSkills = $this->relationLoaded('skills')
            ? $this->skills
            : $this->skills()->get();

        foreach ($loadedSkills as $skill) {
            $skills[] = new TeamMemberSkill(
                id: (string) $skill->id,
                titleFa: (string) $skill->title_fa,
                titleEn: (string) $skill->title_en,
                percentage: (int) $skill->percentage,
                sortOrder: (int) $skill->sort_order,
            );
        }

        $experiences = [];
        $loadedExperiences = $this->relationLoaded('experiences')
            ? $this->experiences
            : $this->experiences()->get();

        foreach ($loadedExperiences as $exp) {
            $experiences[] = new TeamMemberExperience(
                id: (string) $exp->id,
                companyFa: (string) $exp->company_fa,
                companyEn: (string) $exp->company_en,
                roleFa: (string) $exp->role_fa,
                roleEn: (string) $exp->role_en,
                periodLabel: $exp->period_label !== null ? (string) $exp->period_label : null,
                sortOrder: (int) $exp->sort_order,
            );
        }

        return new TeamMember(
            id: new TeamMemberId((string) $this->id),
            userId: $this->user_id !== null ? (string) $this->user_id : null,
            department: $this->department !== null ? (string) $this->department : null,
            experienceYears: (int) $this->experience_years,
            email: $this->email !== null ? (string) $this->email : null,
            phone: $this->phone !== null ? (string) $this->phone : null,
            socialLinks: new SocialLinks(is_array($this->social_links) ? $this->social_links : []),
            isFeatured: (bool) $this->is_featured,
            isActive: (bool) $this->is_active,
            sortOrder: (int) $this->sort_order,
            translations: $translations,
            skills: $skills,
            experiences: $experiences,
        );
    }
}
