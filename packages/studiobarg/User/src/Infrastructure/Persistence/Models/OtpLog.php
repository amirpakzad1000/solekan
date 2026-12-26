<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * OTP Log Model
 * 
 * Stores OTP activity for audit and history purposes.
 */
class OtpLog extends Model
{
    use HasFactory, HasUlids;

    protected $table = 'otp_logs';

    protected $keyType = 'string';
    public $incrementing = false;

    public const TYPE_LOGIN = 'login';
    public const TYPE_REGISTER = 'register';
    public const TYPE_RESET_PASSWORD = 'reset_password';

    public const STATUS_SENT = 'sent';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'user_id',
        'identifier',
        'mobile',
        'otp_code',
        'type',
        'status',
        'ip_address',
        'user_agent',
        'expires_at',
        'verified_at',
    ];

    public function getMobileAttribute(): ?string
    {
        return $this->attributes['identifier'] ?? null;
    }

    public function setMobileAttribute(?string $value): void
    {
        $this->attributes['identifier'] = $value;
        $this->attributes['mobile'] = $value;
    }

    protected $casts = [
        'expires_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    /**
     * Get the user that owns this OTP log.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope: Filter by type
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope: Filter by status
     */
    public function scopeOfStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope: Filter by mobile
     */
    public function scopeForMobile($query, string $mobile)
    {
        $normalized = ltrim($mobile, '0');
        return $query->where(function ($q) use ($mobile, $normalized) {
            $q->where('identifier', $mobile)
              ->orWhere('identifier', $normalized)
              ->orWhere('identifier', '0' . $normalized);
        });
    }

    /**
     * Mark as verified
     */
    public function markAsVerified(): void
    {
        $this->update([
            'status' => self::STATUS_VERIFIED,
            'verified_at' => now(),
        ]);
    }

    /**
     * Mark as expired
     */
    public function markAsExpired(): void
    {
        $this->update([
            'status' => self::STATUS_EXPIRED,
        ]);
    }

    /**
     * Mark as failed
     */
    public function markAsFailed(): void
    {
        $this->update([
            'status' => self::STATUS_FAILED,
        ]);
    }

    /**
     * Check if OTP is expired
     */
    public function isExpired(): bool
    {
        return $this->expires_at < now();
    }
}

