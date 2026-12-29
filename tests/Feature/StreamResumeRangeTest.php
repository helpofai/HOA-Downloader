<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace Tests\Feature;

use App\Services\FfmpegService;
use App\Services\StreamProxyService;
use App\Services\Terabox\TeraboxHlsStreamer;
use App\Services\Terabox\TeraboxHtmlParser;
use App\Services\Xhamster\XhamsterMediaExtractor;
use App\Services\Xnxx\XnxxMediaExtractor;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StreamResumeRangeTest extends TestCase
{
    public function test_stream_proxy_exposes_range_and_resumable_headers_without_content_length(): void
    {
        $response = app(StreamProxyService::class)->createStreamResponse(
            sourceUrl: 'https://cdn.example.com/video.mp4',
            filename: 'video.mp4',
            mimeType: 'video/mp4',
            headers: ['Accept' => '*/*'],
            rangeHeader: 'bytes=1024-',
            asAttachment: true,
            contentLength: null,
        );

        $this->assertSame('bytes', $response->headers->get('Accept-Ranges'));
        $expose = (string) $response->headers->get('Access-Control-Expose-Headers');
        $this->assertStringContainsString('Content-Range', $expose);
        $this->assertStringContainsString('Accept-Ranges', $expose);
        $this->assertStringContainsString('X-HOA-Resumable', $expose);
        $this->assertStringContainsString('X-HOA-Stream-Mode', $expose);
    }

    public function test_stream_proxy_source_replaces_http_status_line_for_partial_content(): void
    {
        $src = (string) file_get_contents(app_path('Services/StreamProxyService.php'));
        $this->assertStringContainsString('private function sendHttpStatus(int $statusCode): void', $src);
        $this->assertStringContainsString('206 => \'Partial Content\'', $src);
        $this->assertStringContainsString('416 => \'Range Not Satisfiable\'', $src);
        $this->assertStringContainsString('header("{$protocol} {$statusCode} {$reason}", true, $statusCode);', $src);
    }

    public function test_live_hls_and_transcode_streams_mark_accept_ranges_none_across_platforms(): void
    {
        Http::fake([
            'https://cdn.example.com/stream.m3u8' => Http::response(
                "#EXTM3U\n#EXTINF:5.0,\nhttps://cdn.example.com/seg1.ts\n#EXT-X-ENDLIST\n",
                200,
                ['Content-Type' => 'application/vnd.apple.mpegurl']
            ),
            'https://cdn.example.com/seg1.ts' => Http::response('', 200, ['Content-Length' => '10000']),
        ]);

        // TeraBox HLS live fallback
        $tbStreamer = new TeraboxHlsStreamer(new TeraboxHtmlParser);
        $tbResp = $tbStreamer->streamDownloadResponse([
            'body' => "#EXTM3U\n#EXTINF:5.0,\nhttps://cdn.example.com/seg1.ts\n",
            'manifest_url' => 'https://cdn.example.com/stream.m3u8',
            'origin' => 'https://www.terabox.app',
            'headers' => [],
            'filename' => 'tb_video.mp4',
        ], null, true);
        $this->assertSame('none', $tbResp->headers->get('Accept-Ranges'));
        $this->assertSame('0', $tbResp->headers->get('X-HOA-Resumable'));
        $this->assertSame('live-hls-mux', $tbResp->headers->get('X-HOA-Stream-Mode'));

        // xHamster HLS live fallback
        $xhResp = app(XhamsterMediaExtractor::class)->streamHlsVideoResponse(
            m3u8Url: 'https://cdn.example.com/stream.m3u8',
            referer: 'https://xhamster.com/',
            filename: 'xh_video.mp4',
            asAttachment: true,
            headOnly: true,
        );
        $this->assertSame('none', $xhResp->headers->get('Accept-Ranges'));
        $this->assertSame('0', $xhResp->headers->get('X-HOA-Resumable'));
        $this->assertSame('live-hls-mux', $xhResp->headers->get('X-HOA-Stream-Mode'));

        // XNXX HLS live fallback
        $xnResp = app(XnxxMediaExtractor::class)->streamHlsVideoResponse(
            m3u8Url: 'https://cdn.example.com/stream.m3u8',
            referer: 'https://www.xnxx.com/',
            filename: 'xn_video.mp4',
            asAttachment: true,
            headOnly: true,
        );
        $this->assertSame('none', $xnResp->headers->get('Accept-Ranges'));
        $this->assertSame('0', $xnResp->headers->get('X-HOA-Resumable'));
        $this->assertSame('live-hls-mux', $xnResp->headers->get('X-HOA-Stream-Mode'));

        // FFmpeg live transcode header contract
        $ffSrc = (string) file_get_contents(app_path('Services/FfmpegService.php'));
        $this->assertGreaterThanOrEqual(2, substr_count($ffSrc, "'X-HOA-Resumable' => '0'"));
        $this->assertGreaterThanOrEqual(2, substr_count($ffSrc, "'Accept-Ranges' => 'none'"));
        $this->assertTrue(class_exists(FfmpegService::class));
    }

    public function test_download_manager_validates_206_range_and_disables_pause_for_live_streams(): void
    {
        $js = (string) file_get_contents(resource_path('views/downloader/downloader.download-manager-script.blade.php'));
        $this->assertStringContainsString('res.status !== 206 || (rangeMatch && Number(rangeMatch[1]) !== resumeOffset)', $js);
        $this->assertStringContainsString("acceptRanges === 'none' || hoaResumable === '0'", $js);
        $this->assertStringContainsString('res.status === 416 && resumeOffset > 0', $js);
        $this->assertStringContainsString('if (userPaused) throw new DOMException', $js);
        $this->assertStringContainsString('supportsResume', $js);

        $core = (string) file_get_contents(resource_path('views/downloader/downloader.core-script.blade.php'));
        $this->assertStringContainsString('j.canPause !== false', $core);
    }

    public function test_php_relay_supports_binary_stream_passthrough(): void
    {
        $relayPhp = (string) file_get_contents(base_path('relay-nodes/relay.php'));
        $this->assertStringContainsString("\$isStream = (\$payload['stream'] ?? false) === true;", $relayPhp);
        $this->assertStringContainsString('X-Relay-Upstream-Status', $relayPhp);
        $this->assertStringContainsString('CURL_IPRESOLVE_WHATEVER', $relayPhp);
    }
}
