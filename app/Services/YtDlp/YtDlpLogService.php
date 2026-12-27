<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\YtDlp;

/**
 * ============================================================================
 * HOA Downloader — Dedicated Redacted Log Service for yt-dlp Engine
 * ============================================================================
 * Purpose:
 *   Stores structured JSON-lines execution logs at storage/logs/ytdlp.log so
 *   admins can inspect extraction timings, fallback triggers, binary updates,
 *   and errors directly from /admin#ytdlp without tailing raw server logs.
 *
 * Security / Key Invariants:
 *   - Strictly redacts proxy credentials (user:pass@host), cookies, PO tokens,
 *     and sensitive query parameters before writing to disk.
 *   - Automatically caps entries to prevent unbounded disk growth on shared hosting.
 *
 * Related Files:
 *   - app/Services/YtDlp/YtDlpService.php
 *   - app/Http/Controllers/Admin/YtDlpAdminController.php
 *   - resources/views/admin/dashboard.ytdlp.blade.php
 * ============================================================================
 */
class YtDlpLogService
{
    private const DEFAULT_REL_PATH = 'logs/ytdlp.log';

    public function __construct(
        private ?string $logPath = null,
    ) {
        $this->logPath ??= storage_path(self::DEFAULT_REL_PATH);
    }

    // ------------------------------------------------------------------------
    // 1. Secret Redaction
    // ------------------------------------------------------------------------
    public function redact(string $input): string
    {
        if ($input === '') {
            return '';
        }

        // Mask proxy/URL basic auth: scheme://user:pass@host -> scheme://user:****@host
        $out = (string) preg_replace('/([a-z][a-z0-9+\-.]*:\/\/[^\/\s:@]+):([^\/\s@]+)@/i', '$1:****@', $input);

        // Mask Cookie headers & cookie tokens
        $out = (string) preg_replace('/(cookie\s*[:=]\s*)[^\r\n"]+/i', '$1[REDACTED]', $out);
        $out = (string) preg_replace('/((?:ndus|SAPISID|HSID|SSID|SID|__Secure-[A-Za-z0-9_]+|phpsessid|sessionid)=)[^;\s&"\']+/i', '$1[REDACTED]', $out);

        // Mask sensitive query parameters (pot, signature, sig, key, token, api_key)
        $out = (string) preg_replace('/([?&](?:pot|signature|sig|lsig|api_key|key|token|auth)=)[^&\s"\']+/i', '$1[REDACTED]', $out);

        return mb_substr($out, 0, 1200);
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function redactContext(array $context): array
    {
        $clean = [];
        foreach ($context as $k => $v) {
            if (is_string($k) && preg_match('/cookie|secret|password|token|authorization/i', $k) === 1) {
                $clean[$k] = '[REDACTED]';

                continue;
            }
            if (is_string($v)) {
                $clean[$k] = $this->redact($v);
            } elseif (is_array($v)) {
                $clean[$k] = $this->redactContext($v);
            } else {
                $clean[$k] = $v;
            }
        }

        return $clean;
    }

    // ------------------------------------------------------------------------
    // 2. Append, Rotate & Read Entries
    // ------------------------------------------------------------------------
    /**
     * @param  array<string, mixed>  $context
     */
    public function record(string $level, string $platform, string $action, string $message, array $context = [], ?int $durationMs = null): void
    {
        if (! (bool) config('terabox.ytdlp.log_enabled', true)) {
            return;
        }

        $dir = dirname($this->logPath);
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $entry = [
            'ts' => now()->toDateTimeString(),
            'level' => strtoupper(trim($level) ?: 'INFO'),
            'platform' => strtolower(trim($platform) ?: 'system'),
            'action' => trim($action) ?: 'exec',
            'duration_ms' => $durationMs,
            'message' => $this->redact($message),
            'context' => $this->redactContext($context),
        ];

        $line = json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($line === false) {
            return;
        }

        @file_put_contents($this->logPath, $line.PHP_EOL, FILE_APPEND | LOCK_EX);
        $this->trimIfNeeded(max(20, min(500, (int) config('terabox.ytdlp.max_log_entries', 150))));
    }

    /**
     * Return newest-first log entries and quick summary counters.
     *
     * @return array{path: string, total: int, info: int, warnings: int, errors: int, entries: list<array<string, mixed>>}
     */
    public function read(int $limit = 100): array
    {
        if (! is_file($this->logPath)) {
            return [
                'path' => $this->logPath,
                'total' => 0,
                'info' => 0,
                'warnings' => 0,
                'errors' => 0,
                'entries' => [],
            ];
        }

        $lines = @file($this->logPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (! is_array($lines)) {
            return [
                'path' => $this->logPath,
                'total' => 0,
                'info' => 0,
                'warnings' => 0,
                'errors' => 0,
                'entries' => [],
            ];
        }

        $entries = [];
        $info = 0;
        $warnings = 0;
        $errors = 0;

        for ($i = count($lines) - 1; $i >= 0; $i--) {
            $decoded = json_decode($lines[$i], true);
            if (! is_array($decoded)) {
                continue;
            }
            $lvl = strtoupper((string) ($decoded['level'] ?? 'INFO'));
            if ($lvl === 'ERROR' || $lvl === 'CRITICAL') {
                $errors++;
            } elseif ($lvl === 'WARNING' || $lvl === 'WARN') {
                $warnings++;
            } else {
                $info++;
            }
            if (count($entries) < $limit) {
                $entries[] = $decoded;
            }
        }

        return [
            'path' => $this->logPath,
            'total' => $info + $warnings + $errors,
            'info' => $info,
            'warnings' => $warnings,
            'errors' => $errors,
            'entries' => $entries,
        ];
    }

    public function clear(): void
    {
        if (is_file($this->logPath)) {
            @file_put_contents($this->logPath, '');
        }
    }

    private function trimIfNeeded(int $maxEntries): void
    {
        $lines = @file($this->logPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (! is_array($lines) || count($lines) <= $maxEntries + 25) {
            return;
        }
        $keep = array_slice($lines, -$maxEntries);
        @file_put_contents($this->logPath, implode(PHP_EOL, $keep).PHP_EOL, LOCK_EX);
    }
}
