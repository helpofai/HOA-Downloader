<?php

namespace App\Services\Proxy;

use App\Services\SettingsService;
use Composer\CaBundle\CaBundle;
use GuzzleHttp\Psr7\Response as Psr7Response;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ProxyPoolService
{
    public const SUPPORTED_TYPES = ['http', 'https', 'socks5', 'socks5h', 'relay'];

    public const SUPPORTED_PLATFORMS = ['all', 'terabox', 'youtube', 'facebook', 'xhamster', 'instagram', 'tiktok', 'twitter'];

    public const SUPPORTED_STRATEGIES = ['round_robin', 'random', 'least_used', 'fastest'];

    private const STATE_CACHE_KEY = 'terabox:proxy_pool:state';

    private const RR_CACHE_KEY = 'terabox:proxy_pool:rr_idx';

    public function __construct(
        private SettingsService $settings,
    ) {}

    /**
     * @return array{enabled: bool, strategy: string, cooldown_seconds: int, max_failover_attempts: int, sticky_per_target: bool, fallback_to_direct: bool}
     */
    public function getPoolSettings(): array
    {
        return $this->settings->getProxySettings();
    }

    /**
     * Return ordered healthy proxy/relay candidates matching a platform.
     * Priority 1 (Tier 1 relays/cheap proxies) come ahead of Priority 2 (Tier 2 residential fallback).
     *
     * @return list<array<string, mixed>>
     */
    public function orderedCandidates(string $platform, ?string $stickyKey = null): array
    {
        $poolSettings = $this->getPoolSettings();
        if (! $poolSettings['enabled']) {
            return [];
        }

        $entries = $this->settings->getProxies();
        if ($entries === []) {
            return [];
        }

        $state = $this->loadState();
        $now = time();
        $normalizedPlatform = strtolower(trim($platform));

        $eligible = [];
        foreach ($entries as $entry) {
            if (empty($entry['enabled']) || empty($entry['endpoint']) || empty($entry['id'])) {
                continue;
            }
            $platforms = array_map('strtolower', (array) ($entry['platforms'] ?? ['all']));
            if (! in_array('all', $platforms, true) && ! in_array($normalizedPlatform, $platforms, true)) {
                continue;
            }
            $id = (string) $entry['id'];
            $entryState = $state[$id] ?? [];
            $cooldownUntil = (int) ($entryState['cooldown_until'] ?? 0);
            if ($cooldownUntil > $now) {
                continue;
            }
            $entry['_hits'] = (int) ($entryState['hits'] ?? 0);
            $entry['_latency_ms'] = isset($entryState['last_latency_ms']) ? (int) $entryState['last_latency_ms'] : 9999;
            $eligible[] = $entry;
        }

        if ($eligible === []) {
            return [];
        }

        // Group by priority tier (1 = default/free, 2 = fallback/residential)
        $tiers = [];
        foreach ($eligible as $e) {
            $tier = max(1, (int) ($e['priority'] ?? 1));
            $tiers[$tier][] = $e;
        }
        ksort($tiers);

        $ordered = [];
        $strategy = (string) ($poolSettings['strategy'] ?? 'fastest');

        foreach ($tiers as $tierEntries) {
            $ordered = array_merge($ordered, $this->sortByStrategy($tierEntries, $strategy, $normalizedPlatform));
        }

        // Sticky routing: keep the same healthy node for a video/URL across resolve -> retry calls
        if (! empty($poolSettings['sticky_per_target']) && $stickyKey !== null && $stickyKey !== '') {
            $stickyCacheKey = 'terabox:proxy_pool:sticky:'.sha1($normalizedPlatform.'|'.$stickyKey);
            $preferredId = Cache::get($stickyCacheKey);
            if (is_string($preferredId) && $preferredId !== '') {
                usort($ordered, static fn (array $a, array $b): int => ((int) ($b['id'] === $preferredId)) <=> ((int) ($a['id'] === $preferredId)));
            }
        }

        $maxAttempts = max(1, min(10, (int) ($poolSettings['max_failover_attempts'] ?? 3)));

        return array_slice($ordered, 0, $maxAttempts);
    }

    /**
     * Execute an outbound HTTP request through the best healthy proxy/relay for a platform,
     * failing over automatically on network errors, 403, 429, 502, 503, or 530.
     *
     * @param  array<string, string>  $headers
     * @return array{response: ?Response, status: int, error: ?string, via: ?string, entry_id: ?string, latency_ms: int}|null
     */
    public function sendWithFailover(
        string $platform,
        string $method,
        string $url,
        array $headers = [],
        ?string $body = null,
        ?string $stickyKey = null,
        ?int $timeoutSeconds = null,
    ): ?array {
        $candidates = $this->orderedCandidates($platform, $stickyKey);
        if ($candidates === []) {
            return null;
        }

        $timeout = $timeoutSeconds ?? max(6, (int) config('terabox.timeout', 25));
        $lastResult = null;

        foreach ($candidates as $entry) {
            $res = $this->sendThroughEntry($entry, $method, $url, $headers, $body, $timeout);
            $status = $res['status'];
            $isBlocked = $res['response'] === null || in_array($status, [403, 407, 429, 451, 502, 503, 504, 530], true);

            if (! $isBlocked) {
                $this->markSuccess((string) $entry['id'], $res['latency_ms']);
                if (! empty($this->getPoolSettings()['sticky_per_target']) && $stickyKey !== null && $stickyKey !== '') {
                    Cache::put('terabox:proxy_pool:sticky:'.sha1(strtolower($platform).'|'.$stickyKey), (string) $entry['id'], 900);
                }

                return $res;
            }

            $reason = $res['error'] ?? "HTTP {$status}";
            $this->markFailed((string) $entry['id'], $reason);
            Log::warning('Proxy pool node failed, trying next', [
                'platform' => $platform,
                'node_label' => $entry['label'] ?? $entry['id'],
                'node_type' => $entry['type'] ?? 'http',
                'region' => $entry['region'] ?? 'AUTO',
                'status' => $status,
                'reason' => mb_substr($reason, 0, 140),
            ]);
            $lastResult = $res;
        }

        return $this->getPoolSettings()['fallback_to_direct'] ? null : $lastResult;
    }

    /**
     * Send a single request through a specific proxy or multi-region relay node.
     *
     * @param  array<string, mixed>  $entry
     * @param  array<string, string>  $headers
     * @return array{response: ?Response, status: int, error: ?string, via: string, entry_id: string, latency_ms: int}
     */
    public function sendThroughEntry(
        array $entry,
        string $method,
        string $url,
        array $headers = [],
        ?string $body = null,
        int $timeout = 20,
    ): array {
        $id = (string) ($entry['id'] ?? 'unknown');
        $type = strtolower((string) ($entry['type'] ?? 'http'));
        $endpoint = trim((string) ($entry['endpoint'] ?? ''));
        $via = "{$type}:".($entry['region'] ?? 'AUTO').':'.($entry['label'] ?? $id);
        $started = microtime(true);

        $verify = config('terabox.verify_ssl', true)
            ? CaBundle::getSystemCaRootBundlePath()
            : false;
        $connectTimeout = max(3, min(15, (int) config('terabox.connect_timeout', 5) + 2));

        try {
            if ($type === 'relay') {
                $relayHeaders = ['Accept' => 'application/json'];
                $secret = trim((string) ($entry['secret'] ?? ''));
                if ($secret !== '') {
                    $relayHeaders['X-Relay-Secret'] = $secret;
                }

                $payload = [
                    'method' => strtoupper($method),
                    'url' => $url,
                    'headers' => $headers,
                    'stream' => false,
                ];
                if ($body !== null) {
                    $payload['body'] = $body;
                }

                $relayResp = Http::withHeaders($relayHeaders)
                    ->timeout(max(8, $timeout))
                    ->withOptions([
                        'verify' => $verify,
                        'connect_timeout' => $connectTimeout,
                        'force_ip_resolve' => 'v4',
                    ])
                    ->post($endpoint, $payload);

                $latency = (int) round((microtime(true) - $started) * 1000);
                $json = $relayResp->json();
                if (is_array($json) && isset($json['status'])) {
                    $psr = new Psr7Response(
                        status: (int) $json['status'],
                        headers: is_array($json['headers'] ?? null) ? $json['headers'] : [],
                        body: (string) ($json['body'] ?? ''),
                    );

                    return [
                        'response' => new Response($psr),
                        'status' => (int) $json['status'],
                        'error' => null,
                        'via' => $via,
                        'entry_id' => $id,
                        'latency_ms' => $latency,
                    ];
                }

                return [
                    'response' => null,
                    'status' => $relayResp->status(),
                    'error' => "Relay returned invalid JSON (HTTP {$relayResp->status()}).",
                    'via' => $via,
                    'entry_id' => $id,
                    'latency_ms' => $latency,
                ];
            }

            $pending = Http::withHeaders($headers)
                ->timeout(max(5, $timeout))
                ->withOptions([
                    'verify' => $verify,
                    'connect_timeout' => $connectTimeout,
                    'force_ip_resolve' => 'v4',
                    'proxy' => $endpoint,
                ]);

            $upper = strtoupper($method);
            if ($upper === 'POST') {
                $contentType = $headers['Content-Type'] ?? $headers['content-type'] ?? 'application/json';
                $resp = $pending->withBody($body ?? '', $contentType)->post($url);
            } elseif ($upper === 'HEAD') {
                $resp = $pending->head($url);
            } else {
                $resp = $pending->get($url);
            }

            return [
                'response' => $resp,
                'status' => $resp->status(),
                'error' => null,
                'via' => $via,
                'entry_id' => $id,
                'latency_ms' => (int) round((microtime(true) - $started) * 1000),
            ];
        } catch (\Throwable $e) {
            return [
                'response' => null,
                'status' => 0,
                'error' => $this->redactSecrets($e->getMessage()),
                'via' => $via,
                'entry_id' => $id,
                'latency_ms' => (int) round((microtime(true) - $started) * 1000),
            ];
        }
    }

    /**
     * Health-check a specific pool node without leaking credentials.
     *
     * @return array{ok: bool, status: int, latency_ms: int, message: string}
     */
    public function testEntry(string $id): array
    {
        $entry = null;
        foreach ($this->settings->getProxies() as $candidate) {
            if (($candidate['id'] ?? '') === $id) {
                $entry = $candidate;
                break;
            }
        }
        if ($entry === null) {
            return ['ok' => false, 'status' => 404, 'latency_ms' => 0, 'message' => 'Proxy/relay node not found.'];
        }

        $type = strtolower((string) ($entry['type'] ?? 'http'));
        $started = microtime(true);
        $verify = config('terabox.verify_ssl', true)
            ? CaBundle::getSystemCaRootBundlePath()
            : false;

        if ($type === 'relay') {
            try {
                $resp = Http::timeout(10)
                    ->withOptions(['verify' => $verify, 'connect_timeout' => 6, 'force_ip_resolve' => 'v4'])
                    ->get((string) $entry['endpoint']);
                $latency = (int) round((microtime(true) - $started) * 1000);
                if ($resp->successful() && is_array($resp->json()) && ! empty($resp->json('ok'))) {
                    $this->markSuccess($id, $latency);
                    $svc = (string) ($resp->json('service') ?? 'relay');
                    $allow = (int) ($resp->json('allowlist_count') ?? 0);

                    return ['ok' => true, 'status' => $resp->status(), 'latency_ms' => $latency, 'message' => "Relay online ({$svc}, {$allow} allowlisted hosts, {$latency}ms)."];
                }
                $this->markFailed($id, "HTTP {$resp->status()}");

                return ['ok' => false, 'status' => $resp->status(), 'latency_ms' => $latency, 'message' => "Relay responded HTTP {$resp->status()}."];
            } catch (\Throwable $e) {
                $latency = (int) round((microtime(true) - $started) * 1000);
                $msg = $this->redactSecrets($e->getMessage());
                $this->markFailed($id, $msg);

                return ['ok' => false, 'status' => 0, 'latency_ms' => $latency, 'message' => "Relay unreachable: {$msg}"];
            }
        }

        $res = $this->sendThroughEntry($entry, 'GET', 'https://api.ipify.org?format=json', ['Accept' => 'application/json'], null, 10);
        if ($res['response'] !== null && $res['response']->successful()) {
            $ip = (string) ($res['response']->json('ip') ?? 'unknown');
            $this->markSuccess($id, $res['latency_ms']);

            return ['ok' => true, 'status' => $res['status'], 'latency_ms' => $res['latency_ms'], 'message' => "Proxy online — outbound IP: {$ip} ({$res['latency_ms']}ms)."];
        }

        $reason = $res['error'] ?? "HTTP {$res['status']}";
        $this->markFailed($id, $reason);

        return ['ok' => false, 'status' => $res['status'], 'latency_ms' => $res['latency_ms'], 'message' => "Proxy test failed: {$reason}"];
    }

    public function markSuccess(string $id, int $latencyMs = 0): void
    {
        $state = $this->loadState();
        $row = $state[$id] ?? ['hits' => 0, 'failures' => 0];
        $row['hits'] = ((int) ($row['hits'] ?? 0)) + 1;
        $row['last_latency_ms'] = max(1, $latencyMs);
        $row['cooldown_until'] = 0;
        $row['last_reason'] = null;
        $row['last_ok_at'] = now()->toIso8601String();
        $state[$id] = $row;
        $this->saveState($state);
    }

    public function markFailed(string $id, string $reason, ?int $cooldownSeconds = null): void
    {
        $state = $this->loadState();
        $row = $state[$id] ?? ['hits' => 0, 'failures' => 0];
        $row['failures'] = ((int) ($row['failures'] ?? 0)) + 1;
        $cd = $cooldownSeconds ?? max(15, (int) ($this->getPoolSettings()['cooldown_seconds'] ?? 180));
        $row['cooldown_until'] = time() + $cd;
        $row['last_reason'] = mb_substr($this->redactSecrets($reason), 0, 140);
        $state[$id] = $row;
        $this->saveState($state);
    }

    public function resetAll(): void
    {
        Cache::forget(self::STATE_CACHE_KEY);
        Cache::forget(self::RR_CACHE_KEY);
    }

    /**
     * @return array{total: int, enabled: int, healthy: int, cooling_down: int, relays: int, proxies: int, entries: list<array<string, mixed>>}
     */
    public function status(): array
    {
        $entries = $this->settings->getProxies();
        $state = $this->loadState();
        $now = time();

        $enabled = 0;
        $healthy = 0;
        $cooling = 0;
        $relays = 0;
        $proxies = 0;
        $enriched = [];

        foreach ($entries as $entry) {
            $id = (string) ($entry['id'] ?? '');
            $type = strtolower((string) ($entry['type'] ?? 'http'));
            $isEnabled = ! empty($entry['enabled']);
            $s = $state[$id] ?? [];
            $cooldownUntil = (int) ($s['cooldown_until'] ?? 0);
            $inCooldown = $cooldownUntil > $now;

            if ($isEnabled) {
                $enabled++;
                if ($inCooldown) {
                    $cooling++;
                } else {
                    $healthy++;
                }
            }
            if ($type === 'relay') {
                $relays++;
            } else {
                $proxies++;
            }

            $enriched[] = [
                'id' => $id,
                'label' => (string) ($entry['label'] ?? 'Node'),
                'type' => $type,
                'masked_endpoint' => $this->maskEndpoint((string) ($entry['endpoint'] ?? '')),
                'has_secret' => ! empty($entry['secret']),
                'region' => strtoupper((string) ($entry['region'] ?? 'AUTO')),
                'priority' => max(1, (int) ($entry['priority'] ?? 1)),
                'platforms' => array_values((array) ($entry['platforms'] ?? ['all'])),
                'enabled' => $isEnabled,
                'in_cooldown' => $inCooldown,
                'cooldown_seconds_left' => $inCooldown ? ($cooldownUntil - $now) : 0,
                'hits' => (int) ($s['hits'] ?? 0),
                'failures' => (int) ($s['failures'] ?? 0),
                'last_latency_ms' => $s['last_latency_ms'] ?? null,
                'last_reason' => $s['last_reason'] ?? null,
            ];
        }

        return [
            'total' => count($entries),
            'enabled' => $enabled,
            'healthy' => $healthy,
            'cooling_down' => $cooling,
            'relays' => $relays,
            'proxies' => $proxies,
            'entries' => $enriched,
        ];
    }

    public function maskEndpoint(string $endpoint): string
    {
        $trimmed = trim($endpoint);
        if ($trimmed === '') {
            return '';
        }

        return (string) (preg_replace('#^(https?|socks5h?)://([^:@/\s]+):([^@/\s]+)@#i', '$1://$2:****@', $trimmed) ?? $trimmed);
    }

    public function generateId(): string
    {
        return 'px_'.Str::random(12);
    }

    /**
     * @param  list<array<string, mixed>>  $entries
     * @return list<array<string, mixed>>
     */
    private function sortByStrategy(array $entries, string $strategy, string $platform): array
    {
        if (count($entries) <= 1) {
            return $entries;
        }

        if ($strategy === 'random') {
            shuffle($entries);

            return $entries;
        }

        if ($strategy === 'least_used') {
            usort($entries, static fn (array $a, array $b): int => ((int) ($a['_hits'] ?? 0)) <=> ((int) ($b['_hits'] ?? 0)));

            return $entries;
        }

        if ($strategy === 'fastest') {
            usort($entries, static fn (array $a, array $b): int => ((int) ($a['_latency_ms'] ?? 9999)) <=> ((int) ($b['_latency_ms'] ?? 9999)));

            return $entries;
        }

        // Default: round_robin
        $rrMap = Cache::get(self::RR_CACHE_KEY, []);
        $idx = is_array($rrMap) ? (int) ($rrMap[$platform] ?? 0) : 0;
        $offset = $idx % count($entries);
        $rrMap[$platform] = $idx + 1;
        Cache::put(self::RR_CACHE_KEY, $rrMap, 86400);

        return array_merge(array_slice($entries, $offset), array_slice($entries, 0, $offset));
    }

    private function redactSecrets(string $text): string
    {
        $patterns = [
            '#(https?|socks5h?)://([^:@/\s]+):([^@/\s]+)@#i' => '$1://$2:****@',
            '/(X-Relay-Secret[\'"]?\s*[:=]\s*[\'"]?)[^\s"\',}]+/i' => '$1****',
        ];

        return (string) (preg_replace(array_keys($patterns), array_values($patterns), $text) ?? $text);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function loadState(): array
    {
        $state = Cache::get(self::STATE_CACHE_KEY, []);

        return is_array($state) ? $state : [];
    }

    /**
     * @param  array<string, array<string, mixed>>  $state
     */
    private function saveState(array $state): void
    {
        Cache::put(self::STATE_CACHE_KEY, $state, 86400);
    }
}
