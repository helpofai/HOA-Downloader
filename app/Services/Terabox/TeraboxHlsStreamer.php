<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services\Terabox;

use App\Services\FfmpegService;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams full playable MP4 (via FFmpeg live `pipe:1`) or MPEG-TS segments
 * from a resolved TeraBox HLS manifest without buffering multi-GB files to disk.
 */
class TeraboxHlsStreamer
{
    public function __construct(
        private readonly TeraboxHtmlParser $parser,
    ) {}

    /**
     * @param  array{body: string, manifest_url: string, origin: string, headers: array<string, string>, filename: string}  $source
     */
    public function streamDownloadResponse(array $source, ?FfmpegService $ffmpeg = null, bool $headOnly = false): StreamedResponse
    {
        $safeBase = pathinfo(str_replace(['"', "\r", "\n", '\\', '/'], '_', $source['filename']), PATHINFO_FILENAME) ?: 'terabox_video';
        $headers = $source['headers'];
        $ua = (string) ($headers['User-Agent'] ?? config('terabox.user_agent', 'Mozilla/5.0'));
        $referer = (string) ($headers['Referer'] ?? $source['origin'].'/');
        $cookie = (string) ($headers['Cookie'] ?? '');

        $binary = (! $headOnly && $ffmpeg !== null && $ffmpeg->isServerReady())
            ? $ffmpeg->resolveBinaryPath()
            : null;

        $segments = [];
        foreach (preg_split('/\r\n|\r|\n/', $source['body']) ?: [] as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $segments[] = $this->parser->resolveRelativeUrl($trimmed, $source['manifest_url']);
        }

        if ($binary !== null && is_file($binary) && $segments !== []) {
            $absManifest = "#EXTM3U\n#EXT-X-VERSION:3\n#EXT-X-TARGETDURATION:15\n";
            foreach ($segments as $seg) {
                $absManifest .= "#EXTINF:10.0,\n{$seg}\n";
            }
            $absManifest .= "#EXT-X-ENDLIST\n";

            return new StreamedResponse(function () use ($binary, $absManifest, $ua, $referer, $cookie): void {
                if (function_exists('set_time_limit')) {
                    @set_time_limit(0);
                }
                while (ob_get_level() > 0) {
                    @ob_end_flush();
                }

                $tmpM3u8 = tempnam(sys_get_temp_dir(), 'hoa_tb_m3u8_');
                if ($tmpM3u8 === false) {
                    return;
                }
                $m3u8File = $tmpM3u8.'.m3u8';
                @unlink($tmpM3u8);
                file_put_contents($m3u8File, $absManifest);

                $hdrBlock = "Referer: {$referer}\r\n";
                if ($cookie !== '') {
                    $hdrBlock .= "Cookie: {$cookie}\r\n";
                }
                $cmd = [
                    $binary, '-y', '-hide_banner', '-loglevel', 'error',
                    '-protocol_whitelist', 'file,http,https,tcp,tls,crypto',
                    '-allowed_extensions', 'ALL',
                    '-user_agent', $ua,
                    '-headers', $hdrBlock,
                    '-i', $m3u8File,
                    '-c', 'copy',
                    '-bsf:a', 'aac_adtstoasc',
                    '-movflags', 'frag_keyframe+empty_moov+default_base_moof',
                    '-f', 'mp4',
                    'pipe:1',
                ];

                $proc = @proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
                try {
                    if (is_resource($proc)) {
                        fclose($pipes[0]);
                        stream_set_blocking($pipes[2], false);
                        try {
                            while (! feof($pipes[1])) {
                                if (function_exists('connection_aborted') && connection_aborted()) {
                                    break;
                                }
                                $chunk = fread($pipes[1], 65536);
                                if ($chunk === false) {
                                    break;
                                }
                                if ($chunk !== '') {
                                    echo $chunk;
                                    if (function_exists('flush')) {
                                        flush();
                                    }
                                }
                            }
                        } finally {
                            $status = @proc_get_status($proc);
                            if (is_array($status) && ! empty($status['running'])) {
                                @proc_terminate($proc);
                            }
                            fclose($pipes[1]);
                            fclose($pipes[2]);
                            @proc_close($proc);
                        }
                    }
                } finally {
                    @unlink($m3u8File);
                }
            }, 200, [
                'Content-Type' => 'video/mp4',
                'Accept-Ranges' => 'none',
                'X-HOA-Resumable' => '0',
                'X-HOA-Stream-Mode' => 'live-hls-mux',
                'Access-Control-Expose-Headers' => 'Content-Length, Accept-Ranges, X-Total-Bytes, X-HOA-Resumable, X-HOA-Stream-Mode',
                'Content-Disposition' => "attachment; filename=\"{$safeBase}.mp4\"",
                'Cache-Control' => 'private, no-store',
                'X-Accel-Buffering' => 'no',
            ]);
        }

        return new StreamedResponse(function () use ($segments, $ua, $referer, $cookie, $headOnly): void {
            if ($headOnly) {
                return;
            }
            if (function_exists('set_time_limit')) {
                @set_time_limit(0);
            }
            while (ob_get_level() > 0) {
                @ob_end_flush();
            }

            $reqHeaders = ["User-Agent: {$ua}", "Referer: {$referer}", 'Accept: */*', 'Connection: keep-alive'];
            if ($cookie !== '') {
                $reqHeaders[] = "Cookie: {$cookie}";
            }
            $ch = curl_init();
            if ($ch === false) {
                return;
            }
            curl_setopt_array($ch, [
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 5,
                CURLOPT_HTTPHEADER => $reqHeaders,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_WRITEFUNCTION => static function (mixed $curl, string $chunk): int {
                    echo $chunk;
                    if (function_exists('flush')) {
                        flush();
                    }

                    return strlen($chunk);
                },
            ]);
            try {
                foreach ($segments as $seg) {
                    if (function_exists('connection_aborted') && connection_aborted()) {
                        break;
                    }
                    curl_setopt($ch, CURLOPT_URL, $seg);
                    curl_exec($ch);
                }
            } finally {
                curl_close($ch);
            }
        }, 200, [
            'Content-Type' => 'video/mp2t',
            'Accept-Ranges' => 'none',
            'X-HOA-Resumable' => '0',
            'X-HOA-Stream-Mode' => 'live-hls-mux',
            'Access-Control-Expose-Headers' => 'Content-Length, Accept-Ranges, X-Total-Bytes, X-HOA-Resumable, X-HOA-Stream-Mode',
            'Content-Disposition' => "attachment; filename=\"{$safeBase}.ts\"",
            'Cache-Control' => 'private, no-store',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
