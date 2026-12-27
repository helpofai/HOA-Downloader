<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SubmittedCookieService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Public opt-in endpoint for submitting a platform cookie to the matching Admin review queue.
 */
class SubmittedCookieController extends Controller
{
    public function __construct(
        private SubmittedCookieService $submittedCookies,
    ) {}

    public function submit(Request $request): JsonResponse
    {
        if (! config('terabox.allow_custom_cookie', true)) {
            return response()->json([
                'success' => false,
                'error' => 'Custom cookie submission is currently disabled by the administrator.',
            ], 403);
        }

        $validated = $request->validate([
            'platform' => ['nullable', 'string', Rule::in(array_merge(['auto'], SubmittedCookieService::SUPPORTED_PLATFORMS))],
            'cookie' => ['required', 'string', 'min:8', 'max:4096'],
            'url' => ['nullable', 'string', 'max:2048'],
        ]);

        $platform = strtolower(trim((string) ($validated['platform'] ?? 'auto')));
        if ($platform === 'auto') {
            $platform = $this->detectPlatformFromUrl((string) ($validated['url'] ?? ''));
        }

        $result = $this->submittedCookies->submit(
            rawCookie: (string) $validated['cookie'],
            user: $request->user(),
            ip: $request->ip(),
            platform: $platform,
        );

        $label = SubmittedCookieService::platformLabel($result['platform']);
        $message = $result['duplicate']
            ? "{$label} cookie ({$result['masked']}) was already queued — updated usage count in Admin (#{$result['admin_tab']})."
            : "{$label} cookie ({$result['masked']}) sent to Admin for verification (#{$result['admin_tab']}).";

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $result,
        ]);
    }

    private function detectPlatformFromUrl(string $url): string
    {
        $lower = strtolower($url);
        if (str_contains($lower, 'facebook.com') || str_contains($lower, 'fb.watch') || str_contains($lower, 'fb.com')) {
            return 'facebook';
        }
        if (preg_match('/(?:xhamster\d*\.(?:com|desi|name|tv|pro)|xh\.video)/i', $lower)) {
            return 'xhamster';
        }
        if (str_contains($lower, 'youtube.com') || str_contains($lower, 'youtu.be') || str_contains($lower, 'youtube-nocookie.com')) {
            return 'youtube';
        }
        if (str_contains($lower, 'instagram.com') || str_contains($lower, 'instagr.am')) {
            return 'instagram';
        }
        if (str_contains($lower, 'tiktok.com')) {
            return 'tiktok';
        }
        if (str_contains($lower, 'twitter.com') || str_contains($lower, 'x.com')) {
            return 'twitter';
        }

        return 'terabox';
    }
}
