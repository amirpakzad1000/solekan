<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Persistence\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Traits\HasRoles;
use Studiobarg\User\Domain\Ports\UserNotificationPortInterface;

class UserModel extends Authenticatable implements MustVerifyEmail, HasMedia
{
    use HasFactory, Notifiable, HasRoles, InteractsWithMedia, HasUuids;

    protected string $guard_name = 'web';

    protected $table = 'users';

    protected $keyType = 'string';
    public $incrementing = false;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';
    public const STATUS_BAN = 'ban';

    /** @var array<int, string> */
    public static array $statuses = [
        self::STATUS_ACTIVE,
        self::STATUS_INACTIVE,
        self::STATUS_BAN,
    ];

    /**
     * Strictly identity-core mass-assignable attributes.
     * Privileged fields (status, otp_code, otp_expires_at, mobile_verified_at, email_verified_at)
     * are excluded from mass assignment to prevent privilege escalation.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'first_name',
        'last_name',
        'username',
        'email',
        'password',
        'mobile',
        'bio',
        'website',
        'telegram',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'otp_code',
    ];

    protected $casts = [
        'email_verified_at'  => 'datetime',
        'mobile_verified_at' => 'datetime',
        'otp_expires_at'     => 'datetime',
    ];

    protected static function newFactory()
    {
        return \Studiobarg\User\Infrastructure\Database\Factories\UserFactory::new();
    }

    public function sendEmailVerificationNotification(): void
    {
        if (function_exists('app') && app()->bound(UserNotificationPortInterface::class)) {
            app(UserNotificationPortInterface::class)->sendEmailVerification($this);

            return;
        }

        $this->notify(new \Illuminate\Auth\Notifications\VerifyEmail());
    }

    public function sendResetPasswordRequestNotification(?string $token = null): void
    {
        if (function_exists('app') && app()->bound(UserNotificationPortInterface::class)) {
            app(UserNotificationPortInterface::class)->sendPasswordResetNotification($this, $token);

            return;
        }

        if ($token !== null) {
            $this->notify(new \Illuminate\Auth\Notifications\ResetPassword($token));
        }
    }

    public function registerMediaCollections(): void
    {
        $disk = (string) config('media.disk', config('media-library.disk_name', 'public'));
        $this->addMediaCollection('avatar')->useDisk($disk);
        $this->addMediaCollection('documents')->useDisk($disk);
        $this->addMediaCollection('default')->useDisk($disk);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        if ($media !== null && !str_starts_with((string) $media->mime_type, 'image/')) {
            return;
        }

        $this->addMediaConversion('thumb')
            ->width(150)
            ->height(150)
            ->format('webp')
            ->quality(75)
            ->nonQueued();

        $this->addMediaConversion('preview')
            ->width(600)
            ->height(600)
            ->format('webp')
            ->quality(80)
            ->nonQueued();
    }

    public function getAvatarUrlAttribute(): ?string
    {
        $media = $this->getFirstMedia('avatar');

        return $media ? $media->getUrl() : null;
    }

    public function getAvatarThumbUrlAttribute(): ?string
    {
        $media = $this->getFirstMedia('avatar');

        return $media ? $media->getUrl('thumb') : null;
    }

    public function getFullNameAttribute(): string
    {
        if ($this->first_name && $this->last_name) {
            return $this->first_name . ' ' . $this->last_name;
        }

        return $this->name ?? '';
    }

    public function otpLogs(): HasMany
    {
        return $this->hasMany(OtpLog::class);
    }

    public function scopeByMobile($query, string $mobile)
    {
        $normalized = ltrim($mobile, '0');

        return $query->where(function ($q) use ($mobile, $normalized) {
            $q->where('mobile', $mobile)
                ->orWhere('mobile', $normalized)
                ->orWhere('mobile', '0' . $normalized);
        });
    }

    public function scopeByUsername($query, string $username)
    {
        return $query->where('username', $username);
    }

    public function scopeByEmailOrMobileOrUsername($query, string $identifier)
    {
        return $query->where(function ($q) use ($identifier) {
            $q->where('email', $identifier)
                ->orWhere('mobile', $identifier)
                ->orWhere('username', $identifier);
        });
    }

    public function scopeWithVerifiedMobile($query)
    {
        return $query->whereNotNull('mobile_verified_at');
    }

    public function isMobileVerified(): bool
    {
        return $this->mobile_verified_at !== null;
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function getIsActiveAttribute(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function setIsActiveAttribute($value): void
    {
        $this->attributes['status'] = $value ? self::STATUS_ACTIVE : self::STATUS_INACTIVE;
    }

    public function hasValidOtp(): bool
    {
        if (!$this->otp_code || !$this->otp_expires_at) {
            return false;
        }

        return $this->otp_expires_at->isFuture();
    }
}
