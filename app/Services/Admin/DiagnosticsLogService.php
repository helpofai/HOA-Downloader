<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\Admin;

class DiagnosticsLogService
{
    /**
     * Read and redact the latest diagnostic entries from storage/logs/laravel.log.
     *
     * @return array{
     *     path: string,
     *     exists: bool,
     *     size_bytes: int,
     *     updated_at: ?string,
     *     entries: list<array{timestamp: string, level: string, message: string}>
     * }
     */
    public function read(int $maxEntries = 50): array
    {
        $logPath = storage_path('logs/laravel.log');
        if (! is_file($logPath) || ! is_readable($logPath)) {
            return [
                'path' => $logPath,
                'exists' => false,
                'size_bytes' => 0,
                'updated_at' => null,
                'entries' => [],
            ];
        }

        $size = (int) (filesize($logPath) ?: 0);
        $updated = filemtime($logPath);
        $readBytes = min($size, 262144);
        $raw = '';
        if ($readBytes > 0) {
            $fh = @fopen($logPath, 'rb');
            if ($fh !== false) {
                fseek($fh, -$readBytes, SEEK_END);
                $raw = (string) fread($fh, $readBytes);
                fclose($fh);
            }
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $entries = [];
        foreach (array_reverse($lines) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (! preg_match('/^\[([^\]]+)\]\s+[A-Za-z0-9_.-]+\.(WARNING|ERROR|CRITICAL|ALERT|EMERGENCY|INFO|NOTICE):\s+(.*)$/', $line, $m)) {
                continue;
            }
            $level = strtoupper($m[2]);
            $message = $this->redactSecrets($m[3]);
            $isRelevant = in_array($level, ['WARNING', 'ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'], true)
                || stripos($message, 'TeraBox') !== false
                || stripos($message, 'xHamster') !== false
                || stripos($message, 'relay') !== false;
            if (! $isRelevant) {
                continue;
            }

            $entries[] = [
                'timestamp' => $m[1],
                'level' => $level,
                'message' => mb_substr($message, 0, 1200),
            ];

            if (count($entries) >= $maxEntries) {
                break;
            }
        }

        return [
            'path' => $logPath,
            'exists' => true,
            'size_bytes' => $size,
            'updated_at' => $updated !== false ? date('Y-m-d H:i:s', $updated) : null,
            'entries' => $entries,
        ];
    }

    public function clear(): void
    {
        $logPath = storage_path('logs/laravel.log');
        if (is_file($logPath)) {
            @file_put_contents($logPath, '');
        }
    }

    public function redactSecrets(string $text): string
    {
        $patterns = [
            '/(ndus=)[^;\s"\',}]+/i' => '$1****',
            '/(ndut_fmt=)[^;\s"\',}]+/i' => '$1****',
            '/(X-Relay-Secret[\'"]?\s*[:=]\s*[\'"]?)[^\s"\',}]+/i' => '$1****',
            '/(Bearer\s+)[A-Za-z0-9._-]+/i' => '$1****',
        ];

        return (string) (preg_replace(array_keys($patterns), array_values($patterns), $text) ?? $text);
    }
}
