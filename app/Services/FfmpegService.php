<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services;

use App\Exceptions\TeraboxException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FfmpegService
{
    /**
     * @var array<string, array{mime: string, args: list<string>}>
     */
    private const FORMAT_PROFILES = [
        'mp3' => ['mime' => 'audio/mpeg', 'args' => ['-vn', '-c:a', 'libmp3lame']],
        'm4a' => ['mime' => 'audio/mp4', 'args' => ['-vn', '-c:a', 'aac', '-b:a', '192k', '-movflags', '+faststart']],
        'opus' => ['mime' => 'audio/opus', 'args' => ['-vn', '-c:a', 'libopus', '-b:a', '160k']],
        'wav' => ['mime' => 'audio/wav', 'args' => ['-vn', '-c:a', 'pcm_s16le']],
        'mp4' => ['mime' => 'video/mp4', 'args' => ['-c:v', 'copy', '-c:a', 'aac', '-movflags', '+faststart']],
        'mkv' => ['mime' => 'video/x-matroska', 'args' => ['-c', 'copy']],
        'webm' => ['mime' => 'video/webm', 'args' => ['-c:v', 'libvpx-vp9', '-crf', '32', '-b:v', '0', '-c:a', 'libopus']],
        'avi' => ['mime' => 'video/x-msvideo', 'args' => ['-c:v', 'mpeg4', '-q:v', '4', '-c:a', 'mp3']],
        'mov' => ['mime' => 'video/quicktime', 'args' => ['-c', 'copy', '-movflags', '+faststart']],
    ];

    /**
     * Locate a usable FFmpeg binary configured in .env or bundled inside the project.
     */
    public function resolveBinaryPath(): ?string
    {
        $candidates = [];
        $configured = config('terabox.ffmpeg_path');
        if (is_string($configured) && trim($configured) !== '') {
            $candidates[] = trim($configured);
        }

        $candidates[] = base_path('bin/ffmpeg');
        $candidates[] = base_path('bin/ffmpeg.exe');
        $candidates[] = storage_path('bin/ffmpeg');
        $candidates[] = storage_path('bin/ffmpeg.exe');
        $candidates[] = '/usr/bin/ffmpeg';
        $candidates[] = '/usr/local/bin/ffmpeg';

        foreach (array_unique($candidates) as $candidate) {
            if (! is_file($candidate)) {
                continue;
            }
            if (DIRECTORY_SEPARATOR === '/' && ! is_executable($candidate)) {
                continue;
            }

            return $candidate;
        }

        return null;
    }

    /**
     * Check whether PHP can spawn external processes (often disabled on shared hosting).
     */
    public function canExecuteProcesses(): bool
    {
        if (! function_exists('proc_open')) {
            return false;
        }

        $disabled = (string) ini_get('disable_functions');
        if ($disabled !== '') {
            $list = array_map('trim', explode(',', strtolower($disabled)));
            if (in_array('proc_open', $list, true)) {
                return false;
            }
        }

        return true;
    }

    public function isServerReady(): bool
    {
        if (config('terabox.ffmpeg_mode', 'auto') === 'browser_wasm') {
            return false;
        }

        return $this->resolveBinaryPath() !== null && $this->canExecuteProcesses();
    }

    /**
     * Check whether self-hosted browser ffmpeg.wasm assets are installed in public/vendor/ffmpeg.
     */
    public function isBrowserWasmReady(): bool
    {
        if (config('terabox.ffmpeg_mode', 'auto') === 'server') {
            return false;
        }

        return is_file(public_path('vendor/ffmpeg/ffmpeg.js'))
            && is_file(public_path('vendor/ffmpeg/ffmpeg-core.js'))
            && is_file(public_path('vendor/ffmpeg/ffmpeg-core.wasm'));
    }

    /**
     * @return array{
     *     server_ready: bool,
     *     binary_path: ?string,
     *     proc_open_available: bool,
     *     browser_wasm_ready: bool,
     *     mode: string
     * }
     */
    public function status(): array
    {
        $binary = $this->resolveBinaryPath();
        $procOpen = $this->canExecuteProcesses();
        $pref = (string) config('terabox.ffmpeg_mode', 'auto');
        $serverReady = $pref !== 'browser_wasm' && $binary !== null && $procOpen;
        $browserReady = $pref !== 'server' && is_file(public_path('vendor/ffmpeg/ffmpeg.js'))
            && is_file(public_path('vendor/ffmpeg/ffmpeg-core.js'))
            && is_file(public_path('vendor/ffmpeg/ffmpeg-core.wasm'));

        $mode = match (true) {
            $serverReady && $browserReady => 'hybrid',
            $serverReady => 'server',
            $browserReady => 'browser_wasm',
            default => 'unavailable',
        };

        return [
            'server_ready' => $serverReady,
            'binary_path' => $binary,
            'proc_open_available' => $procOpen,
            'browser_wasm_ready' => $browserReady,
            'mode' => $mode,
        ];
    }

    public function isSupportedTargetFormat(string $format): bool
    {
        return array_key_exists(strtolower(trim($format)), self::FORMAT_PROFILES);
    }

    public function mimeForFormat(string $format): string
    {
        $key = strtolower(trim($format));

        return self::FORMAT_PROFILES[$key]['mime'] ?? 'application/octet-stream';
    }

    /**
     * Parse and validate optional clip range bounds (`seconds`, `MM:SS`, or `HH:MM:SS`).
     *
     * @return array{start: ?int, end: ?int}
     */
    public function normalizeClipRange(mixed $rawStart, mixed $rawEnd): array
    {
        $start = $this->parseClipTime($rawStart, 'start');
        $end = $this->parseClipTime($rawEnd, 'end');

        if ($start !== null && $end !== null && $end <= $start) {
            throw new TeraboxException('Clip end time must be greater than start time.', 422, null, 'invalid_clip_range');
        }

        return ['start' => $start, 'end' => $end];
    }

    private function parseClipTime(mixed $value, string $label): ?int
    {
        if ($value === null) {
            return null;
        }
        $str = trim((string) $value);
        if ($str === '') {
            return null;
        }
        if (preg_match('/^-?\d+(?:\.\d+)?$/', $str) === 1) {
            $num = (int) floor((float) $str);
            if ($num < 0) {
                throw new TeraboxException("Clip {$label} time cannot be negative.", 422, null, 'invalid_clip_range');
            }

            return $num;
        }
        if (preg_match('/^(\d{1,3}):([0-5]?\d)(?::([0-5]?\d))?$/', $str, $m) === 1) {
            $seconds = isset($m[3]) && $m[3] !== ''
                ? ((int) $m[1] * 3600) + ((int) $m[2] * 60) + (int) $m[3]
                : ((int) $m[1] * 60) + (int) $m[2];

            return max(0, $seconds);
        }

        throw new TeraboxException("Invalid clip {$label} time format. Use seconds (e.g. 90) or HH:MM:SS (e.g. 01:30:00).", 422, null, 'invalid_clip_range');
    }

    public function appendClipSuffixToFilename(string $filename, ?int $startSec, ?int $endSec): string
    {
        if ($startSec === null && $endSec === null) {
            return $filename;
        }
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        $base = pathinfo($filename, PATHINFO_FILENAME) ?: 'media';
        $tag = ($startSec !== null && $endSec !== null)
            ? "clip_{$startSec}s-{$endSec}s"
            : ($startSec !== null ? "clip_from{$startSec}s" : "clip_0s-{$endSec}s");

        return $ext !== '' ? "{$base}_{$tag}.{$ext}" : "{$base}_{$tag}";
    }

    /**
     * Convert an upstream media URL via server FFmpeg and stream the transcoded file.
     * Supports fast input-seeking clip downloads (`startSec` -> `endSec`) without buffering 10h+ files.
     *
     * @param  array<string, string>  $headers
     */
    public function streamTranscodeResponse(
        string $sourceUrl,
        string $filename,
        string $targetFormat,
        array $headers = [],
        ?string $bitrate = null,
        ?int $startSec = null,
        ?int $endSec = null,
    ): StreamedResponse {
        $binary = $this->resolveBinaryPath();
        if (! $this->isServerReady() || $binary === null) {
            throw new TeraboxException(
                'Server FFmpeg is unavailable on this host. Use browser FFmpeg WASM mode instead.',
                503,
                null,
                'ffmpeg_unavailable',
            );
        }

        $format = strtolower(trim($targetFormat));
        if (! isset(self::FORMAT_PROFILES[$format])) {
            throw new TeraboxException("Unsupported target format: {$targetFormat}", 400, null, 'invalid_parameter');
        }

        $clip = $this->normalizeClipRange($startSec, $endSec);
        $startSec = $clip['start'];
        $endSec = $clip['end'];
        $hasClip = $startSec !== null || $endSec !== null;

        $profile = self::FORMAT_PROFILES[$format];
        $safeFilename = $this->appendClipSuffixToFilename(str_replace(['"', "\r", "\n", '\\', '/'], '_', $filename), $startSec, $endSec);
        $isHlsInput = (bool) preg_match('/\.m3u8(?:$|\?)/i', $sourceUrl);
        $streamableFormats = ['mp3' => 'mp3', 'opus' => 'opus', 'wav' => 'wav', 'mkv' => 'matroska'];
        if ($hasClip) {
            $streamableFormats['mp4'] = 'mp4';
            $streamableFormats['mov'] = 'mov';
        }

        // Live stdout streaming for long/5h+ MP3, Opus, WAV, MKV & clipped MP4/MOV (zero /tmp disk bloat, instant start)
        if (isset($streamableFormats[$format]) && str_starts_with(strtolower($sourceUrl), 'http')) {
            return $this->streamLiveTranscode($binary, $sourceUrl, $safeFilename, $format, $streamableFormats[$format], $profile, $headers, $bitrate, $isHlsInput, $startSec, $endSec);
        }

        $tempIn = tempnam(sys_get_temp_dir(), 'hoa_in_');
        $tempOutBase = tempnam(sys_get_temp_dir(), 'hoa_out_');
        if ($tempIn === false || $tempOutBase === false) {
            throw new TeraboxException('Unable to allocate temporary workspace for transcoding.', 500, null, 'internal_error');
        }
        @unlink($tempOutBase);
        $tempOut = "{$tempOutBase}.{$format}";

        try {
            if (function_exists('set_time_limit')) {
                @set_time_limit(0);
            }
            if ($isHlsInput) {
                $cmd = [
                    $binary, '-y', '-hide_banner', '-loglevel', 'error',
                    '-allowed_extensions', 'ALL',
                    '-protocol_whitelist', 'file,http,https,tcp,tls,crypto',
                ];
                if (! empty($headers['Referer'])) {
                    $cmd[] = '-headers';
                    $cmd[] = "Referer: {$headers['Referer']}\r\n";
                }
                if ($startSec !== null && $startSec > 0) {
                    array_push($cmd, '-ss', (string) $startSec);
                }
                $cmd[] = '-i';
                $cmd[] = $sourceUrl;
            } else {
                $resp = Http::withHeaders($headers)
                    ->withOptions([
                        'verify' => (bool) config('terabox.verify_ssl', true),
                        'sink' => $tempIn,
                    ])
                    ->timeout(max(300, (int) config('terabox.timeout', 25) * 12))
                    ->get($sourceUrl);

                if (! $resp->successful() || ! is_file($tempIn) || filesize($tempIn) === 0) {
                    throw new TeraboxException("Failed to fetch upstream media for conversion (HTTP {$resp->status()}).", 502, null, 'upstream_unavailable');
                }

                $cmd = [$binary, '-y', '-hide_banner', '-loglevel', 'error'];
                if ($startSec !== null && $startSec > 0) {
                    array_push($cmd, '-ss', (string) $startSec);
                }
                array_push($cmd, '-i', $tempIn);
            }
            foreach ($profile['args'] as $arg) {
                $cmd[] = $arg;
            }
            if ($format === 'mp3') {
                $kbps = preg_replace('/\D+/', '', (string) ($bitrate ?? '192')) ?: '192';
                $cmd[] = '-b:a';
                $cmd[] = "{$kbps}k";
            }
            if ($endSec !== null) {
                array_push($cmd, '-t', (string) max(1, $endSec - ($startSec ?? 0)));
            }
            $cmd[] = $tempOut;

            $descriptors = [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];

            $process = @proc_open($cmd, $descriptors, $pipes);
            if (! is_resource($process)) {
                throw new TeraboxException('Unable to launch FFmpeg process.', 500, null, 'ffmpeg_failed');
            }

            fclose($pipes[0]);
            stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            $stderr = trim((string) stream_get_contents($pipes[2]));
            fclose($pipes[2]);
            $exitCode = proc_close($process);

            if ($exitCode !== 0 || ! is_file($tempOut) || filesize($tempOut) === 0) {
                throw new TeraboxException('FFmpeg conversion failed: '.($stderr !== '' ? $stderr : "exit code {$exitCode}"), 502, null, 'ffmpeg_failed');
            }

            $outputSize = (int) filesize($tempOut);
        } catch (\Throwable $e) {
            @unlink($tempIn);
            @unlink($tempOut);
            throw $e;
        }

        return new StreamedResponse(function () use ($tempIn, $tempOut): void {
            try {
                $handle = fopen($tempOut, 'rb');
                if ($handle !== false) {
                    while (! feof($handle)) {
                        echo fread($handle, 65536);
                        if (function_exists('flush')) {
                            flush();
                        }
                    }
                    fclose($handle);
                }
            } finally {
                @unlink($tempIn);
                @unlink($tempOut);
            }
        }, 200, [
            'Content-Type' => $profile['mime'],
            'Accept-Ranges' => 'none',
            'X-HOA-Resumable' => '0',
            'X-HOA-Stream-Mode' => 'live-transcode',
            'Content-Length' => (string) $outputSize,
            'X-Total-Bytes' => (string) $outputSize,
            'Access-Control-Expose-Headers' => 'Content-Length, Accept-Ranges, X-Total-Bytes, X-HOA-Resumable, X-HOA-Stream-Mode',
            'Content-Disposition' => "attachment; filename=\"{$safeFilename}\"",
            'Cache-Control' => 'private, no-store',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * Stream FFmpeg output directly to stdout (pipe:1) so long/5h+ MP3/Opus/WAV/MKV
     * conversions start instantly with zero /tmp disk bloat.
     *
     * @param  array{mime: string, args: list<string>}  $profile
     * @param  array<string, string>  $headers
     */
    private function streamLiveTranscode(
        string $binary,
        string $sourceUrl,
        string $safeFilename,
        string $format,
        string $muxerFormat,
        array $profile,
        array $headers,
        ?string $bitrate,
        bool $isHlsInput,
        ?int $startSec = null,
        ?int $endSec = null,
    ): StreamedResponse {
        $cmd = [$binary, '-y', '-hide_banner', '-loglevel', 'error'];
        if ($isHlsInput) {
            array_push($cmd, '-allowed_extensions', 'ALL', '-protocol_whitelist', 'file,http,https,tcp,tls,crypto');
        } else {
            array_push($cmd, '-reconnect', '1', '-reconnect_streamed', '1', '-reconnect_delay_max', '5');
        }

        $headerLines = '';
        foreach (['User-Agent', 'Referer', 'Origin', 'Cookie'] as $hdr) {
            if (! empty($headers[$hdr])) {
                $headerLines .= "{$hdr}: ".str_replace(["\r", "\n"], '', $headers[$hdr])."\r\n";
            }
        }
        if ($headerLines !== '') {
            array_push($cmd, '-headers', $headerLines);
        }
        if ($startSec !== null && $startSec > 0) {
            array_push($cmd, '-ss', (string) $startSec);
        }

        array_push($cmd, '-i', $sourceUrl);
        foreach ($profile['args'] as $arg) {
            if (in_array($muxerFormat, ['mp4', 'mov'], true) && $arg === '+faststart') {
                $cmd[] = 'frag_keyframe+empty_moov+default_base_moof';

                continue;
            }
            $cmd[] = $arg;
        }
        if ($format === 'mp3') {
            $kbps = preg_replace('/\D+/', '', (string) ($bitrate ?? '192')) ?: '192';
            array_push($cmd, '-b:a', "{$kbps}k");
        }
        if ($endSec !== null) {
            array_push($cmd, '-t', (string) max(1, $endSec - ($startSec ?? 0)));
        }
        array_push($cmd, '-f', $muxerFormat, 'pipe:1');

        $liveHeaders = [
            'Content-Type' => $profile['mime'],
            'Accept-Ranges' => 'none',
            'X-HOA-Resumable' => '0',
            'Content-Disposition' => "attachment; filename=\"{$safeFilename}\"",
            'Cache-Control' => 'private, no-store',
            'X-Accel-Buffering' => 'no',
            'X-HOA-Stream-Mode' => 'live-transcode',
            'Access-Control-Expose-Headers' => 'Content-Length, Accept-Ranges, X-Total-Bytes, X-HOA-Resumable, X-HOA-Stream-Mode, X-HOA-Clip-Range',
        ];
        if ($startSec !== null || $endSec !== null) {
            $liveHeaders['X-HOA-Clip-Range'] = ($startSec ?? 0).'-'.($endSec ?? 'end');
        }

        return new StreamedResponse(static function () use ($cmd): void {
            if (function_exists('set_time_limit')) {
                @set_time_limit(0);
            }
            $pipes = [];
            $process = @proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            if (! is_resource($process)) {
                return;
            }
            fclose($pipes[0]);
            stream_set_blocking($pipes[2], false);
            try {
                while (! feof($pipes[1]) && ! connection_aborted()) {
                    $chunk = fread($pipes[1], 65536);
                    if ($chunk === false || $chunk === '') {
                        if (connection_aborted()) {
                            break;
                        }
                        usleep(10000);

                        continue;
                    }
                    echo $chunk;
                    if (function_exists('flush')) {
                        flush();
                    }
                }
            } finally {
                fclose($pipes[1]);
                fclose($pipes[2]);
                if (connection_aborted()) {
                    @proc_terminate($process);
                }
                @proc_close($process);
            }
        }, 200, $liveHeaders);
    }

    /**
     * Live-mux a separate video-only stream (e.g. YouTube 1080p/2K/4K/8K or Facebook DASH)
     * with its best native audio track directly to stdout (`pipe:1`) as fragmented MP4.
     * Uses lossless `-c:a copy` when the audio track is already AAC/M4A, else transcodes audio to AAC.
     *
     * @param  array<string, string>  $headers
     */
    public function streamMuxResponse(
        string $videoUrl,
        string $audioUrl,
        string $filename,
        array $headers = [],
        bool $copyAudio = false,
        ?int $startSec = null,
        ?int $endSec = null,
    ): StreamedResponse {
        $binary = $this->resolveBinaryPath();
        if (! $this->isServerReady() || $binary === null) {
            throw new TeraboxException(
                'Server FFmpeg is unavailable on this host. Use browser FFmpeg WASM mux fallback instead.',
                503,
                null,
                'ffmpeg_unavailable',
            );
        }

        $clip = $this->normalizeClipRange($startSec, $endSec);
        $startSec = $clip['start'];
        $endSec = $clip['end'];

        $safeBase = pathinfo(str_replace(['"', "\r", "\n", '\\', '/'], '_', $filename), PATHINFO_FILENAME) ?: 'video_hd';
        $safeFilename = $this->appendClipSuffixToFilename("{$safeBase}.mp4", $startSec, $endSec);
        $headerLines = '';
        foreach (['User-Agent', 'Referer', 'Origin', 'Cookie'] as $hdr) {
            if (! empty($headers[$hdr])) {
                $headerLines .= "{$hdr}: ".str_replace(["\r", "\n"], '', $headers[$hdr])."\r\n";
            }
        }

        $cmd = [$binary, '-y', '-hide_banner', '-loglevel', 'error'];
        foreach ([$videoUrl, $audioUrl] as $inputUrl) {
            array_push($cmd, '-reconnect', '1', '-reconnect_streamed', '1', '-reconnect_delay_max', '5');
            if ($headerLines !== '') {
                array_push($cmd, '-headers', $headerLines);
            }
            if ($startSec !== null && $startSec > 0) {
                array_push($cmd, '-ss', (string) $startSec);
            }
            array_push($cmd, '-i', $inputUrl);
        }

        array_push(
            $cmd,
            '-map', '0:v:0',
            '-map', '1:a:0',
            '-c:v', 'copy',
            '-c:a', $copyAudio ? 'copy' : 'aac',
        );
        if (! $copyAudio) {
            array_push($cmd, '-b:a', '192k');
        }
        if ($endSec !== null) {
            array_push($cmd, '-t', (string) max(1, $endSec - ($startSec ?? 0)));
        }
        array_push($cmd, '-shortest', '-movflags', 'frag_keyframe+empty_moov+default_base_moof', '-f', 'mp4', 'pipe:1');

        $muxHeaders = [
            'Content-Type' => 'video/mp4',
            'Accept-Ranges' => 'none',
            'X-HOA-Resumable' => '0',
            'X-HOA-Stream-Mode' => 'live-mux',
            'Access-Control-Expose-Headers' => 'Content-Length, Accept-Ranges, X-Total-Bytes, X-HOA-Resumable, X-HOA-Stream-Mode, X-HOA-Clip-Range',
            'Content-Disposition' => "attachment; filename=\"{$safeFilename}\"",
            'Cache-Control' => 'private, no-store',
            'X-Accel-Buffering' => 'no',
        ];
        if ($startSec !== null || $endSec !== null) {
            $muxHeaders['X-HOA-Clip-Range'] = ($startSec ?? 0).'-'.($endSec ?? 'end');
        }

        return new StreamedResponse(static function () use ($cmd): void {
            if (function_exists('set_time_limit')) {
                @set_time_limit(0);
            }
            while (ob_get_level() > 0) {
                @ob_end_flush();
            }
            $pipes = [];
            $process = @proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            if (! is_resource($process)) {
                return;
            }
            fclose($pipes[0]);
            stream_set_blocking($pipes[2], false);
            try {
                while (! feof($pipes[1]) && ! connection_aborted()) {
                    $chunk = fread($pipes[1], 65536);
                    if ($chunk === false || $chunk === '') {
                        if (connection_aborted()) {
                            break;
                        }
                        usleep(10000);

                        continue;
                    }
                    echo $chunk;
                    if (function_exists('flush')) {
                        flush();
                    }
                }
            } finally {
                $status = @proc_get_status($process);
                if (is_array($status) && ! empty($status['running'])) {
                    @proc_terminate($process);
                }
                fclose($pipes[1]);
                fclose($pipes[2]);
                @proc_close($process);
            }
        }, 200, $muxHeaders);
    }
}
