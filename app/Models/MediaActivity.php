<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MediaActivity extends Model
{
    public const ACTION_RESOLVED = 'resolved';

    public const ACTION_PLAYED = 'played';

    public const ACTION_DOWNLOADED = 'downloaded';

    protected $fillable = [
        'user_id',
        'platform',
        'platform_label',
        'action_type',
        'title',
        'source_url',
        'thumbnail',
        'quality',
        'format',
        'size_formatted',
        'duration_formatted',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Record a media activity safely (never throws if migrations haven't run).
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function recordSafe(array $attributes): void
    {
        try {
            $url = substr((string) ($attributes['source_url'] ?? ''), 0, 1024);
            $action = (string) ($attributes['action_type'] ?? self::ACTION_RESOLVED);
            $userId = isset($attributes['user_id']) && is_numeric($attributes['user_id'])
                ? (int) $attributes['user_id']
                : null;

            if ($url === '') {
                return;
            }

            $query = static::query()
                ->where('action_type', $action)
                ->where('source_url', $url)
                ->where('updated_at', '>=', now()->subMinutes(10));

            if ($userId !== null) {
                $query->where('user_id', $userId);
            } else {
                $query->whereNull('user_id');
            }

            $existing = $query->first();

            if ($existing !== null) {
                $existing->update([
                    'title' => substr((string) ($attributes['title'] ?? $existing->title), 0, 255),
                    'thumbnail' => isset($attributes['thumbnail']) ? substr((string) $attributes['thumbnail'], 0, 1024) : $existing->thumbnail,
                    'quality' => $attributes['quality'] ?? $existing->quality,
                    'format' => $attributes['format'] ?? $existing->format,
                    'size_formatted' => $attributes['size_formatted'] ?? $existing->size_formatted,
                    'duration_formatted' => $attributes['duration_formatted'] ?? $existing->duration_formatted,
                    'updated_at' => now(),
                ]);

                return;
            }

            static::query()->create([
                'user_id' => $userId,
                'platform' => substr((string) ($attributes['platform'] ?? 'terabox'), 0, 32),
                'platform_label' => substr((string) ($attributes['platform_label'] ?? 'TeraBox'), 0, 64),
                'action_type' => substr($action, 0, 24),
                'title' => substr((string) ($attributes['title'] ?? 'Untitled Video'), 0, 255),
                'source_url' => $url,
                'thumbnail' => isset($attributes['thumbnail']) ? substr((string) $attributes['thumbnail'], 0, 1024) : null,
                'quality' => isset($attributes['quality']) ? substr((string) $attributes['quality'], 0, 40) : null,
                'format' => isset($attributes['format']) ? substr((string) $attributes['format'], 0, 24) : null,
                'size_formatted' => isset($attributes['size_formatted']) ? substr((string) $attributes['size_formatted'], 0, 40) : null,
                'duration_formatted' => isset($attributes['duration_formatted']) ? substr((string) $attributes['duration_formatted'], 0, 32) : null,
            ]);
        } catch (\Throwable) {
            // Gracefully ignore if table is unavailable.
        }
    }

    /**
     * Build summary for recently played, recently downloaded, and recently used platforms.
     * Scoped to the logged-in user when $userId is given, or guest-only records when null.
     *
     * @return array{
     *     recent_played: list<array<string, mixed>>,
     *     recent_downloaded: list<array<string, mixed>>,
     *     platforms: list<array{platform: string, platform_label: string, video_count: int, recent_videos: list<array<string, mixed>>}>
     * }
     */
    public static function buildDashboardSummary(?int $userId = null): array
    {
        try {
            $scope = static function ($query) use ($userId) {
                return $userId !== null
                    ? $query->where('user_id', $userId)
                    : $query->whereNull('user_id');
            };

            $played = $scope(static::query()->where('action_type', self::ACTION_PLAYED))
                ->latest('updated_at')
                ->limit(10)
                ->get()
                ->map(static fn (self $item): array => $item->toSummaryArray())
                ->values()
                ->all();

            $downloaded = $scope(static::query()->where('action_type', self::ACTION_DOWNLOADED))
                ->latest('updated_at')
                ->limit(10)
                ->get()
                ->map(static fn (self $item): array => $item->toSummaryArray())
                ->values()
                ->all();

            $allRecent = $scope(static::query())
                ->latest('updated_at')
                ->limit(250)
                ->get();

            $byPlatform = [];
            foreach ($allRecent as $row) {
                $p = $row->platform;
                if (! isset($byPlatform[$p])) {
                    $byPlatform[$p] = [
                        'platform' => $p,
                        'platform_label' => $row->platform_label,
                        'unique_urls' => [],
                        'recent_videos' => [],
                    ];
                }

                if (! isset($byPlatform[$p]['unique_urls'][$row->source_url])) {
                    $byPlatform[$p]['unique_urls'][$row->source_url] = true;
                    if (count($byPlatform[$p]['recent_videos']) < 12) {
                        $byPlatform[$p]['recent_videos'][] = $row->toSummaryArray();
                    }
                }
            }

            $platforms = [];
            foreach ($byPlatform as $entry) {
                $platforms[] = [
                    'platform' => $entry['platform'],
                    'platform_label' => $entry['platform_label'],
                    'video_count' => count($entry['unique_urls']),
                    'recent_videos' => $entry['recent_videos'],
                ];
            }

            usort($platforms, static fn (array $a, array $b): int => $b['video_count'] <=> $a['video_count']);

            return [
                'recent_played' => $played,
                'recent_downloaded' => $downloaded,
                'platforms' => $platforms,
            ];
        } catch (\Throwable) {
            return [
                'recent_played' => [],
                'recent_downloaded' => [],
                'platforms' => [],
            ];
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toSummaryArray(): array
    {
        return [
            'id' => $this->id,
            'platform' => $this->platform,
            'platform_label' => $this->platform_label,
            'action_type' => $this->action_type,
            'title' => $this->title,
            'source_url' => $this->source_url,
            'thumbnail' => $this->thumbnail,
            'quality' => $this->quality,
            'format' => $this->format,
            'size_formatted' => $this->size_formatted,
            'duration_formatted' => $this->duration_formatted,
            'when' => $this->updated_at?->diffForHumans() ?? 'just now',
        ];
    }
}
