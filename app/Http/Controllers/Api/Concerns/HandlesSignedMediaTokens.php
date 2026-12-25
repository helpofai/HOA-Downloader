<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Models\MediaActivity;
use App\Services\StreamProxyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

trait HandlesSignedMediaTokens
{
    private function mintSignedMediaToken(string $cachePrefix, array $payload): string
    {
        $id = Str::random(24);
        Cache::put($cachePrefix.$id, $payload, 3600);

        $sig = hash_hmac('sha256', $id, (string) config('app.key'));

        return "{$id}.{$sig}";
    }

    private function proxySignedMediaToken(
        Request $request,
        string $cachePrefix,
        StreamProxyService $streamProxy,
        bool $asAttachment,
        string $defaultReferer = 'https://www.google.com/',
    ): Response {
        $token = $request->query('token');
        if (! is_string($token) || ! str_contains($token, '.')) {
            return response()->json(['success' => false, 'error' => 'Invalid media token.'], 403);
        }

        [$id, $sig] = explode('.', trim($token), 2);
        $expected = hash_hmac('sha256', $id, (string) config('app.key'));
        if (! hash_equals($expected, $sig)) {
            return response()->json(['success' => false, 'error' => 'Invalid media token signature.'], 403);
        }

        $payload = Cache::get($cachePrefix.$id);
        if (! is_array($payload) || empty($payload['url'])) {
            return response()->json(['success' => false, 'error' => 'Media token expired. Re-resolve the link.'], 403);
        }

        if (! $request->isMethod('HEAD') && ! empty($payload['referer'])) {
            MediaActivity::recordSafe([
                'user_id' => $request->user()?->id ?? ($payload['user_id'] ?? null),
                'platform' => $payload['platform'] ?? 'terabox',
                'platform_label' => $payload['platform_label'] ?? 'Media',
                'action_type' => $asAttachment ? MediaActivity::ACTION_DOWNLOADED : MediaActivity::ACTION_PLAYED,
                'title' => $payload['title'] ?? $payload['filename'] ?? 'Media',
                'source_url' => (string) $payload['referer'],
                'thumbnail' => $payload['thumbnail'] ?? null,
                'quality' => $payload['quality'] ?? 'original',
                'format' => $payload['format'] ?? 'mp4',
                'size_formatted' => $payload['size_formatted'] ?? null,
            ]);
        }

        return $streamProxy->createStreamResponse(
            sourceUrl: (string) $payload['url'],
            filename: (string) ($payload['filename'] ?? 'media.mp4'),
            mimeType: (string) ($payload['mime_type'] ?? 'video/mp4'),
            headers: [
                'User-Agent' => (string) ($payload['user_agent'] ?? config('terabox.user_agent')),
                'Referer' => (string) ($payload['referer'] ?? $defaultReferer),
                'Accept' => '*/*',
            ],
            rangeHeader: $request->header('Range'),
            asAttachment: $asAttachment,
            headOnly: $request->isMethod('HEAD'),
            contentLength: isset($payload['size_bytes']) ? (int) $payload['size_bytes'] : null,
            forceRelay: ! empty($payload['force_relay']),
        );
    }

    private function extractRequestApiKey(Request $request): ?string
    {
        $key = $request->header('X-API-Key')
            ?: $request->bearerToken()
            ?: $request->query('api_key')
            ?: $request->query('key');

        return is_string($key) && $key !== '' ? $key : null;
    }
}
