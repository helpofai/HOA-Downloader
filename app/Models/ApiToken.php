<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ApiToken extends Model
{
    protected $fillable = [
        'api_app_id',
        'name',
        'key_prefix',
        'key_hash',
        'scopes',
        'last_used_at',
        'last_used_ip',
        'request_count',
        'expires_at',
        'revoked_at',
    ];

    protected $hidden = [
        'key_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scopes' => 'array',
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ApiApp, $this>
     */
    public function app(): BelongsTo
    {
        return $this->belongsTo(ApiApp::class, 'api_app_id');
    }

    public static function generateRawToken(): string
    {
        return 'hoa_live_'.Str::random(40);
    }

    public static function hashToken(string $rawToken): string
    {
        return hash('sha256', $rawToken);
    }

    public static function extractPrefix(string $rawToken): string
    {
        return substr($rawToken, 0, 14);
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isActive(): bool
    {
        return ! $this->isRevoked() && ! $this->isExpired();
    }

    public function hasScope(string $scope): bool
    {
        $tokenScopes = is_array($this->scopes) ? $this->scopes : null;
        if ($tokenScopes === null || $tokenScopes === []) {
            return $this->app->hasScope($scope);
        }

        return (in_array('*', $tokenScopes, true) || in_array($scope, $tokenScopes, true))
            && $this->app->hasScope($scope);
    }
}
