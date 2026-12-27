<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\Terabox;

use App\Exceptions\TeraboxException;
use Illuminate\Support\Facades\Log;

class TeraboxShareClient
{
    public const COOKIE_RETRY_ERRNOS = [-1, -6, 2, 112, 9001, 400141, 31023];

    private const TERMINAL_PASSWORD_ERRNOS = [-9, -12, -21];

    private const TERMINAL_NOT_FOUND_ERRNOS = [-3, -7, 105];

    private const CAPTCHA_ERRNOS = [400210, 460020, 460030, 4000020, 400310];

    public function __construct(
        private TeraboxHttpClient $http,
        private TeraboxHtmlParser $parser,
    ) {}

    /**
     * @return array{tokens: array<string, mixed>, cookie: string, origin: string, initial_state: array<string, mixed>|null}
     */
    public function openSharePage(string $surl, string $normalizedUrl, string $incomingOrigin, string $cookie, int &$budget): array
    {
        $origins = $this->http->mirrorOrigins($incomingOrigin);
        $lastHtml = '';
        $activeCookie = $cookie;
        $chosenOrigin = $origins[0];
        $connectionFailures = 0;

        foreach ($origins as $origin) {
            if ($budget <= 0 || $connectionFailures >= 2) {
                break;
            }
            $this->http->consumeBudget($budget);

            $targetUrl = $origin === $origins[0] ? $normalizedUrl : "{$origin}/sharing/link?surl={$surl}";
            try {
                $resp = $this->http->upstreamGet($targetUrl, [], $activeCookie, $origin);
            } catch (\Throwable) {
                $connectionFailures++;

                continue;
            }
            $connectionFailures = 0;
            $activeCookie = $this->http->mergeResponseCookies($activeCookie, $resp);

            if ($resp->status() === 403 || $resp->status() === 429) {
                continue;
            }

            $lastHtml = $resp->body();
            $chosenOrigin = $origin;
            $tokens = $this->parser->extractTokensFromHtml($lastHtml);
            if (! empty($tokens['js_token']) || ! empty($tokens['shareid'])) {
                return [
                    'tokens' => $tokens,
                    'cookie' => $activeCookie,
                    'origin' => $chosenOrigin,
                    'initial_state' => $this->parser->extractInitialStateJson($lastHtml),
                ];
            }

            if ($this->http->shouldUseCloudflareRelay() && $this->parser->looksLikeVerifyChallenge($lastHtml)) {
                break;
            }
        }

        if (($connectionFailures > 0 || $this->http->shouldUseCloudflareRelay()) && $budget > 0) {
            $this->http->consumeBudget($budget);
            $fallbackOrigin = 'https://www.1024tera.com';
            try {
                $resp = $this->http->upstreamGet("{$fallbackOrigin}/sharing/link?surl={$surl}", [], '', $fallbackOrigin, bypassRelay: true);
                if ($resp->status() < 400) {
                    $activeCookie = $this->http->mergeResponseCookies($activeCookie, $resp);
                    $lastHtml = $resp->body();
                    $tokens = $this->parser->extractTokensFromHtml($lastHtml);
                    if (! empty($tokens['js_token']) || ! empty($tokens['shareid'])) {
                        return [
                            'tokens' => $tokens,
                            'cookie' => $activeCookie,
                            'origin' => $fallbackOrigin,
                            'initial_state' => $this->parser->extractInitialStateJson($lastHtml),
                        ];
                    }
                }
            } catch (\Throwable) {
                // Keep empty tokens and fall back to /share/list.
            }
        }

        return [
            'tokens' => $this->parser->extractTokensFromHtml($lastHtml),
            'cookie' => $activeCookie,
            'origin' => $chosenOrigin,
            'initial_state' => $this->parser->extractInitialStateJson($lastHtml),
        ];
    }

    /**
     * @param  array<string, mixed>  $tokens
     */
    public function verifySharePassword(
        string $origin,
        string $surl,
        string $pwd,
        array $tokens,
        string $cookie,
        string $referer,
        int &$budget,
    ): string {
        $this->http->consumeBudget($budget);

        $verifyResp = $this->http->upstreamPostForm("{$origin}/share/verify?".http_build_query(array_filter([
            'surl' => ltrim($surl, '1'),
            't' => (string) (microtime(true) * 1000),
            'channel' => 'dubox',
            'web' => '1',
            'app_id' => '250528',
            'bdstoken' => $tokens['bdstoken'] ?? '',
            'logid' => $tokens['dp_logid'] ?? '',
            'clienttype' => '0',
        ])), [
            'pwd' => $pwd,
            'vcode' => '',
            'vcode_str' => '',
        ], $cookie, $referer);

        $verifyJson = $verifyResp->json();
        if (is_array($verifyJson) && isset($verifyJson['errno']) && (int) $verifyJson['errno'] !== 0) {
            throw new TeraboxException(
                'Invalid share passcode or verification failed.',
                401,
                (int) $verifyJson['errno'],
                'password_required'
            );
        }

        $merged = $this->http->mergeResponseCookies($cookie, $verifyResp);
        $randsk = is_array($verifyJson) && ! empty($verifyJson['randsk']) && is_string($verifyJson['randsk'])
            ? $verifyJson['randsk']
            : '';

        return $randsk !== '' ? $this->http->withUnlockCookie($merged, $randsk) : $merged;
    }

    /**
     * @param  array<string, mixed>  $tokens
     * @return array<string, mixed>
     */
    public function callShareList(
        string &$origin,
        string $incomingOrigin,
        string $surl,
        string $dir,
        int $page,
        int $limit,
        array $tokens,
        string $cookie,
        string $referer,
        bool $signed,
        int &$budget,
    ): array {
        $dir = $this->normalizeDirPath($dir);
        $isRoot = $dir === '/';
        $effectiveCookie = $this->http->withUnlockCookie($cookie, (string) ($tokens['randsk'] ?? ''));
        $shortUrlVariants = $this->shortUrlCandidates($surl);
        $origins = $this->http->candidateOrigins($origin, $incomingOrigin);
        $lastError = null;

        foreach ($origins as $candidateOrigin) {
            foreach ($shortUrlVariants as $candidateShortUrl) {
                if ($budget <= 0) {
                    break 2;
                }
                $this->http->consumeBudget($budget);

                $query = array_filter([
                    'app_id' => '250528',
                    'web' => '1',
                    'channel' => 'dubox',
                    'clienttype' => '0',
                    'dp-logid' => $signed ? ($tokens['dp_logid'] ?? '') : '',
                    'jsToken' => $signed ? ($tokens['js_token'] ?? '') : '',
                    'shorturl' => $candidateShortUrl,
                    'root' => $isRoot ? '1' : '0',
                    'dir' => $isRoot ? null : $dir,
                    'page' => (string) $page,
                    'num' => (string) $limit,
                    'order' => 'name',
                    'desc' => '0',
                    'showempty' => '0',
                    'by' => 'name',
                    'sekey' => ! $isRoot && ! empty($tokens['randsk']) ? (string) $tokens['randsk'] : null,
                ], static fn (mixed $v): bool => $v !== null && $v !== '');

                try {
                    $listResponse = $this->http->upstreamGet("{$candidateOrigin}/share/list", $query, $effectiveCookie, $referer);
                } catch (\Throwable $e) {
                    $lastError = $this->pickMoreInformativeError(
                        $lastError,
                        new TeraboxException('Unable to reach TeraBox /share/list: '.$e->getMessage(), 502, null, 'upstream_unavailable', $e)
                    );

                    break;
                }

                if ($listResponse->status() === 403 || $listResponse->status() === 429) {
                    $lastError = new TeraboxException(
                        "TeraBox /share/list rate-limited or blocked (HTTP {$listResponse->status()}).",
                        $listResponse->status(),
                        null,
                        $listResponse->status() === 429 ? 'rate_limited' : 'cookie_invalid'
                    );

                    break;
                }

                $json = $listResponse->json();
                if (! is_array($json)) {
                    $lastError = new TeraboxException('TeraBox returned non-JSON response on /share/list.', 502, null, 'upstream_unexpected');

                    break;
                }

                $errno = (int) ($json['errno'] ?? -1);
                if ($errno === 0) {
                    $origin = $candidateOrigin;

                    return $json;
                }

                $mapped = $this->fromTeraboxErrno($errno);
                if ($this->isTerminalError($mapped)) {
                    throw $mapped;
                }
                $lastError = $this->pickMoreInformativeError($lastError, $mapped);

                if (in_array($mapped->errorCode, ['verification_required', 'cookie_invalid'], true)) {
                    break 2;
                }
            }
        }

        if ($this->http->shouldUseCloudflareRelay() && ! $signed && $budget > 0) {
            foreach (['https://www.1024terabox.com', 'https://www.1024tera.com', 'https://dm.terabox.app'] as $directOrigin) {
                foreach ($shortUrlVariants as $candidateShortUrl) {
                    if ($budget <= 0) {
                        break 2;
                    }
                    $this->http->consumeBudget($budget);
                    try {
                        $directResp = $this->http->upstreamGet("{$directOrigin}/share/list", array_filter([
                            'app_id' => '250528',
                            'web' => '1',
                            'channel' => 'dubox',
                            'clienttype' => '0',
                            'shorturl' => $candidateShortUrl,
                            'root' => $isRoot ? '1' : '0',
                            'dir' => $isRoot ? null : $dir,
                            'page' => (string) $page,
                            'num' => (string) $limit,
                            'order' => 'name',
                            'desc' => '0',
                            'showempty' => '0',
                            'by' => 'name',
                        ], static fn (mixed $v): bool => $v !== null && $v !== ''), '', $referer, bypassRelay: true);
                        $directJson = $directResp->json();
                        if (is_array($directJson) && (int) ($directJson['errno'] ?? -1) === 0) {
                            $origin = $directOrigin;

                            return $directJson;
                        }
                    } catch (\Throwable) {
                        break;
                    }
                }
            }
        }

        throw $lastError ?? new TeraboxException('Failed to resolve /share/list.', 502, null, 'upstream_unexpected');
    }

    /**
     * Strategy 3: Mobile WAP page fallback scraping window.__INITIAL_STATE__.
     *
     * @return array<string, mixed>
     */
    public function fetchWapShareList(string &$origin, string $incomingOrigin, string $surl, string $cookie, int &$budget, string $dir = '/'): array
    {
        $dir = $this->normalizeDirPath($dir);
        $origins = $this->http->candidateOrigins($origin, $incomingOrigin);
        $lastError = null;
        $connectionFailures = 0;

        foreach ($origins as $candidateOrigin) {
            if ($budget <= 0 || $connectionFailures >= 3) {
                break;
            }
            $this->http->consumeBudget($budget);

            $wapQuery = array_filter([
                'surl' => $surl,
                'dir' => $dir !== '/' ? $dir : null,
            ], static fn (mixed $v): bool => $v !== null && $v !== '');

            try {
                $wapResp = $this->http->upstreamGet("{$candidateOrigin}/wap/share/filelist", $wapQuery, $cookie, "{$candidateOrigin}/", true);
            } catch (\Throwable $e) {
                $connectionFailures++;
                $lastError = $this->pickMoreInformativeError(
                    $lastError,
                    new TeraboxException('Unable to reach TeraBox WAP page: '.$e->getMessage(), 502, null, 'upstream_unavailable', $e)
                );

                continue;
            }

            $connectionFailures = 0;
            if ($wapResp->status() === 403 || $wapResp->status() === 429) {
                $lastError = new TeraboxException("WAP page returned status {$wapResp->status()}.", $wapResp->status(), null, 'upstream_unavailable');

                continue;
            }

            $html = $wapResp->body();
            if ($this->http->shouldUseCloudflareRelay() && $this->parser->looksLikeVerifyChallenge($html)) {
                $lastError = new TeraboxException('TeraBox requested CAPTCHA verification on WAP.', 503, null, 'verification_required');

                break;
            }
            $state = $this->parser->extractInitialStateJson($html);
            if (! is_array($state)) {
                $lastError = new TeraboxException('WAP share page did not expose __INITIAL_STATE__.', 502, null, 'upstream_unexpected');

                continue;
            }

            $files = $this->parser->collectRawFilesFromGraph($state);
            if ($files === []) {
                throw new TeraboxException('Share contains no downloadable files.', 404, null, 'empty_share');
            }

            $shareRecord = $this->parser->extractShareRecordFromGraph($state);
            $origin = $candidateOrigin;

            return [
                'errno' => 0,
                'share_id' => $shareRecord['shareid'] ?? '',
                'uk' => $shareRecord['uk'] ?? '',
                'sign' => $shareRecord['sign'] ?? '',
                'timestamp' => $shareRecord['timestamp'] ?? 0,
                'list' => $files,
                'has_more' => false,
            ];
        }

        throw $lastError ?? new TeraboxException('Unable to reach TeraBox WAP page.', 502, null, 'upstream_unavailable');
    }

    /**
     * Hydrate missing sign/timestamp via /share/tplconfig -> /api/shorturlinfo -> wap.
     *
     * @param  array{shareid: string, uk: string, sign: string, timestamp: int, title: ?string}  $shareRecord
     * @param  array<string, mixed>  $tokens
     * @return array{shareid: string, uk: string, sign: string, timestamp: int, title: ?string}
     */
    public function hydrateShareSignature(
        array $shareRecord,
        string $activeOrigin,
        string $incomingOrigin,
        string $surl,
        string $dir,
        array $tokens,
        string $cookie,
        string $referer,
        int &$budget,
    ): array {
        $origins = $this->http->candidateOrigins($activeOrigin, $incomingOrigin);

        // 1. /share/tplconfig?fields=sign,timestamp across dubox and chunlei channels
        if ($shareRecord['shareid'] !== '' && $shareRecord['uk'] !== '' && $budget > 0) {
            $tplFailures = 0;
            foreach ($origins as $origin) {
                foreach (['dubox', 'chunlei'] as $channel) {
                    if ($budget <= 0 || $tplFailures >= 4) {
                        break 2;
                    }
                    $this->http->consumeBudget($budget);
                    try {
                        $tplResp = $this->http->upstreamGet("{$origin}/share/tplconfig", [
                            'surl' => ltrim($surl, '1'),
                            'fields' => 'sign,timestamp',
                            'channel' => $channel,
                            'web' => '1',
                            'app_id' => '250528',
                            'clienttype' => '0',
                        ], $cookie, "{$origin}/s/{$surl}");
                        $tplJson = $tplResp->json();
                        if (is_array($tplJson) && (int) ($tplJson['errno'] ?? -1) === 0) {
                            $data = is_array($tplJson['data'] ?? null) ? $tplJson['data'] : $tplJson;
                            if (! empty($data['sign']) && ! empty($data['timestamp'])) {
                                $shareRecord['sign'] = (string) $data['sign'];
                                $shareRecord['timestamp'] = (int) $data['timestamp'];

                                return $shareRecord;
                            }
                        }
                        Log::warning('TeraBox hydrateShareSignature /share/tplconfig failed', [
                            'surl' => $surl,
                            'origin' => $origin,
                            'channel' => $channel,
                            'http_status' => $tplResp->status(),
                            'errno' => is_array($tplJson) ? ($tplJson['errno'] ?? null) : null,
                        ]);
                        $tplFailures++;
                        if ($channel === 'chunlei' && is_array($tplJson) && in_array((int) ($tplJson['errno'] ?? 0), self::CAPTCHA_ERRNOS, true)) {
                            break 2;
                        }
                    } catch (\Throwable $e) {
                        Log::warning('TeraBox hydrateShareSignature /share/tplconfig exception', [
                            'surl' => $surl,
                            'origin' => $origin,
                            'channel' => $channel,
                            'error' => $e->getMessage(),
                        ]);
                        $tplFailures++;

                        continue;
                    }
                }
            }
        }

        // 2. /api/shorturlinfo across mirrors (with jsToken if present, then without)
        $jsTokens = array_values(array_unique([$tokens['js_token'] ?? '', '']));
        $infoFailures = 0;
        foreach ($origins as $origin) {
            foreach ($jsTokens as $jsTok) {
                if ($budget <= 1 || $infoFailures >= 2) {
                    break 2;
                }
                $this->http->consumeBudget($budget);
                try {
                    $infoResp = $this->http->upstreamGet("{$origin}/api/shorturlinfo", array_filter([
                        'app_id' => '250528',
                        'web' => '1',
                        'channel' => 'dubox',
                        'clienttype' => '0',
                        'jsToken' => $jsTok !== '' ? $jsTok : null,
                        'shorturl' => $surl,
                        'root' => $dir === '/' ? '1' : '0',
                        'dir' => $dir === '/' ? null : $dir,
                    ]), $cookie, $referer);
                    $infoJson = $infoResp->json();
                    if (is_array($infoJson) && (int) ($infoJson['errno'] ?? -1) === 0 && ! empty($infoJson['sign']) && ! empty($infoJson['timestamp'])) {
                        $shareRecord['shareid'] = (string) ($infoJson['shareid'] ?? $infoJson['share_id'] ?? $shareRecord['shareid']);
                        $shareRecord['uk'] = (string) ($infoJson['uk'] ?? $shareRecord['uk']);
                        $shareRecord['sign'] = (string) $infoJson['sign'];
                        $shareRecord['timestamp'] = (int) $infoJson['timestamp'];

                        return $shareRecord;
                    }
                    Log::warning('TeraBox hydrateShareSignature /api/shorturlinfo failed', [
                        'surl' => $surl,
                        'origin' => $origin,
                        'http_status' => $infoResp->status(),
                        'errno' => is_array($infoJson) ? ($infoJson['errno'] ?? null) : null,
                        'has_js_token' => $jsTok !== '',
                    ]);
                    $infoFailures++;
                    if (is_array($infoJson) && in_array((int) ($infoJson['errno'] ?? 0), self::CAPTCHA_ERRNOS, true)) {
                        break 2;
                    }
                } catch (\Throwable $e) {
                    Log::warning('TeraBox hydrateShareSignature /api/shorturlinfo exception', [
                        'surl' => $surl,
                        'origin' => $origin,
                        'error' => $e->getMessage(),
                    ]);
                    $infoFailures++;

                    continue;
                }
            }
        }

        // 3. Mobile WAP share page fallback for embedded sign/timestamp or jsToken
        if ($budget > 2) {
            $this->http->consumeBudget($budget);
            try {
                $wapOrigin = $origins[0] ?? $activeOrigin;
                $wapResp = $this->http->upstreamGet("{$wapOrigin}/wap/share/filelist", ['surl' => ltrim($surl, '1')], $cookie, "{$wapOrigin}/", true);
                if ($wapResp->successful()) {
                    $wapHtml = $wapResp->body();
                    $wapState = $this->parser->extractInitialStateJson($wapHtml);
                    $wapRecord = is_array($wapState) ? $this->parser->extractShareRecordFromGraph($wapState) : [];
                    if (! empty($wapRecord['sign']) && ! empty($wapRecord['timestamp'])) {
                        $shareRecord['shareid'] = (string) ($wapRecord['shareid'] ?? $shareRecord['shareid']);
                        $shareRecord['uk'] = (string) ($wapRecord['uk'] ?? $shareRecord['uk']);
                        $shareRecord['sign'] = (string) $wapRecord['sign'];
                        $shareRecord['timestamp'] = (int) $wapRecord['timestamp'];

                        return $shareRecord;
                    }

                    $wapTokens = $this->parser->extractTokensFromHtml($wapHtml);
                    if (empty($tokens['js_token']) && ! empty($wapTokens['js_token']) && $budget > 2) {
                        $this->http->consumeBudget($budget);
                        $retryResp = $this->http->upstreamGet("{$wapOrigin}/api/shorturlinfo", array_filter([
                            'app_id' => '250528',
                            'web' => '1',
                            'channel' => 'dubox',
                            'clienttype' => '0',
                            'jsToken' => $wapTokens['js_token'],
                            'shorturl' => $surl,
                            'root' => $dir === '/' ? '1' : '0',
                            'dir' => $dir === '/' ? null : $dir,
                        ]), $cookie, $referer);
                        $retryJson = $retryResp->json();
                        if (is_array($retryJson) && (int) ($retryJson['errno'] ?? -1) === 0 && ! empty($retryJson['sign']) && ! empty($retryJson['timestamp'])) {
                            $shareRecord['shareid'] = (string) ($retryJson['shareid'] ?? $retryJson['share_id'] ?? $shareRecord['shareid']);
                            $shareRecord['uk'] = (string) ($retryJson['uk'] ?? $shareRecord['uk']);
                            $shareRecord['sign'] = (string) $retryJson['sign'];
                            $shareRecord['timestamp'] = (int) $retryJson['timestamp'];
                        }
                    }
                }
            } catch (\Throwable) {
                // Keep shareRecord as-is and let transfer fallback run when available.
            }
        }

        return $shareRecord;
    }

    public function fromTeraboxErrno(int $errno): TeraboxException
    {
        if (in_array($errno, self::TERMINAL_PASSWORD_ERRNOS, true)) {
            return new TeraboxException('This share requires a valid password.', 401, $errno, 'password_required');
        }

        if (in_array($errno, self::TERMINAL_NOT_FOUND_ERRNOS, true)) {
            return new TeraboxException('Share link is expired, deleted, or not found.', 404, $errno, 'not_found');
        }

        if (in_array($errno, self::CAPTCHA_ERRNOS, true)) {
            return new TeraboxException('TeraBox is requesting CAPTCHA verification on this request.', 503, $errno, 'verification_required');
        }

        if (in_array($errno, self::COOKIE_RETRY_ERRNOS, true)) {
            return new TeraboxException("TeraBox cookie/session rejected (errno {$errno}).", 502, $errno, 'cookie_invalid');
        }

        return new TeraboxException("TeraBox returned unexpected error code {$errno}.", 502, $errno, 'upstream_unexpected');
    }

    public function isTerminalError(TeraboxException $e): bool
    {
        return in_array($e->errorCode, ['password_required', 'not_found'], true);
    }

    public function pickMoreInformativeError(?TeraboxException $current, TeraboxException $candidate): TeraboxException
    {
        if ($current === null) {
            return $candidate;
        }

        $rank = [
            'password_required' => 100,
            'not_found' => 95,
            'verification_required' => 90,
            'cookie_invalid' => 80,
            'budget_exhausted' => 70,
            'rate_limited' => 60,
            'empty_share' => 50,
            'upstream_unexpected' => 30,
            'upstream_unavailable' => 20,
        ];

        $currentScore = $rank[$current->errorCode] ?? 10;
        $candidateScore = $rank[$candidate->errorCode] ?? 10;

        return $candidateScore >= $currentScore ? $candidate : $current;
    }

    /**
     * @return list<string>
     */
    private function shortUrlCandidates(string $surl): array
    {
        $candidates = [$surl];
        if (str_starts_with($surl, '1') && strlen($surl) > 1) {
            $candidates[] = substr($surl, 1);
        }

        return array_values(array_unique($candidates));
    }

    private function normalizeDirPath(string $dir): string
    {
        $trimmed = trim(str_replace('\\', '/', $dir));
        if ($trimmed === '' || $trimmed === '/') {
            return '/';
        }

        $normalized = '/'.ltrim($trimmed, '/');
        $normalized = preg_replace('#/+#', '/', $normalized) ?? $normalized;

        return $normalized !== '/' ? rtrim($normalized, '/') : '/';
    }
}
