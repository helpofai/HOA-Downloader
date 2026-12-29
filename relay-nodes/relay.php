<?php

declare(strict_types=1);

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

/**
 * HOA Downloader — Zero-Dependency Single-File PHP 8+ Multi-Region Relay
 * Upload to any shared hosting account in another region (e.g. US, SG, IN, DE).
 * Mirrors the exact JSON contract & SSRF protections of cloudflare-worker/relay.js.
 *
 * Configuration:
 *   Set environment variable HOA_RELAY_SECRET (recommended) OR replace RELAY_SECRET_FALLBACK below.
 *   Optional: HOA_RELAY_REGION (e.g. "US", "SG", "IN").
 */
const RELAY_SECRET_FALLBACK = ''; // Leave empty if using HOA_RELAY_SECRET env var
const MAX_REDIRECT_HOPS = 5;
const UPSTREAM_TIMEOUT_SEC = 25;

const ALLOWED_TARGET_SUFFIXES = [
    'terabox.com',
    'terabox.app',
    'terabox.club',
    'teraboxapp.com',
    'teraboxlink.com',
    'teraboxshare.com',
    'terasharelink.com',
    'terasharefile.com',
    'terafileshare.com',
    'terabox1.com',
    'terabox2.com',
    'teraboxcdn.com',
    'teraboxcdn.net',
    'terabox.fun',
    '1024terabox.com',
    '1024terabox.app',
    '1024tera.com',
    '4funbox.com',
    '4funbox.co',
    'mirrobox.com',
    'nephobox.com',
    'momerybox.com',
    'tibibox.com',
    'freeterabox.com',
    'gibibox.com',
    'box-links.com',
    'dubox.com',
    'duboxcdn.com',
    'baidupcs.com',
    'youtube.com',
    'youtube-nocookie.com',
    'youtu.be',
    'googlevideo.com',
    'ytimg.com',
    'instagram.com',
    'm.instagram.com',
    'instagr.am',
    'cdninstagram.com',
    'x.com',
    'mobile.x.com',
    'fxtwitter.com',
    'vxtwitter.com',
    'twitter.com',
    't.co',
    'twimg.com',
    'facebook.com',
    'fb.watch',
    'fb.com',
    'fbcdn.net',
    'fbsbx.com',
    'xhamster.com',
    'xhamster19.com',
    'xhamster18.com',
    'xhamster42.com',
    'xhamster43.com',
    'xhamster.desi',
    'xhamsterlive.com',
    'xh.video',
    'xhmediacdn.com',
    'xhcdn.com',
    'ahcdn.com',
    'xnxx.com',
    'xnxx2.com',
    'xnxx3.com',
    'xnxx.tv',
    'xnxx.health',
    'xnxx.es',
    'xnxx.dev',
    'xnxx.gold',
    'xnxx.club',
    'xnxx.place',
    'xnxx-cdn.com',
    'xvideos-cdn.com',
];

function respondJson(int $status, array $payload): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

function isAllowedTarget(string $url): bool
{
    $parts = parse_url($url);
    if (! is_array($parts)) {
        return false;
    }
    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    $host = strtolower((string) ($parts['host'] ?? ''));
    if ($host === '' || ! in_array($scheme, ['https', 'http'], true)) {
        return false;
    }

    foreach (ALLOWED_TARGET_SUFFIXES as $suffix) {
        if ($host === $suffix || str_ends_with($host, '.'.$suffix)) {
            return true;
        }
    }

    return (bool) preg_match('/^(?:[a-z0-9-]+\.)?xhamster\d*\.(?:com|desi|name|tv|pro)$/i', $host)
        || (bool) preg_match('/^(?:[a-z0-9-]+\.)?xnxx\d*\.(?:com|tv|health|es|dev|gold|club|place|net|org|xxx)$/i', $host);
}

function resolveRelativeUrl(string $base, string $location): string
{
    if (preg_match('#^https?://#i', $location)) {
        return $location;
    }
    $parts = parse_url($base);
    if (! is_array($parts) || empty($parts['host'])) {
        return $location;
    }
    $origin = strtolower((string) ($parts['scheme'] ?? 'https')).'://'.$parts['host'];
    if (! empty($parts['port'])) {
        $origin .= ':'.$parts['port'];
    }
    if (str_starts_with($location, '//')) {
        return strtolower((string) ($parts['scheme'] ?? 'https')).':'.$location;
    }
    if (str_starts_with($location, '/')) {
        return $origin.$location;
    }
    $dir = rtrim(dirname((string) ($parts['path'] ?? '/')), '/');

    return $origin.$dir.'/'.$location;
}

function sanitizeHeaders(mixed $raw): array
{
    if (! is_array($raw)) {
        return [];
    }
    $blocked = ['host', 'x-relay-secret', 'cf-connecting-ip', 'x-forwarded-for', 'content-length', 'connection', 'transfer-encoding'];
    $out = [];
    foreach ($raw as $k => $v) {
        $key = (string) $k;
        if (! in_array(strtolower($key), $blocked, true) && is_scalar($v)) {
            $out[] = $key.': '.str_replace(["\r", "\n"], '', (string) $v);
        }
    }

    return $out;
}

$region = strtoupper(trim((string) (getenv('HOA_RELAY_REGION') ?: 'PHP')));
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    respondJson(200, [
        'ok' => true,
        'service' => 'hoa-php-relay',
        'region' => $region,
        'allowlist_count' => count(ALLOWED_TARGET_SUFFIXES),
    ]);
}

$expectedSecret = trim((string) (getenv('HOA_RELAY_SECRET') ?: RELAY_SECRET_FALLBACK));
$providedSecret = trim((string) ($_SERVER['HTTP_X_RELAY_SECRET'] ?? ''));
if ($expectedSecret !== '' && ! hash_equals($expectedSecret, $providedSecret)) {
    respondJson(401, ['error' => 'Unauthorized relay request']);
}

$rawBody = file_get_contents('php://input', false, null, 0, 1024 * 1024);
$payload = json_decode($rawBody ?: '', true);
if (! is_array($payload)) {
    respondJson(400, ['error' => 'Invalid JSON body']);
}

$targetUrl = trim((string) ($payload['url'] ?? ''));
if (! isAllowedTarget($targetUrl)) {
    $badHost = (string) (parse_url($targetUrl, PHP_URL_HOST) ?: 'invalid-url');
    respondJson(403, ['error' => 'Target host is not in HOA Downloader allowlist: '.$badHost]);
}

if (! function_exists('curl_init')) {
    respondJson(500, ['error' => 'PHP cURL extension is required.']);
}

$method = strtoupper((string) ($payload['method'] ?? 'GET'));
if (! in_array($method, ['GET', 'POST', 'HEAD'], true)) {
    $method = 'GET';
}
$headers = sanitizeHeaders($payload['headers'] ?? []);
$body = $method === 'POST' ? (string) ($payload['body'] ?? '') : null;
$isStream = ($payload['stream'] ?? false) === true;

// Raw binary passthrough mode (preserves Range, HTTP 206 Partial Content, Content-Range)
if ($isStream) {
    if (function_exists('set_time_limit')) {
        @set_time_limit(0);
    }
    $streamHeadersSent = false;
    $streamStatus = 200;
    $streamRespHeaders = [];
    $ch = curl_init($targetUrl);
    $streamOpts = [
        CURLOPT_RETURNTRANSFER => false,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => MAX_REDIRECT_HOPS,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_NOBODY => $method === 'HEAD',
        CURLOPT_HEADERFUNCTION => static function ($ch, string $line) use (&$streamStatus, &$streamRespHeaders): int {
            $len = strlen($line);
            $trimmed = trim($line);
            if (str_starts_with(strtoupper($trimmed), 'HTTP/')) {
                $parts = explode(' ', $trimmed, 3);
                if (isset($parts[1]) && is_numeric($parts[1])) {
                    $streamStatus = (int) $parts[1];
                }
                $streamRespHeaders = [];

                return $len;
            }
            $parts = explode(':', $line, 2);
            if (count($parts) === 2) {
                $k = strtolower(trim($parts[0]));
                if (! in_array($k, ['content-encoding', 'transfer-encoding', 'connection'], true)) {
                    $streamRespHeaders[$k] = trim($parts[1]);
                }
            }

            return $len;
        },
        CURLOPT_WRITEFUNCTION => static function ($ch, string $chunk) use (&$streamHeadersSent, &$streamStatus, &$streamRespHeaders): int {
            if (! $streamHeadersSent) {
                $streamHeadersSent = true;
                header("HTTP/1.1 {$streamStatus}", true, $streamStatus);
                http_response_code($streamStatus);
                header('X-Relay-Upstream-Status: '.$streamStatus);
                foreach ($streamRespHeaders as $hk => $hv) {
                    header($hk.': '.$hv);
                }
            }
            echo $chunk;
            if (function_exists('flush')) {
                flush();
            }

            return strlen($chunk);
        },
    ];
    if (defined('CURLOPT_IPRESOLVE') && defined('CURL_IPRESOLVE_WHATEVER')) {
        $streamOpts[CURLOPT_IPRESOLVE] = CURL_IPRESOLVE_WHATEVER;
    }
    curl_setopt_array($ch, $streamOpts);
    curl_exec($ch);
    $streamErr = curl_error($ch);
    curl_close($ch);
    if (! $streamHeadersSent) {
        $finalStatus = $streamErr !== '' ? 502 : $streamStatus;
        header("HTTP/1.1 {$finalStatus}", true, $finalStatus);
        http_response_code($finalStatus);
        header('X-Relay-Upstream-Status: '.$finalStatus);
        foreach ($streamRespHeaders as $hk => $hv) {
            header($hk.': '.$hv);
        }
        if ($streamErr !== '') {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Relay stream failed: '.$streamErr]);
        }
    }
    exit;
}

$currentUrl = $targetUrl;
$status = 0;
$respHeaders = [];
$respBody = '';

for ($hop = 0; $hop <= MAX_REDIRECT_HOPS; $hop++) {
    $respHeaders = [];
    $setCookies = [];
    $location = null;

    $ch = curl_init($currentUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => UPSTREAM_TIMEOUT_SEC,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_IPRESOLVE => defined('CURL_IPRESOLVE_WHATEVER') ? CURL_IPRESOLVE_WHATEVER : CURL_IPRESOLVE_V4,
        CURLOPT_HEADERFUNCTION => static function ($ch, string $line) use (&$respHeaders, &$setCookies, &$location): int {
            $len = strlen($line);
            $parts = explode(':', $line, 2);
            if (count($parts) === 2) {
                $k = strtolower(trim($parts[0]));
                $v = trim($parts[1]);
                if ($k === 'location') {
                    $location = $v;
                }
                if ($k === 'set-cookie') {
                    $setCookies[] = $v;
                } elseif (! in_array($k, ['content-encoding', 'content-length', 'transfer-encoding'], true)) {
                    $respHeaders[$k] = $v;
                }
            }

            return $len;
        },
    ]);

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body ?? '');
    } elseif ($method === 'HEAD') {
        curl_setopt($ch, CURLOPT_NOBODY, true);
    }

    $result = curl_exec($ch);
    $err = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($result === false) {
        respondJson(502, [
            'status' => 502,
            'headers' => ['content-type' => 'application/json'],
            'body' => json_encode(['error' => 'Relay fetch failed: '.$err]),
        ]);
    }

    $respBody = $method === 'HEAD' ? '' : (string) $result;
    if ($setCookies !== []) {
        $respHeaders['set-cookie'] = $setCookies;
    }

    if (in_array($status, [301, 302, 303, 307, 308], true) && $location !== null && $hop < MAX_REDIRECT_HOPS) {
        $nextUrl = resolveRelativeUrl($currentUrl, $location);
        if (! isAllowedTarget($nextUrl)) {
            respondJson(502, [
                'status' => 502,
                'headers' => ['content-type' => 'application/json'],
                'body' => json_encode(['error' => 'Redirect target blocked by allowlist.']),
            ]);
        }
        if ($status === 303 || (in_array($status, [301, 302], true) && $method === 'POST')) {
            $method = 'GET';
            $body = null;
        }
        $currentUrl = $nextUrl;

        continue;
    }

    break;
}

respondJson(200, [
    'status' => $status,
    'headers' => $respHeaders,
    'body' => $respBody,
]);
