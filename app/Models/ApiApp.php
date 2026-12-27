<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Symfony\Component\HttpFoundation\IpUtils;

class ApiApp extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_SUSPENDED = 'suspended';

    public const AVAILABLE_SCOPES = ['resolve', 'stream', 'download'];

    protected $fillable = [
        'user_id',
        'name',
        'slug',
        'description',
        'status',
        'scopes',
        'allowed_ips',
        'allowed_origins',
        'rate_limit_per_minute',
        'daily_quota',
        'requests_today',
        'quota_date',
        'total_requests',
        'review_note',
        'approved_at',
        'approved_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scopes' => 'array',
            'allowed_ips' => 'array',
            'allowed_origins' => 'array',
            'quota_date' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * @return HasMany<ApiToken, $this>
     */
    public function tokens(): HasMany
    {
        return $this->hasMany(ApiToken::class);
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function hasScope(string $scope): bool
    {
        $scopes = is_array($this->scopes) ? $this->scopes : [];

        return in_array('*', $scopes, true) || in_array($scope, $scopes, true);
    }

    public function allowsIp(?string $ip): bool
    {
        $allowed = is_array($this->allowed_ips) ? array_values(array_filter($this->allowed_ips)) : [];
        if ($allowed === []) {
            return true;
        }

        if ($ip === null || $ip === '') {
            return false;
        }

        return IpUtils::checkIp($ip, $allowed);
    }

    public function allowsOrigin(?string $origin): bool
    {
        $allowed = is_array($this->allowed_origins) ? array_values(array_filter($this->allowed_origins)) : [];
        if ($allowed === []) {
            return true;
        }

        if ($origin === null || trim($origin) === '') {
            return false;
        }

        $normalizedOrigin = rtrim(strtolower(trim($origin)), '/');
        foreach ($allowed as $candidate) {
            if (rtrim(strtolower(trim((string) $candidate)), '/') === $normalizedOrigin) {
                return true;
            }
        }

        return false;
    }

    /**
     * Reset daily counter if the date rolled over, check quota, and increment usage.
     */
    public function consumeQuota(): bool
    {
        $today = now()->toDateString();
        $currentDate = $this->quota_date?->toDateString();

        if ($currentDate !== $today) {
            $this->requests_today = 0;
            $this->quota_date = $today;
        }

        if ($this->daily_quota > 0 && $this->requests_today >= $this->daily_quota) {
            $this->save();

            return false;
        }

        $this->requests_today++;
        $this->total_requests++;
        $this->save();

        return true;
    }
}
