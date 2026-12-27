<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\Terabox;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class TeraboxDlinkResolver
{
    private const CAPTCHA_ERRNOS = [400210, 460020, 460030, 4000020, 400310];

    public function __construct(
        private TeraboxHttpClient $http,
        private TeraboxHtmlParser $parser,
    ) {}

    /**
     * Request direct dlinks via /share/download when /share/list omits them.
     *
     * @param  list<string>  $fsIds
     * @param  array<string, mixed>  $tokens
     * @return array<string, string>
     */
    public function fetchDlinksBatch(
        string $origin,
        string $incomingOrigin,
        string $cookie,
        string $referer,
        string $shareId,
        string $uk,
        string $sign,
        int $timestamp,
        array $fsIds,
        array $tokens,
        int &$budget,
    ): array {
        $effectiveCookie = $this->http->withUnlockCookie($cookie, (string) ($tokens['randsk'] ?? ''));
        $extraJson = ! empty($tokens['randsk']) ? json_encode(['sekey' => (string) $tokens['randsk']]) : null;
        $fidList = '['.implode(',', $fsIds).']';

        foreach ($this->http->candidateOrigins($origin, $incomingOrigin) as $candidateOrigin) {
            foreach (['POST', 'GET'] as $method) {
                if ($budget <= 0) {
                    break 2;
                }
                $this->http->consumeBudget($budget);

                try {
                    if ($method === 'POST') {
                        $query = http_build_query(array_filter([
                            'app_id' => '250528',
                            'web' => '1',
                            'channel' => 'dubox',
                            'clienttype' => '0',
                            'sign' => $sign,
                            'timestamp' => (string) $timestamp,
                            'jsToken' => $tokens['js_token'] ?? '',
                        ]));
                        $form = array_filter([
                            'encrypt' => '0',
                            'product' => 'share',
                            'uk' => $uk,
                            'primaryid' => $shareId,
                            'fid_list' => $fidList,
                            'type' => 'nolimit',
                            'extra' => $extraJson,
                        ], static fn (mixed $v): bool => $v !== null && $v !== '');
                        $response = $this->http->upstreamPostForm("{$candidateOrigin}/share/download?{$query}", $form, $effectiveCookie, $referer);
                    } else {
                        $response = $this->http->upstreamGet("{$candidateOrigin}/share/download", array_filter([
                            'app_id' => '250528',
                            'web' => '1',
                            'channel' => 'dubox',
                            'clienttype' => '0',
                            'jsToken' => $tokens['js_token'] ?? '',
                            'dp-logid' => $tokens['dp_logid'] ?? '',
                            'shareid' => $shareId,
                            'uk' => $uk,
                            'sign' => $sign,
                            'timestamp' => (string) $timestamp,
                            'primaryid' => $shareId,
                            'fid_list' => $fidList,
                            'nozip' => '0',
                            'encrypt' => '0',
                            'product' => 'share',
                            'extra' => $extraJson,
                        ], static fn (mixed $v): bool => $v !== null && $v !== ''), $effectiveCookie, $referer);
                    }
                } catch (\Throwable) {
                    continue;
                }

                $json = $response->json();
                if (! is_array($json)) {
                    continue;
                }
                $dlErrno = (int) ($json['errno'] ?? -1);
                if ($dlErrno !== 0) {
                    if (in_array($dlErrno, self::CAPTCHA_ERRNOS, true)) {
                        break 2;
                    }

                    continue;
                }

                $map = $this->extractDlinksFromDownloadJson($json, $fsIds);
                if ($map !== []) {
                    return $map;
                }
            }
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $json
     * @param  list<string>  $fsIds
     * @return array<string, string>
     */
    public function extractDlinksFromDownloadJson(array $json, array $fsIds): array
    {
        if (isset($json['dlink']) && is_string($json['dlink']) && $json['dlink'] !== '' && isset($fsIds[0])) {
            return [$fsIds[0] => $json['dlink']];
        }

        $map = [];
        $list = $json['list'] ?? $json['info'] ?? (is_array($json['dlink'] ?? null) ? $json['dlink'] : []);
        if (is_array($list)) {
            foreach ($list as $idx => $entry) {
                if (! is_array($entry) || empty($entry['dlink'])) {
                    continue;
                }
                $key = ! empty($entry['fs_id']) ? (string) $entry['fs_id'] : ($fsIds[$idx] ?? null);
                if ($key !== null) {
                    $map[$key] = (string) $entry['dlink'];
                }
            }
        }

        return $map;
    }

    /**
     * Save share files temporarily into the authenticated account drive, read real dlinks via
     * /api/filemetas?dlink=1, and schedule automatic deferred cleanup after downloads complete.
     *
     * @param  list<array<string, mixed>>  $rawList
     * @param  list<string>  $fsIds
     * @param  array<string, mixed>  $tokens
     * @return array<string, string>
     */
    public function fetchDlinksViaTransferFallback(
        string $incomingOrigin,
        string $cookie,
        string $referer,
        string $shareId,
        string $uk,
        array $rawList,
        array $fsIds,
        array $tokens,
        int &$budget,
    ): array {
        $this->cleanupExpiredTempFolders($budget);

        $nameToFsId = [];
        foreach ($rawList as $item) {
            if (is_array($item) && ! empty($item['fs_id'])) {
                $fname = (string) ($item['server_filename'] ?? $item['filename'] ?? '');
                if ($fname !== '') {
                    $nameToFsId[$fname] = (string) $item['fs_id'];
                }
            }
        }

        foreach ($this->http->candidateOrigins('https://dm.1024terabox.com', $incomingOrigin) as $origin) {
            if ($budget <= 3) {
                break;
            }
            $this->http->consumeBudget($budget);

            try {
                $mainResp = $this->http->upstreamGet("{$origin}/main", [], $cookie, "{$origin}/");
            } catch (\Throwable $e) {
                Log::warning('TeraBox transfer fallback /main failed', [
                    'origin' => $origin,
                    'error' => $e->getMessage(),
                ]);

                continue;
            }

            $mainTokens = $this->parser->extractTokensFromHtml($mainResp->body());
            $bdstoken = (string) ($mainTokens['bdstoken'] ?? $tokens['bdstoken'] ?? '');
            $jsToken = (string) ($mainTokens['js_token'] ?? $tokens['js_token'] ?? '');
            if ($bdstoken === '') {
                Log::warning('TeraBox transfer fallback missing bdstoken', [
                    'origin' => $origin,
                    'http_status' => $mainResp->status(),
                    'body_len' => strlen($mainResp->body()),
                    'verify_challenge' => $this->parser->looksLikeVerifyChallenge($mainResp->body()),
                    'relay' => $this->http->shouldUseCloudflareRelay(),
                ]);

                continue;
            }

            $tmpDir = '/.__tmp_dl_'.bin2hex(random_bytes(4));
            $created = false;
            $succeeded = false;

            try {
                $this->http->consumeBudget($budget);
                $mkdirResp = $this->http->upstreamPostForm(
                    "{$origin}/api/create?".http_build_query([
                        'a' => 'commit',
                        'channel' => 'dubox',
                        'web' => '1',
                        'app_id' => '250528',
                        'clienttype' => '0',
                        'bdstoken' => $bdstoken,
                    ]),
                    [
                        'path' => $tmpDir,
                        'isdir' => '1',
                        'block_list' => '[]',
                    ],
                    $cookie,
                    "{$origin}/main"
                );
                $mkdirJson = $mkdirResp->json();
                if (! is_array($mkdirJson) || (int) ($mkdirJson['errno'] ?? -1) !== 0) {
                    Log::warning('TeraBox transfer fallback /api/create failed', [
                        'origin' => $origin,
                        'http_status' => $mkdirResp->status(),
                        'errno' => is_array($mkdirJson) ? ($mkdirJson['errno'] ?? null) : null,
                    ]);

                    continue;
                }
                $created = true;

                $this->http->consumeBudget($budget);
                $transferResp = $this->http->upstreamPostForm(
                    "{$origin}/share/transfer?".http_build_query(array_filter([
                        'shareid' => $shareId,
                        'from' => $uk,
                        'ondup' => 'newcopy',
                        'async' => '1',
                        'channel' => 'dubox',
                        'web' => '1',
                        'app_id' => '250528',
                        'clienttype' => '0',
                        'bdstoken' => $bdstoken,
                        'jsToken' => $jsToken,
                    ])),
                    [
                        'fsidlist' => '['.implode(',', $fsIds).']',
                        'path' => $tmpDir,
                        'sekey' => (string) ($tokens['randsk'] ?? ''),
                    ],
                    $cookie,
                    $referer
                );
                $trJson = $transferResp->json();
                if (! is_array($trJson) || (int) ($trJson['errno'] ?? -1) !== 0) {
                    Log::warning('TeraBox transfer fallback /share/transfer failed', [
                        'origin' => $origin,
                        'http_status' => $transferResp->status(),
                        'errno' => is_array($trJson) ? ($trJson['errno'] ?? null) : null,
                    ]);

                    continue;
                }

                $targetPaths = [];
                foreach (($trJson['extra']['list'] ?? []) as $moved) {
                    if (is_array($moved) && ! empty($moved['to'])) {
                        $targetPaths[] = (string) $moved['to'];
                    }
                }
                if ($targetPaths === [] && $budget > 0) {
                    $this->http->consumeBudget($budget);
                    $listResp = $this->http->upstreamGet("{$origin}/api/list", [
                        'app_id' => '250528',
                        'web' => '1',
                        'channel' => 'dubox',
                        'clienttype' => '0',
                        'dir' => $tmpDir,
                    ], $cookie, "{$origin}/main");
                    foreach (($listResp->json()['list'] ?? []) as $saved) {
                        if (is_array($saved) && ! empty($saved['path'])) {
                            $targetPaths[] = (string) $saved['path'];
                        }
                    }
                }
                if ($targetPaths === [] || $budget <= 0) {
                    Log::warning('TeraBox transfer fallback no target paths after transfer', [
                        'origin' => $origin,
                        'budget' => $budget,
                    ]);

                    continue;
                }

                $this->http->consumeBudget($budget);
                $metasResp = $this->http->upstreamGet("{$origin}/api/filemetas", [
                    'app_id' => '250528',
                    'web' => '1',
                    'channel' => 'dubox',
                    'clienttype' => '0',
                    'dlink' => '1',
                    'target' => json_encode($targetPaths),
                ], $cookie, "{$origin}/main");

                $metasJson = $metasResp->json();
                $map = [];
                foreach (($metasJson['info'] ?? []) as $idx => $meta) {
                    if (! is_array($meta) || empty($meta['dlink'])) {
                        continue;
                    }
                    $filename = (string) ($meta['server_filename'] ?? '');
                    $origFsId = $nameToFsId[$filename] ?? ($fsIds[$idx] ?? null);
                    if ($origFsId !== null) {
                        $map[(string) $origFsId] = (string) $meta['dlink'];
                    }
                }

                if ($map === []) {
                    Log::warning('TeraBox transfer fallback /api/filemetas returned no dlink', [
                        'origin' => $origin,
                        'http_status' => $metasResp->status(),
                        'errno' => is_array($metasJson) ? ($metasJson['errno'] ?? null) : null,
                        'info_count' => is_array($metasJson['info'] ?? null) ? count($metasJson['info']) : 0,
                    ]);
                }

                if ($map !== []) {
                    $succeeded = true;
                    $this->queueDeferredTempCleanup([
                        'origin' => $origin,
                        'path' => $tmpDir,
                        'bdstoken' => $bdstoken,
                        'js_token' => $jsToken,
                        'cookie' => $cookie,
                        'expires_at' => time() + 900,
                    ]);

                    return $map;
                }
            } catch (\Throwable) {
                continue;
            } finally {
                // Keep temp file alive while active dlink is streamed/downloaded; only clean failed attempts immediately.
                if ($created && ! $succeeded && $budget > 0) {
                    $this->deleteTempDirectory($origin, $tmpDir, $bdstoken, $jsToken, $cookie, $budget);
                }
            }
        }

        return [];
    }

    /**
     * @param  array{origin: string, path: string, bdstoken: string, js_token: string, cookie: string, expires_at: int}  $entry
     */
    private function queueDeferredTempCleanup(array $entry): void
    {
        /** @var list<array{origin: string, path: string, bdstoken: string, js_token: string, cookie: string, expires_at: int}> $queued */
        $queued = Cache::get('terabox:tmp_folders', []);
        $queued[] = $entry;
        Cache::put('terabox:tmp_folders', $queued, 3600);
    }

    public function cleanupExpiredTempFolders(int &$budget): void
    {
        /** @var list<array<string, mixed>> $queued */
        $queued = Cache::get('terabox:tmp_folders', []);
        if ($queued === []) {
            return;
        }

        $now = time();
        $remaining = [];
        foreach ($queued as $entry) {
            if (! is_array($entry) || empty($entry['path']) || empty($entry['origin'])) {
                continue;
            }
            if ((int) ($entry['expires_at'] ?? 0) <= $now && $budget > 0) {
                $this->deleteTempDirectory(
                    (string) $entry['origin'],
                    (string) $entry['path'],
                    (string) ($entry['bdstoken'] ?? ''),
                    (string) ($entry['js_token'] ?? ''),
                    (string) ($entry['cookie'] ?? ''),
                    $budget,
                );
            } else {
                $remaining[] = $entry;
            }
        }

        if ($remaining === []) {
            Cache::forget('terabox:tmp_folders');
        } else {
            Cache::put('terabox:tmp_folders', $remaining, 3600);
        }
    }

    private function deleteTempDirectory(string $origin, string $tmpDir, string $bdstoken, string $jsToken, string $cookie, int &$budget): void
    {
        if ($budget <= 0) {
            return;
        }

        try {
            $this->http->consumeBudget($budget);
            $this->http->upstreamPostForm(
                "{$origin}/api/filemanager?".http_build_query(array_filter([
                    'opera' => 'delete',
                    'async' => '1',
                    'onnest' => 'fail',
                    'channel' => 'dubox',
                    'web' => '1',
                    'app_id' => '250528',
                    'clienttype' => '0',
                    'bdstoken' => $bdstoken,
                    'jsToken' => $jsToken,
                ])),
                ['filelist' => json_encode([$tmpDir])],
                $cookie,
                "{$origin}/main"
            );
        } catch (\Throwable) {
            // Best-effort cleanup; ignore secondary errors.
        }
    }

    public function resolveDirectRedirect(string $dlink, string $cookie, int &$budget, ?string $refererOrigin = null): string
    {
        if ($dlink === '' || $budget <= 0 || $this->http->shouldUseCloudflareRelay()) {
            return $dlink;
        }

        try {
            $this->http->consumeBudget($budget);
            $referer = rtrim($refererOrigin !== null && $refererOrigin !== '' ? $refererOrigin : (string) config('terabox.api_base_url'), '/').'/';
            $response = $this->http->httpClient($cookie, $referer)
                ->withOptions(['allow_redirects' => false])
                ->head($dlink);

            $location = $response->header('Location');
            if (is_string($location) && $location !== '') {
                return $location;
            }
        } catch (\Throwable) {
            // Fall back to original dlink if HEAD fails.
        }

        return $dlink;
    }
}
