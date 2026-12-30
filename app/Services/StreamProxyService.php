<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services;

use App\Exceptions\TeraboxException;
use Composer\CaBundle\CaBundle;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StreamProxyService
{
    /**
     * Build a Range-aware StreamedResponse that pipes bytes from TeraBox CDN via cURL
     * without buffering the file in PHP memory, supporting HEAD requests and automatic
     * 403/410 dlink self-healing retry.
     *
     * @param  array<string, string>  $headers
     * @param  (callable(): array{url: string, headers: array<string, string>, force_relay?: bool})|null  $onExpired
     */
    public function createStreamResponse(
        string $sourceUrl,
        string $filename,
        string $mimeType,
        array $headers,
        ?string $rangeHeader = null,
        bool $asAttachment = false,
        bool $headOnly = false,
        ?callable $onExpired = null,
        ?int $contentLength = null,
        bool $forceRelay = false,
    ): StreamedResponse {
        $disposition = $asAttachment ? 'attachment' : 'inline';
        $safeFilename = str_replace(['"', "\r", "\n", '\\', '/'], '_', $filename);
        $isImmutableSegment = ! $asAttachment && (
            in_array(strtolower(explode(';', $mimeType)[0]), ['video/mp2t', 'video/iso.segment'], true)
            || preg_match('/\.(ts|m4s)$/i', $safeFilename) === 1
        );

        $responseHeaders = [
            'Content-Type' => $mimeType,
            'Accept-Ranges' => 'bytes',
            'Content-Disposition' => "{$disposition}; filename=\"{$safeFilename}\"",
            'X-Accel-Buffering' => 'no',
            'Cache-Control' => $isImmutableSegment ? 'private, max-age=300' : 'private, no-store',
            'Access-Control-Expose-Headers' => 'Content-Length, Content-Range, Accept-Ranges, X-Total-Bytes, X-HOA-Resumable, X-HOA-Stream-Mode',
        ];

        if ($contentLength !== null && $contentLength > 0) {
            $responseHeaders['X-Total-Bytes'] = (string) $contentLength;
        }

        return new StreamedResponse(function () use (
            $sourceUrl,
            $headers,
            $rangeHeader,
            $disposition,
            $safeFilename,
            $mimeType,
            $headOnly,
            $onExpired,
            $forceRelay
        ): void {
            if (function_exists('set_time_limit')) {
                @set_time_limit(0);
            }

            while (ob_get_level() > 0) {
                if (ob_get_length() === 0) {
                    @ob_end_clean();
                } else {
                    @ob_end_flush();
                }
            }

            $status = $this->pipeViaCurl(
                sourceUrl: $sourceUrl,
                headers: $headers,
                rangeHeader: $rangeHeader,
                disposition: $disposition,
                safeFilename: $safeFilename,
                mimeType: $mimeType,
                headOnly: $headOnly,
                suppressOn403Or410: $onExpired !== null,
                forceRelay: $forceRelay,
            );

            if (($status === 403 || $status === 404 || $status === 410) && $onExpired !== null) {
                try {
                    $refreshed = $onExpired();
                    $this->pipeViaCurl(
                        sourceUrl: (string) $refreshed['url'],
                        headers: (array) ($refreshed['headers'] ?? $headers),
                        rangeHeader: $rangeHeader,
                        disposition: $disposition,
                        safeFilename: $safeFilename,
                        mimeType: $mimeType,
                        headOnly: $headOnly,
                        suppressOn403Or410: false,
                        forceRelay: ! empty($refreshed['force_relay']) ? true : $forceRelay,
                    );
                } catch (\Throwable) {
                    if (! headers_sent()) {
                        $this->sendHttpStatus(502);
                    }
                }
            }
        }, 200, $responseHeaders);
    }

    /**
     * Stream a remote file directly to a local disk path (for Artisan CLI downloads).
     *
     * @param  array<string, string>  $headers
     * @param  callable(int $downloadedBytes, int $totalBytes): void|null  $onProgress
     */
    public function downloadToFile(
        string $sourceUrl,
        string $destinationPath,
        array $headers,
        ?callable $onProgress = null,
    ): int {
        $directory = dirname($destinationPath);
        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new TeraboxException("Unable to create destination directory: {$directory}", 500);
        }

        $handle = fopen($destinationPath, 'wb');
        if ($handle === false) {
            throw new TeraboxException("Unable to open file for writing: {$destinationPath}", 500);
        }

        $relayPayload = $this->buildRelayStreamPayload($sourceUrl, $headers, false);
        $ch = curl_init($relayPayload !== null ? $relayPayload['url'] : $sourceUrl);
        if ($ch === false) {
            fclose($handle);
            throw new TeraboxException('Failed to initialize cURL.', 500);
        }

        $formattedHeaders = $this->formatCurlHeaders($relayPayload !== null ? $relayPayload['headers'] : $headers);

        $verifySsl = (bool) config('terabox.verify_ssl', true);
        $curlOptions = [
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_HTTPHEADER => $formattedHeaders,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_CONNECTTIMEOUT => max(15, min(30, (int) config('terabox.connect_timeout', 5) + 10)),
            CURLOPT_FILE => $handle,
            CURLOPT_NOPROGRESS => $onProgress === null,
            CURLOPT_SSL_VERIFYPEER => $verifySsl,
            CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
        ];
        if (defined('CURLOPT_IPRESOLVE') && defined('CURL_IPRESOLVE_WHATEVER')) {
            $curlOptions[CURLOPT_IPRESOLVE] = CURL_IPRESOLVE_WHATEVER;
        }
        if ($verifySsl) {
            $caPath = $this->resolveCaBundlePath();
            if ($caPath !== null) {
                $curlOptions[CURLOPT_CAINFO] = $caPath;
            }
        }
        curl_setopt_array($ch, $curlOptions);
        if ($relayPayload !== null) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $relayPayload['body']);
        }

        $proxy = config('terabox.http_proxy');
        if (is_string($proxy) && trim($proxy) !== '') {
            curl_setopt($ch, CURLOPT_PROXY, trim($proxy));
        }

        if ($onProgress !== null) {
            curl_setopt($ch, CURLOPT_PROGRESSFUNCTION, static function (
                mixed $resource,
                int $downloadTotal,
                int $downloaded,
            ) use ($onProgress): int {
                $onProgress($downloaded, $downloadTotal);

                return 0;
            });
        }

        $ok = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $contentType = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        $curlError = curl_error($ch);
        curl_close($ch);
        fclose($handle);

        if ($ok === false || $httpCode >= 400 || $this->isUnexpectedErrorContentType($contentType, 'application/octet-stream')) {
            @unlink($destinationPath);
            $detail = $curlError !== '' ? $curlError : ($httpCode >= 400 ? "HTTP {$httpCode}" : "Unexpected upstream content-type {$contentType}");
            throw new TeraboxException("Download failed: {$detail}", 502);
        }

        return (int) (filesize($destinationPath) ?: 0);
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function pipeViaCurl(
        string $sourceUrl,
        array $headers,
        ?string $rangeHeader,
        string $disposition,
        string $safeFilename,
        string $mimeType,
        bool $headOnly,
        bool $suppressOn403Or410,
        bool $forceRelay = false,
    ): int {
        $requestHeaders = $headers;
        if ($rangeHeader !== null && trim($rangeHeader) !== '') {
            $requestHeaders['Range'] = trim($rangeHeader);
        }

        $relayPayload = $this->buildRelayStreamPayload($sourceUrl, $requestHeaders, $headOnly, $forceRelay);
        $ch = curl_init($relayPayload !== null ? $relayPayload['url'] : $sourceUrl);
        if ($ch === false) {
            if (! headers_sent()) {
                http_response_code(500);
            }

            return 500;
        }

        $headersSent = false;
        $statusCode = 200;
        $upstreamHeaders = [];
        $errorSnippet = '';
        $chunkBuffer = '';
        $flushThreshold = 65536;

        $verifySsl = (bool) config('terabox.verify_ssl', true);
        $options = [
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_HTTPHEADER => $this->formatCurlHeaders($relayPayload !== null ? $relayPayload['headers'] : $requestHeaders),
            CURLOPT_TIMEOUT => 0,
            CURLOPT_CONNECTTIMEOUT => max(15, min(30, (int) config('terabox.connect_timeout', 5) + 10)),
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_SSL_VERIFYPEER => $verifySsl,
            CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
            CURLOPT_NOBODY => $relayPayload !== null ? false : $headOnly,
            CURLOPT_HEADERFUNCTION => static function (mixed $curl, string $headerLine) use (&$statusCode, &$upstreamHeaders): int {
                $len = strlen($headerLine);
                $trimmed = trim($headerLine);

                if (str_starts_with(strtoupper($trimmed), 'HTTP/')) {
                    $parts = explode(' ', $trimmed, 3);
                    if (isset($parts[1]) && is_numeric($parts[1])) {
                        $statusCode = (int) $parts[1];
                    }
                    $upstreamHeaders = [];

                    return $len;
                }

                if (str_contains($trimmed, ':')) {
                    [$name, $value] = explode(':', $trimmed, 2);
                    $upstreamHeaders[strtolower(trim($name))] = trim($value);
                }

                return $len;
            },
            CURLOPT_WRITEFUNCTION => function (mixed $curl, string $chunk) use (
                &$headersSent,
                &$statusCode,
                &$upstreamHeaders,
                &$errorSnippet,
                &$chunkBuffer,
                $flushThreshold,
                $disposition,
                $safeFilename,
                $mimeType,
                $suppressOn403Or410,
                $rangeHeader
            ): int {
                $isErrorPayload = $statusCode >= 400
                    || $this->isUnexpectedErrorContentType((string) ($upstreamHeaders['content-type'] ?? ''), $mimeType);

                if ($isErrorPayload) {
                    if (strlen($errorSnippet) < 4096) {
                        $errorSnippet .= substr($chunk, 0, 4096 - strlen($errorSnippet));
                    }
                    if ($suppressOn403Or410 && ($statusCode === 403 || $statusCode === 404 || $statusCode === 410 || $statusCode < 400)) {
                        $statusCode = 410;
                    }

                    return strlen($chunk);
                }

                if (! $headersSent) {
                    $headersSent = true;
                    if (! headers_sent()) {
                        $upstreamAcceptRanges = strtolower((string) ($upstreamHeaders['accept-ranges'] ?? ''));
                        $rangeIgnored = $rangeHeader !== null && trim($rangeHeader) !== '' && $statusCode === 200;
                        $isResumable = ! $rangeIgnored && $upstreamAcceptRanges !== 'none';

                        $this->sendHttpStatus($statusCode);
                        header('Content-Type: '.($upstreamHeaders['content-type'] ?? $mimeType));
                        header('Accept-Ranges: '.($isResumable ? 'bytes' : 'none'));
                        header('X-HOA-Resumable: '.($isResumable ? '1' : '0'));
                        header("Content-Disposition: {$disposition}; filename=\"{$safeFilename}\"");
                        if (! empty($upstreamHeaders['content-length'])) {
                            header('Content-Length: '.$upstreamHeaders['content-length']);
                        }
                        if (! empty($upstreamHeaders['content-range'])) {
                            header('Content-Range: '.$upstreamHeaders['content-range']);
                        }
                    }
                }

                $chunkBuffer .= $chunk;
                if (strlen($chunkBuffer) >= $flushThreshold) {
                    echo $chunkBuffer;
                    $chunkBuffer = '';
                    flush();
                }

                return strlen($chunk);
            },
        ];

        if (defined('CURLOPT_BUFFERSIZE')) {
            $options[CURLOPT_BUFFERSIZE] = 131072;
        }
        if (defined('CURLOPT_TCP_KEEPALIVE')) {
            $options[CURLOPT_TCP_KEEPALIVE] = 1;
        }
        if (defined('CURLOPT_TCP_KEEPIDLE')) {
            $options[CURLOPT_TCP_KEEPIDLE] = 30;
        }
        if (defined('CURLOPT_TCP_KEEPINTVL')) {
            $options[CURLOPT_TCP_KEEPINTVL] = 15;
        }

        if (defined('CURLOPT_IPRESOLVE') && defined('CURL_IPRESOLVE_WHATEVER')) {
            // Allow IPv4 AND IPv6 so IPv6-only googlevideo.com edge hosts (e.g. sn-gwpa-*) resolve cleanly
            $options[CURLOPT_IPRESOLVE] = CURL_IPRESOLVE_WHATEVER;
        }
        if ($verifySsl) {
            $caPath = $this->resolveCaBundlePath();
            if ($caPath !== null) {
                $options[CURLOPT_CAINFO] = $caPath;
            }
        }

        curl_setopt_array($ch, $options);
        if ($relayPayload !== null) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $relayPayload['body']);
        }

        $proxy = config('terabox.http_proxy');
        if (is_string($proxy) && trim($proxy) !== '') {
            curl_setopt($ch, CURLOPT_PROXY, trim($proxy));
        }

        curl_exec($ch);
        $curlErrno = curl_errno($ch);
        $curlError = curl_error($ch);

        // Retry once cleanly on transient DNS error (errno 6) or connect timeout (errno 28) before any bytes flush
        if (($curlErrno === 6 || $curlErrno === 28) && ! $headersSent) {
            curl_setopt($ch, CURLOPT_FRESH_CONNECT, true);
            curl_setopt($ch, CURLOPT_DNS_CACHE_TIMEOUT, 0);
            if (defined('CURLOPT_IPRESOLVE') && defined('CURL_IPRESOLVE_WHATEVER')) {
                curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_WHATEVER);
            }
            curl_exec($ch);
            $curlErrno = curl_errno($ch);
            $curlError = curl_error($ch);
        }
        curl_close($ch);

        if ($chunkBuffer !== '' && $headersSent) {
            echo $chunkBuffer;
            $chunkBuffer = '';
            flush();
        }

        $upstreamContentType = (string) ($upstreamHeaders['content-type'] ?? '');
        $isErrorResponse = $curlErrno !== 0
            || $statusCode >= 400
            || $this->isUnexpectedErrorContentType($upstreamContentType, $mimeType);

        if ($isErrorResponse && ! $headersSent && ! ($suppressOn403Or410 && ($statusCode === 403 || $statusCode === 404 || $statusCode === 410))) {
            if (! headers_sent()) {
                $httpStatus = $statusCode >= 400 ? $statusCode : 502;
                $this->sendHttpStatus($httpStatus);
                header_remove('Content-Disposition');
                header_remove('Content-Length');
                if ($httpStatus === 416 && ! empty($upstreamHeaders['content-range'])) {
                    header('Content-Range: '.$upstreamHeaders['content-range']);
                    header('Accept-Ranges: bytes');
                    header('X-HOA-Resumable: 1');
                    header('Cache-Control: private, no-store');

                    return 416;
                }
                header('Content-Type: application/json');
                header('Cache-Control: private, no-store');
                if ($headOnly) {
                    return $httpStatus;
                }

                $detail = $curlError !== ''
                    ? $curlError
                    : trim(preg_replace('/\s+/', ' ', strip_tags($errorSnippet)) ?? '');
                if (strlen($detail) > 400) {
                    $detail = substr($detail, 0, 400);
                }

                echo json_encode([
                    'success' => false,
                    'status' => 'error',
                    'error_code' => 'upstream_stream_failed',
                    'error' => $detail !== ''
                        ? "Upstream stream failed (HTTP {$httpStatus}): {$detail}"
                        : "Upstream stream failed (HTTP {$httpStatus}).",
                    'upstream_status' => $statusCode,
                    'upstream_content_type' => $upstreamContentType !== '' ? $upstreamContentType : null,
                ]);
                flush();
            }

            return $statusCode >= 400 ? $statusCode : 502;
        }

        if ($headOnly && ! $headersSent && ! ($suppressOn403Or410 && ($statusCode === 403 || $statusCode === 410))) {
            if (! headers_sent()) {
                $upstreamAcceptRanges = strtolower((string) ($upstreamHeaders['accept-ranges'] ?? ''));
                $isResumable = $upstreamAcceptRanges !== 'none';
                $this->sendHttpStatus($statusCode);
                header('Content-Type: '.($upstreamHeaders['content-type'] ?? $mimeType));
                header('Accept-Ranges: '.($isResumable ? 'bytes' : 'none'));
                header('X-HOA-Resumable: '.($isResumable ? '1' : '0'));
                header("Content-Disposition: {$disposition}; filename=\"{$safeFilename}\"");
                if (! empty($upstreamHeaders['content-length'])) {
                    header('Content-Length: '.$upstreamHeaders['content-length']);
                }
                if (! empty($upstreamHeaders['content-range'])) {
                    header('Content-Range: '.$upstreamHeaders['content-range']);
                }
            }
        }

        return $statusCode;
    }

    /**
     * Explicitly replace PHP's HTTP status line (not just http_response_code) so
     * Symfony StreamedResponse's initial 200 OK header becomes 206 Partial Content
     * on Range requests across PHP CLI-server, Apache, LiteSpeed, and PHP-FPM.
     */
    private function sendHttpStatus(int $statusCode): void
    {
        $reasons = [
            200 => 'OK',
            206 => 'Partial Content',
            400 => 'Bad Request',
            401 => 'Unauthorized',
            403 => 'Forbidden',
            404 => 'Not Found',
            410 => 'Gone',
            416 => 'Range Not Satisfiable',
            429 => 'Too Many Requests',
            451 => 'Unavailable For Legal Reasons',
            500 => 'Internal Server Error',
            502 => 'Bad Gateway',
            503 => 'Service Unavailable',
            504 => 'Gateway Timeout',
        ];
        $protocol = (isset($_SERVER['SERVER_PROTOCOL']) && is_string($_SERVER['SERVER_PROTOCOL']) && str_starts_with($_SERVER['SERVER_PROTOCOL'], 'HTTP/'))
            ? $_SERVER['SERVER_PROTOCOL']
            : 'HTTP/1.1';
        $reason = $reasons[$statusCode] ?? 'OK';

        header("{$protocol} {$statusCode} {$reason}", true, $statusCode);
        http_response_code($statusCode);
    }

    private function resolveCaBundlePath(): ?string
    {
        $customCa = config('terabox.ca_bundle');
        if (is_string($customCa) && trim($customCa) !== '' && is_file(trim($customCa))) {
            return trim($customCa);
        }

        $detected = CaBundle::getSystemCaRootBundlePath();

        return is_file($detected) ? $detected : null;
    }

    /**
     * @param  array<string, string>  $headers
     * @return list<string>
     */
    private function formatCurlHeaders(array $headers): array
    {
        $formatted = [];
        foreach ($headers as $name => $value) {
            $formatted[] = "{$name}: {$value}";
        }

        return $formatted;
    }

    /**
     * Route TeraBox CDN streams through Cloudflare Worker relay when enabled.
     *
     * @param  array<string, string>  $headers
     * @return array{url: string, headers: array<string, string>, body: string}|null
     */
    private function buildRelayStreamPayload(string $sourceUrl, array $headers, bool $headOnly, bool $forceRelay = false): ?array
    {
        if (! config('terabox.use_cloudflare_relay', false)) {
            return null;
        }

        $relayUrl = trim((string) config('terabox.cloudflare_relay_url', ''));
        if ($relayUrl === '' || (! $forceRelay && ! $this->shouldRelayHost($sourceUrl))) {
            return null;
        }

        $relayHeaders = [
            'Content-Type' => 'application/json',
            'Accept' => '*/*',
        ];
        $secret = trim((string) config('terabox.cloudflare_relay_secret', ''));
        if ($secret !== '') {
            $relayHeaders['X-Relay-Secret'] = $secret;
        }

        $body = json_encode([
            'method' => $headOnly ? 'HEAD' : 'GET',
            'url' => $sourceUrl,
            'headers' => $headers,
            'stream' => true,
        ]);

        return $body === false ? null : [
            'url' => $relayUrl,
            'headers' => $relayHeaders,
            'body' => $body,
        ];
    }

    public function shouldRelayHost(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if ($host === '') {
            return false;
        }

        $suffixes = array_unique(array_merge(
            [
                'terabox.com', 'teraboxcdn.com', 'teraboxcdn.net', 'terabox.fun',
                '1024terabox.com', '1024terabox.app', '1024tera.com', 'teraboxapp.com',
                'terabox.app', 'dubox.com', 'duboxcdn.com', 'baidupcs.com',
                'nephobox.com', 'mirrobox.com', 'freeterabox.com', '4funbox.com',
                'gibibox.com', 'terasharelink.com', 'terasharefile.com', 'terafileshare.com',
            ],
            array_map('strtolower', (array) config('terabox.supported_domains', [])),
        ));

        foreach ($suffixes as $suffix) {
            $suffix = trim((string) $suffix);
            if ($suffix !== '' && ($host === $suffix || str_ends_with($host, '.'.$suffix))) {
                return true;
            }
        }

        return false;
    }

    private function isUnexpectedErrorContentType(string $upstreamContentType, string $expectedMime): bool
    {
        $upstreamMime = strtolower(trim(explode(';', $upstreamContentType)[0]));
        $expected = strtolower(trim(explode(';', $expectedMime)[0]));

        if ($upstreamMime === '' || str_starts_with($expected, 'text/') || str_contains($expected, 'json') || str_contains($expected, 'mpegurl')) {
            return false;
        }

        return in_array($upstreamMime, ['application/json', 'text/plain', 'text/html'], true);
    }
}
