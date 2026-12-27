<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\Terabox;

class TeraboxHtmlParser
{
    private const VIDEO_EXTENSIONS = [
        'mp4', 'mkv', 'webm', 'mov', 'avi', 'm4v', 'flv', 'wmv', 'ts', '3gp', 'mpeg', 'mpg',
    ];

    private const AUDIO_EXTENSIONS = ['mp3', 'm4a', 'wav', 'flac', 'aac', 'ogg', 'opus'];

    private const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg', 'heic'];

    private const DOCUMENT_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'md', 'csv'];

    private const ARCHIVE_EXTENSIONS = ['zip', 'rar', '7z', 'tar', 'gz', 'apk', 'exe', 'dmg', 'iso'];

    /**
     * Extract jsToken, dp-logid, bdstoken, and yunData fields from TeraBox share HTML.
     *
     * @return array{js_token: ?string, dp_logid: ?string, bdstoken: ?string, shareid: ?string, uk: ?string, sign: ?string, timestamp: ?int, title: ?string, randsk: ?string}
     */
    public function extractTokensFromHtml(string $html): array
    {
        $jsToken = null;
        if (preg_match('/fn%28%22([A-Fa-f0-9]{20,})%22%29/', $html, $m)) {
            $jsToken = $m[1];
        } elseif (preg_match('/fn\("([A-Fa-f0-9]{20,})"\)/', $html, $m)) {
            $jsToken = $m[1];
        } elseif (preg_match('/"jsToken"\s*:\s*"([^"]+)"/', $html, $m)) {
            $jsToken = $m[1];
        } elseif (preg_match('/jsToken\s*=\s*[\'"]([^\'"]+)[\'"]/', $html, $m)) {
            $jsToken = $m[1];
        }

        $dpLogId = null;
        if (preg_match('/dp-logid=([0-9]+)/', $html, $m)) {
            $dpLogId = $m[1];
        } elseif (preg_match('/"dp_logid"\s*:\s*"?([0-9]+)"?/', $html, $m)) {
            $dpLogId = $m[1];
        }

        $bdstoken = null;
        if (preg_match('/"bdstoken"\s*:\s*"([^"]*)"/', $html, $m)) {
            $bdstoken = $m[1] !== '' ? $m[1] : null;
        }

        $shareId = null;
        if (preg_match('/"shareid"\s*:\s*"?([0-9]+)"?/', $html, $m)) {
            $shareId = $m[1];
        } elseif (preg_match('/"share_id"\s*:\s*"?([0-9]+)"?/', $html, $m)) {
            $shareId = $m[1];
        }

        $uk = null;
        if (preg_match('/"uk"\s*:\s*"?([1-9][0-9]*)"?/', $html, $m)) {
            $uk = $m[1];
        }

        $sign = null;
        if (preg_match('/"sign"\s*:\s*"([^"]+)"/', $html, $m)) {
            $sign = $m[1];
        }

        $timestamp = null;
        if (preg_match('/"timestamp"\s*:\s*([0-9]+)/', $html, $m)) {
            $timestamp = (int) $m[1];
        }

        $title = null;
        if (preg_match('/"title"\s*:\s*"([^"]+)"/', $html, $m)) {
            $title = $m[1];
        }

        $randsk = null;
        $initialState = $this->extractInitialStateJson($html);
        if (is_array($initialState)) {
            $shareInfo = $initialState['pinia']['share']['shareInfo'] ?? $initialState['shareinfo'] ?? null;
            if (is_array($shareInfo)) {
                $shareId = $shareId ?: (! empty($shareInfo['shareid']) ? (string) $shareInfo['shareid'] : null);
                $stateUk = isset($shareInfo['uk']) ? (string) $shareInfo['uk'] : '';
                if ($stateUk !== '' && $stateUk !== '0') {
                    $uk = $stateUk;
                }
                $sign = $sign ?: (! empty($shareInfo['sign']) ? (string) $shareInfo['sign'] : null);
                $timestamp = $timestamp ?: (! empty($shareInfo['timestamp']) ? (int) $shareInfo['timestamp'] : null);
                if (! empty($shareInfo['randsk']) && is_string($shareInfo['randsk'])) {
                    $randsk = urldecode($shareInfo['randsk']);
                }
            }
        }

        return [
            'js_token' => $jsToken,
            'dp_logid' => $dpLogId,
            'bdstoken' => $bdstoken,
            'shareid' => $shareId,
            'uk' => $uk,
            'sign' => $sign,
            'timestamp' => $timestamp,
            'title' => $title,
            'randsk' => $randsk,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function extractInitialStateJson(string $html): ?array
    {
        foreach (['window.__INITIAL_STATE__', '__INITIAL_STATE__', 'window.__REDUX_STATE__'] as $marker) {
            $pos = strpos($html, $marker);
            if ($pos === false) {
                continue;
            }

            $eq = strpos($html, '=', $pos + strlen($marker));
            if ($eq === false) {
                continue;
            }

            $start = strcspn($html, '{[', $eq + 1);
            $openPos = $eq + 1 + $start;
            if (! isset($html[$openPos])) {
                continue;
            }

            $raw = $this->sliceBalancedJson($html, $openPos);
            if ($raw === null) {
                continue;
            }

            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    public function sliceBalancedJson(string $source, int $from): ?string
    {
        $open = $source[$from] ?? '';
        if ($open !== '{' && $open !== '[') {
            return null;
        }
        $close = $open === '{' ? '}' : ']';

        $depth = 0;
        $inString = false;
        $escaped = false;
        $len = strlen($source);

        for ($i = $from; $i < $len; $i++) {
            $ch = $source[$i];
            if ($inString) {
                if ($escaped) {
                    $escaped = false;
                } elseif ($ch === '\\') {
                    $escaped = true;
                } elseif ($ch === '"') {
                    $inString = false;
                }

                continue;
            }

            if ($ch === '"') {
                $inString = true;
            } elseif ($ch === $open) {
                $depth++;
            } elseif ($ch === $close) {
                $depth--;
                if ($depth === 0) {
                    return substr($source, $from, $i - $from + 1);
                }
            }
        }

        return null;
    }

    /**
     * Shape-agnostic graph search for file objects inside WAP __INITIAL_STATE__.
     *
     * @param  array<mixed>  $node
     * @return list<array<string, mixed>>
     */
    public function collectRawFilesFromGraph(array $node, int $depth = 0): array
    {
        if ($depth > 8) {
            return [];
        }

        $found = [];
        foreach ($node as $value) {
            if (! is_array($value)) {
                continue;
            }
            if (isset($value['fs_id']) && (isset($value['server_filename']) || isset($value['filename']))) {
                $found[] = $value;
            } else {
                $nested = $this->collectRawFilesFromGraph($value, $depth + 1);
                if ($nested !== []) {
                    array_push($found, ...$nested);
                }
            }
        }

        return $found;
    }

    /**
     * @param  array<mixed>  $node
     * @return array{shareid?: string, uk?: string, sign?: string, timestamp?: int}
     */
    public function extractShareRecordFromGraph(array $node, int $depth = 0): array
    {
        if ($depth > 8) {
            return [];
        }

        $record = [];
        if (isset($node['shareid']) || isset($node['share_id'])) {
            $record['shareid'] = (string) ($node['shareid'] ?? $node['share_id']);
        }
        if (isset($node['uk'])) {
            $record['uk'] = (string) $node['uk'];
        }
        if (isset($node['sign'])) {
            $record['sign'] = (string) $node['sign'];
        }
        if (isset($node['timestamp'])) {
            $record['timestamp'] = (int) $node['timestamp'];
        }

        if (! empty($record['shareid']) && ! empty($record['sign'])) {
            return $record;
        }

        foreach ($node as $value) {
            if (is_array($value)) {
                $nested = $this->extractShareRecordFromGraph($value, $depth + 1);
                $record = array_merge($nested, $record);
            }
        }

        return $record;
    }

    /**
     * @param  array<mixed>|null  $initialState
     * @param  array<string, mixed>  $tokens
     * @return array<string, mixed>|null
     */
    public function listFromInitialState(?array $initialState, array $tokens): ?array
    {
        if (! is_array($initialState)) {
            return null;
        }

        $stateFiles = $this->collectRawFilesFromGraph($initialState);
        $deduped = [];
        foreach ($stateFiles as $item) {
            $fid = (string) ($item['fs_id'] ?? '');
            if ($fid !== '' && ! isset($deduped[$fid])) {
                $deduped[$fid] = $item;
            }
        }

        if ($deduped === []) {
            return null;
        }

        $stateShare = $this->extractShareRecordFromGraph($initialState);

        return [
            'errno' => 0,
            'share_id' => $stateShare['shareid'] ?? ($tokens['shareid'] ?? ''),
            'uk' => $stateShare['uk'] ?? ($tokens['uk'] ?? ''),
            'sign' => $stateShare['sign'] ?? ($tokens['sign'] ?? ''),
            'timestamp' => $stateShare['timestamp'] ?? ($tokens['timestamp'] ?? 0),
            'list' => array_values($deduped),
            'has_more' => false,
        ];
    }

    public function looksLikeVerifyChallenge(string $body): bool
    {
        return str_contains($body, 'need verify') || str_contains($body, 'dragdrop')
            || str_contains($body, '400141') || str_contains($body, '4000020');
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    public function normalizeFileEntry(array $item, string $dlink, ?string $directUrl): array
    {
        $filename = (string) ($item['server_filename'] ?? $item['filename'] ?? 'unnamed');
        $isDir = (bool) ((int) ($item['isdir'] ?? 0) === 1);
        $rawPath = trim(str_replace('\\', '/', (string) ($item['path'] ?? '')));
        if ($rawPath === '') {
            $normalizedPath = '/'.$filename;
        } else {
            $normalizedPath = (string) preg_replace('#/+#', '/', '/'.ltrim($rawPath, '/'));
            if ($normalizedPath !== '/') {
                $normalizedPath = rtrim($normalizedPath, '/');
            }
        }
        $size = (int) ($item['size'] ?? 0);
        $categoryId = (int) ($item['category'] ?? 0);
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $isVideo = ! $isDir && ($categoryId === 1 || in_array($ext, self::VIDEO_EXTENSIONS, true));
        $isAudio = ! $isDir && ($categoryId === 2 || in_array($ext, self::AUDIO_EXTENSIONS, true));
        $isImage = ! $isDir && ($categoryId === 3 || in_array($ext, self::IMAGE_EXTENSIONS, true));
        $category = $this->resolveCategoryName($filename, $categoryId, $isDir);
        $modifiedAt = isset($item['server_mtime']) && (int) $item['server_mtime'] > 0
            ? (int) $item['server_mtime']
            : (isset($item['local_mtime']) && (int) $item['local_mtime'] > 0 ? (int) $item['local_mtime'] : null);
        $modifiedFormatted = $modifiedAt !== null ? date('Y-m-d H:i', $modifiedAt) : null;

        $thumbs = is_array($item['thumbs'] ?? null) ? $item['thumbs'] : [];
        $thumb = $thumbs['url3'] ?? $thumbs['url2'] ?? $thumbs['url1'] ?? $thumbs['icon'] ?? null;

        return [
            'fs_id' => (string) ($item['fs_id'] ?? ''),
            'filename' => $filename,
            'file_name' => $filename,
            'path' => $normalizedPath,
            'extension' => $isDir ? null : ($ext !== '' ? $ext : null),
            'size' => $size,
            'size_bytes' => $size,
            'size_formatted' => $isDir ? 'Folder' : $this->formatBytes($size),
            'file_size' => $isDir ? 'Folder' : $this->formatBytes($size),
            'is_dir' => $isDir,
            'is_video' => $isVideo,
            'is_audio' => $isAudio,
            'is_image' => $isImage,
            'mime_type' => $this->guessMimeType($filename, $isDir),
            'category' => $category,
            'category_id' => $categoryId,
            'md5' => $item['md5'] ?? null,
            'thumb' => is_string($thumb) ? $thumb : null,
            'thumbnail' => is_string($thumb) ? $thumb : null,
            'modified_at' => $modifiedAt,
            'modified_formatted' => $modifiedFormatted,
            'dlink' => $dlink !== '' ? $dlink : null,
            'direct_url' => ($directUrl !== null && $directUrl !== '') ? $directUrl : ($dlink !== '' ? $dlink : null),
        ];
    }

    public function resolveRelativeUrl(string $base, string $relative): string
    {
        if (preg_match('#^https?://#i', $relative)) {
            return $relative;
        }

        $baseParts = parse_url($base);
        $scheme = $baseParts['scheme'] ?? 'https';
        $host = $baseParts['host'] ?? 'www.terabox.com';
        $port = ! empty($baseParts['port']) ? ':'.$baseParts['port'] : '';

        if (str_starts_with($relative, '//')) {
            return "{$scheme}:{$relative}";
        }

        if (str_starts_with($relative, '/')) {
            return "{$scheme}://{$host}{$port}{$relative}";
        }

        $dir = dirname($baseParts['path'] ?? '/');
        $dir = $dir === '.' ? '' : rtrim($dir, '/');

        return "{$scheme}://{$host}{$port}{$dir}/{$relative}";
    }

    public function resolveCategoryName(string $filename, int $categoryId, bool $isDir): string
    {
        if ($isDir) {
            return 'directory';
        }

        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if ($categoryId === 1 || in_array($ext, self::VIDEO_EXTENSIONS, true)) {
            return 'video';
        }
        if ($categoryId === 2 || in_array($ext, self::AUDIO_EXTENSIONS, true)) {
            return 'audio';
        }
        if ($categoryId === 3 || in_array($ext, self::IMAGE_EXTENSIONS, true)) {
            return 'image';
        }
        if ($categoryId === 4 || in_array($ext, self::DOCUMENT_EXTENSIONS, true)) {
            return 'document';
        }
        if ($categoryId === 5 || in_array($ext, self::ARCHIVE_EXTENSIONS, true)) {
            return 'application';
        }

        return 'other';
    }

    public function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = (int) floor(log($bytes, 1024));
        $power = min($power, count($units) - 1);

        return number_format($bytes / (1024 ** $power), $power === 0 ? 0 : 2).' '.$units[$power];
    }

    public function guessMimeType(string $filename, bool $isDir): string
    {
        if ($isDir) {
            return 'inode/directory';
        }

        return match (strtolower(pathinfo($filename, PATHINFO_EXTENSION))) {
            'mp4', 'm4v' => 'video/mp4',
            'webm' => 'video/webm',
            'mkv' => 'video/x-matroska',
            'mov' => 'video/quicktime',
            'avi' => 'video/x-msvideo',
            'ts' => 'video/mp2t',
            'flv' => 'video/x-flv',
            'mp3' => 'audio/mpeg',
            'm4a' => 'audio/mp4',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'pdf' => 'application/pdf',
            'zip' => 'application/zip',
            default => 'application/octet-stream',
        };
    }
}
