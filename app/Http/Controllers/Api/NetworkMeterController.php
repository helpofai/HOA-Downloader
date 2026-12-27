<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Built-in Network Speed Meter API endpoints.
 *
 * Purpose:
 *   Powers the header Net Speed Meter popover's on-demand ping (RTT) and
 *   download throughput test with zero third-party APIs and zero disk I/O.
 *
 * Security / Key Invariants:
 *   - Strictly rate-limited (`throttle:60,1` ping, `throttle:20,1` probe).
 *   - Payload size is strictly clamped between 64 KB and 1 MB.
 *   - Sends `Cache-Control: no-store` and pseudo-random non-compressible bytes
 *     so browser/CDN gzip/brotli compression never inflates reported speeds.
 */
class NetworkMeterController extends Controller
{
    private const MIN_BYTES = 65536;    // 64 KB

    private const MAX_BYTES = 1048576;  // 1 MB

    private const DEFAULT_BYTES = 524288; // 512 KB

    public function ping(): JsonResponse
    {
        return response()
            ->json([
                'ok' => true,
                'ts' => (int) round(microtime(true) * 1000),
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    public function probe(Request $request): Response
    {
        $requested = (int) $request->query('bytes', self::DEFAULT_BYTES);
        $bytes = max(self::MIN_BYTES, min(self::MAX_BYTES, $requested));

        // Repeat a 16 KB pseudo-random block so gzip/brotli cannot compress it away
        // while staying ultra-fast and memory-safe on shared hosting.
        $chunk = random_bytes(16384);
        $remaining = $bytes;

        return response()->stream(function () use ($chunk, &$remaining): void {
            while ($remaining > 0) {
                $len = min(strlen($chunk), $remaining);
                echo $len === strlen($chunk) ? $chunk : substr($chunk, 0, $len);
                $remaining -= $len;
                @flush();
            }
        }, 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Length' => (string) $bytes,
            'Content-Encoding' => 'identity',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
