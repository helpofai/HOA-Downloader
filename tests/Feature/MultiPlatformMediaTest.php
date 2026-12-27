<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace Tests\Feature;

use App\Models\MediaActivity;
use App\Models\User;
use App\Services\FfmpegService;
use App\Services\StreamProxyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

class MultiPlatformMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config()->set('terabox.require_api_key', false);
        config()->set('terabox.require_guest_human_verify', false);
        config()->set('terabox.cache_ttl', 0);
    }

    public function test_landing_page_displays_multi_platform_sidebar_and_format_tabs(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertSee('Select Platform')
            ->assertSee('TeraBox')
            ->assertSee('YouTube')
            ->assertSee('Facebook')
            ->assertSee('Instagram')
            ->assertSee('Video Qualities (Original')
            ->assertSee('Video Formats (MP4, MKV, AVI')
            ->assertSee('Audio &amp; MP3 (128', false)
            ->assertSee('Files &amp; Folders', false)
            ->assertSee('Recently Used Platforms')
            ->assertSee('Recently Played Videos')
            ->assertSee('Recently Downloaded Videos');
    }

    public function test_media_resolve_extracts_youtube_metadata_qualities_and_mints_signed_tokens(): void
    {
        $playerJson = json_encode([
            'videoDetails' => [
                'videoId' => 'dQw4w9WgXcQ',
                'title' => 'Sample 4K Clip',
                'author' => 'Creator Channel',
                'lengthSeconds' => '125',
                'viewCount' => '98765',
                'shortDescription' => 'Test description',
                'thumbnail' => ['thumbnails' => [['url' => 'https://i.ytimg.com/vi/dQw4w9WgXcQ/maxresdefault.jpg']]],
            ],
            'streamingData' => [
                'formats' => [[
                    'itag' => 22,
                    'url' => 'https://rr1.googlevideo.com/videoplayback?id=720p',
                    'mimeType' => 'video/mp4; codecs="avc1"',
                    'qualityLabel' => '720p',
                    'width' => 1280,
                    'height' => 720,
                    'audioQuality' => 'AUDIO_QUALITY_MEDIUM',
                    'contentLength' => '10485760',
                ]],
                'adaptiveFormats' => [
                    [
                        'itag' => 313,
                        'url' => 'https://rr1.googlevideo.com/videoplayback?id=4k',
                        'mimeType' => 'video/webm; codecs="vp9"',
                        'qualityLabel' => '2160p',
                        'width' => 3840,
                        'height' => 2160,
                        'contentLength' => '52428800',
                    ],
                    [
                        'itag' => 140,
                        'url' => 'https://rr1.googlevideo.com/videoplayback?id=audio',
                        'mimeType' => 'audio/mp4; codecs="mp4a"',
                        'bitrate' => 128000,
                        'contentLength' => '2097152',
                    ],
                ],
            ],
        ]);

        Http::fake([
            'https://www.youtube.com/watch*' => Http::response("<script>var ytInitialPlayerResponse = {$playerJson};</script>", 200),
            '*' => Http::response('', 404),
        ]);

        $response = $this->postJson('/api/media/resolve', [
            'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.platform', 'youtube')
            ->assertJsonPath('data.metadata.title', 'Sample 4K Clip')
            ->assertJsonPath('data.metadata.author', 'Creator Channel')
            ->assertJsonPath('data.metadata.duration_formatted', '2:05')
            ->assertJsonPath('data.video_qualities.0.quality', '4k')
            ->assertJsonPath('data.video_qualities.1.quality', '720p')
            ->assertJsonPath('data.audio_formats.0.format', 'm4a');

        $streamUrl = (string) $response->json('data.video_qualities.1.stream_url');
        $this->assertStringContainsString('/api/media/stream?token=', $streamUrl);
        $this->assertStringNotContainsString('googlevideo.com', $response->getContent());

        // Invalid token rejected with 403
        $this->get('/api/media/stream?token=invalid.sig')->assertStatus(403);
    }

    public function test_media_stream_delegates_valid_token_to_stream_proxy(): void
    {
        $mock = $this->mock(StreamProxyService::class);
        $mock->shouldReceive('createStreamResponse')
            ->once()
            ->withArgs(function (string $url, string $filename, string $mimeType): bool {
                return $url === 'https://rr1.googlevideo.com/videoplayback?id=720p'
                    && str_ends_with($filename, '.mp4')
                    && $mimeType === 'video/mp4';
            })
            ->andReturn(new StreamedResponse(static function (): void {
                echo 'ok';
            }, 200));

        Http::fake([
            'https://www.youtube.com/watch*' => Http::response(
                '<script>var ytInitialPlayerResponse = '.json_encode([
                    'videoDetails' => ['videoId' => 'abc123def45', 'title' => 'Test Clip', 'author' => 'A'],
                    'streamingData' => ['formats' => [[
                        'url' => 'https://rr1.googlevideo.com/videoplayback?id=720p',
                        'mimeType' => 'video/mp4',
                        'qualityLabel' => '720p',
                        'height' => 720,
                        'audioQuality' => 'AUDIO_QUALITY_MEDIUM',
                    ]]],
                ]).';</script>',
                200
            ),
            '*' => Http::response('', 404),
        ]);

        $res = $this->postJson('/api/media/resolve', [
            'url' => 'https://www.youtube.com/watch?v=abc123def45',
        ])->assertStatus(200);

        $streamUrl = (string) $res->json('data.video_qualities.0.stream_url');
        parse_str((string) parse_url($streamUrl, PHP_URL_QUERY), $q);

        $this->get('/api/media/stream?token='.urlencode((string) $q['token']))->assertStatus(200);
    }

    public function test_media_resolve_extracts_facebook_and_instagram_videos(): void
    {
        Http::fake([
            'https://www.facebook.com/*' => Http::response(
                '<meta property="og:title" content="FB Reel Title">'
                .'<meta property="og:image" content="https://scontent.fbcdn.net/thumb.jpg">'
                .'<script>{"playable_url_quality_hd":"https:\/\/video.fbcdn.net\/hd.mp4","playable_url":"https:\/\/video.fbcdn.net\/sd.mp4"}</script>',
                200
            ),
            'https://www.instagram.com/*' => Http::response(
                '<meta property="og:title" content="IG Reel">'
                .'<meta property="og:video" content="https://scontent.cdninstagram.com/reel.mp4">',
                200
            ),
            '*' => Http::response('', 404),
        ]);

        $fb = $this->postJson('/api/media/resolve', [
            'url' => 'https://www.facebook.com/watch/?v=123456',
        ]);
        $fb->assertStatus(200)
            ->assertJsonPath('data.platform', 'facebook')
            ->assertJsonPath('data.metadata.title', 'FB Reel Title')
            ->assertJsonPath('data.video_qualities.0.quality', '1080p')
            ->assertJsonPath('data.video_qualities.1.quality', '360p');

        $ig = $this->postJson('/api/media/resolve', [
            'url' => 'https://www.instagram.com/reel/ABC123/',
        ]);
        $ig->assertStatus(200)
            ->assertJsonPath('data.platform', 'instagram')
            ->assertJsonPath('data.metadata.title', 'IG Reel')
            ->assertJsonPath('data.video_qualities.0.quality', 'original');
    }

    public function test_media_resolve_supports_terabox_with_hls_qualities(): void
    {
        config()->set('terabox.cookies', ['ndus=media_tb_1234']);

        Http::fake([
            '*/sharing/link*' => Http::response('{"jsToken":"ABCDEF1234567890ABCDEF12","shareid":1,"uk":2,"sign":"s","timestamp":1700000000}', 200),
            '*/share/list*' => Http::response([
                'errno' => 0,
                'share_id' => 1,
                'uk' => 2,
                'sign' => 's',
                'timestamp' => 1700000000,
                'list' => [[
                    'fs_id' => '55',
                    'server_filename' => 'tb-movie.mp4',
                    'size' => 5242880,
                    'isdir' => 0,
                    'category' => 1,
                    'dlink' => 'https://d.terabox.com/file/tb55',
                ]],
            ], 200),
            'https://d.terabox.com/*' => Http::response('', 200),
            '*' => Http::response([], 404),
        ]);

        $resp = $this->postJson('/api/media/resolve', [
            'url' => 'https://dm.terabox.app/sharing/link?surl=1testMedia',
        ]);

        $resp->assertStatus(200)
            ->assertJsonPath('data.platform', 'terabox')
            ->assertJsonPath('data.metadata.title', 'tb-movie.mp4')
            ->assertJsonPath('data.video_qualities.0.quality', 'original')
            ->assertJsonPath('data.video_qualities.1.quality', '1080p')
            ->assertJsonPath('data.video_qualities.2.quality', '720p')
            ->assertJsonPath('data.video_qualities.3.quality', '480p')
            ->assertJsonPath('history.platforms.0.platform', 'terabox')
            ->assertJsonPath('history.platforms.0.video_count', 1);
    }

    public function test_media_activity_and_history_track_played_downloaded_and_platform_counts(): void
    {
        $this->postJson('/api/media/activity', [
            'platform' => 'terabox',
            'platform_label' => 'TeraBox',
            'action_type' => 'played',
            'title' => 'Tera Sample 1',
            'source_url' => 'https://terabox.com/s/1tbA',
            'quality' => 'original',
            'format' => 'mp4',
            'size_formatted' => '25.00 MB',
        ])->assertStatus(200);

        $this->postJson('/api/media/activity', [
            'platform' => 'terabox',
            'platform_label' => 'TeraBox',
            'action_type' => 'downloaded',
            'title' => 'Tera Sample 2',
            'source_url' => 'https://terabox.com/s/1tbB',
            'quality' => '720p',
            'format' => 'mp4',
        ])->assertStatus(200);

        $this->postJson('/api/media/activity', [
            'platform' => 'youtube',
            'platform_label' => 'YouTube',
            'action_type' => 'played',
            'title' => 'YT Clip 1',
            'source_url' => 'https://www.youtube.com/watch?v=abc123def45',
            'quality' => '1080p',
            'format' => 'mp4',
        ])->assertStatus(200);

        $history = $this->getJson('/api/media/history');
        $history->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'history.recent_played')
            ->assertJsonCount(1, 'history.recent_downloaded')
            ->assertJsonPath('history.platforms.0.platform', 'terabox')
            ->assertJsonPath('history.platforms.0.video_count', 2)
            ->assertJsonPath('history.platforms.1.platform', 'youtube')
            ->assertJsonPath('history.platforms.1.video_count', 1);

        // Landing page renders SSR recent items too
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Tera Sample 1')
            ->assertSee('Tera Sample 2');
    }

    public function test_guest_requires_human_verification_and_logged_in_user_bypasses_with_personal_history(): void
    {
        config()->set('terabox.require_guest_human_verify', true);
        config()->set('terabox.cookies', ['ndus=human_test_1234']);

        Http::fake([
            '*/sharing/link*' => Http::response('{"jsToken":"ABCDEF1234567890ABCDEF12","shareid":1,"uk":2,"sign":"s","timestamp":1700000000}', 200),
            '*/share/list*' => Http::response([
                'errno' => 0,
                'share_id' => 1,
                'uk' => 2,
                'sign' => 's',
                'timestamp' => 1700000000,
                'list' => [[
                    'fs_id' => '88',
                    'server_filename' => 'verified.mp4',
                    'size' => 2048,
                    'isdir' => 0,
                    'category' => 1,
                    'dlink' => 'https://d.terabox.com/file/v88',
                ]],
            ], 200),
            'https://d.terabox.com/*' => Http::response('', 200),
            '*' => Http::response([], 404),
        ]);

        // Guest sees progress bar, spinner, and human verification box on landing page
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('fetchProgressWrap')
            ->assertSee('btn-spinner')
            ->assertSee('Human Verification:');

        // Guest without verification is blocked with 403 + challenge
        $blocked = $this->postJson('/api/media/resolve', [
            'url' => 'https://terabox.com/s/1guestCheck',
        ]);
        $blocked->assertStatus(403)
            ->assertJsonPath('error_code', 'human_verification_required');

        $question = (string) $blocked->json('challenge.question');
        $token = (string) $blocked->json('challenge.token');
        preg_match('/(\d+)\s*([+-])\s*(\d+)/', $question, $m);
        $answer = $m[2] === '+' ? (int) $m[1] + (int) $m[3] : (int) $m[1] - (int) $m[3];

        // Guest solves challenge -> receives human_pass -> resolve succeeds
        $verify = $this->postJson('/api/human/verify', [
            'token' => $token,
            'answer' => (string) $answer,
        ])->assertStatus(200);
        $pass = (string) $verify->json('human_pass');

        $guestOk = $this->postJson('/api/media/resolve', [
            'url' => 'https://terabox.com/s/1guestCheck',
            'human_pass' => $pass,
        ]);
        $this->assertSame(200, $guestOk->status(), $guestOk->getContent());
        $guestOk->assertJsonPath('data.metadata.title', 'verified.mp4');

        // Logged-in user bypasses human check automatically and gets personal history isolation
        $user = User::query()->create([
            'name' => 'Member One',
            'email' => 'member1@example.com',
            'password' => Hash::make('MemberPass123'),
            'role' => User::ROLE_USER,
            'status' => User::STATUS_ACTIVE,
            'approved_at' => now(),
        ]);

        $this->actingAs($user)->get('/')
            ->assertStatus(200)
            ->assertSee('Human verification bypassed');

        $this->actingAs($user)->postJson('/api/media/resolve', [
            'url' => 'https://terabox.com/s/1memberClip',
        ])->assertStatus(200);

        $this->actingAs($user)->postJson('/api/media/activity', [
            'platform' => 'terabox',
            'platform_label' => 'TeraBox',
            'action_type' => 'downloaded',
            'title' => 'Member MP3 Track',
            'source_url' => 'https://terabox.com/s/1memberClip',
            'quality' => '320kbps',
            'format' => 'mp3',
        ])->assertStatus(200)
            ->assertJsonCount(1, 'history.recent_downloaded');

        $this->assertDatabaseHas('media_activities', [
            'user_id' => $user->id,
            'title' => 'Member MP3 Track',
            'action_type' => MediaActivity::ACTION_DOWNLOADED,
            'format' => 'mp3',
        ]);
    }

    public function test_landing_page_includes_moveable_download_manager_popup_and_progress_controls(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertSee('id="downloadManagerModal"', false)
            ->assertSee('id="downloadManagerHeader"', false)
            ->assertSee('id="downloadManagerList"', false)
            ->assertSee('id="openDownloadManagerBtn"', false)
            ->assertSee('function startManagedDownload(', false)
            ->assertSee('dlm-ffmpeg-wrap', false)
            ->assertSee('dlm-ffmpeg-fill', false)
            ->assertSee('function enableDownloadModalDrag(', false)
            ->assertSee('function formatSpeed(', false);
    }

    public function test_landing_page_includes_mobile_responsive_and_fast_rendering_optimizations(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertSee('viewport-fit=cover', false)
            ->assertSee('id="pasteUrlBtn"', false)
            ->assertSee('touch-action: manipulation', false)
            ->assertSee('content-visibility: auto', false)
            ->assertSee('@media (max-width: 640px)', false)
            ->assertSee('loading="lazy"', false)
            ->assertSee('HOA Downloader')
            ->assertSee('Rajib Adhikary and the HelpOfAi team')
            ->assertSee('https://helpofai.com')
            ->assertSee('helpofai');
    }

    public function test_stream_proxy_response_exposes_total_bytes_header_when_content_length_provided(): void
    {
        /** @var StreamProxyService $proxy */
        $proxy = app(StreamProxyService::class);

        $response = $proxy->createStreamResponse(
            sourceUrl: 'https://cdn.example.com/video.mp4',
            filename: 'demo clip.mp4',
            mimeType: 'video/mp4',
            headers: ['User-Agent' => 'TestAgent'],
            asAttachment: true,
            headOnly: true,
            contentLength: 35362412,
        );

        $this->assertSame('35362412', $response->headers->get('X-Total-Bytes'));
        $this->assertStringContainsString('X-Total-Bytes', (string) $response->headers->get('Access-Control-Expose-Headers'));
        $this->assertSame('attachment; filename="demo clip.mp4"', $response->headers->get('Content-Disposition'));
    }

    public function test_welcome_page_uses_simple_language_and_seo_metadata(): void
    {
        $response = $this->get('/welcome');

        $response->assertStatus(200)
            ->assertSee('Save Any Video or File in Seconds')
            ->assertSee('How It Works in 3 Easy Steps')
            ->assertSee('rel="canonical"', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('FAQPage')
            ->assertSee('HOA Downloader')
            ->assertSee('Rajib Adhikary and the HelpOfAi team')
            ->assertSee('helpofai');
    }

    public function test_hybrid_ffmpeg_service_detects_browser_wasm_assets_and_enables_conversion(): void
    {
        /** @var FfmpegService $ffmpeg */
        $ffmpeg = app(FfmpegService::class);
        $status = $ffmpeg->status();

        $this->assertTrue($status['browser_wasm_ready']);
        $this->assertContains($status['mode'], ['browser_wasm', 'hybrid']);

        config()->set('terabox.cookies', ['ndus=hybrid_tb_1234']);
        Http::fake([
            '*/sharing/link*' => Http::response('{"jsToken":"ABCDEF1234567890ABCDEF12","shareid":1,"uk":2,"sign":"s","timestamp":1700000000}', 200),
            '*/share/list*' => Http::response([
                'errno' => 0,
                'share_id' => 1,
                'uk' => 2,
                'sign' => 's',
                'timestamp' => 1700000000,
                'list' => [[
                    'fs_id' => '77',
                    'server_filename' => 'clip.mp4',
                    'size' => 2048000,
                    'isdir' => 0,
                    'category' => 1,
                    'dlink' => 'https://d.terabox.com/file/clip77',
                ]],
            ], 200),
            'https://d.terabox.com/*' => Http::response('', 200),
            '*' => Http::response([], 404),
        ]);

        $resp = $this->postJson('/api/media/resolve', [
            'url' => 'https://dm.terabox.app/sharing/link?surl=1hybridTest',
        ]);

        $resp->assertStatus(200)
            ->assertJsonPath('data.ffmpeg_status.browser_wasm_ready', true)
            ->assertJsonPath('data.audio_formats.0.format', 'mp3')
            ->assertJsonPath('data.audio_formats.0.available', true);

        $audio0 = $resp->json('data.audio_formats.0');
        $this->assertContains($audio0['transcode_mode'], ['browser_wasm', 'server']);

        $mkv = collect($resp->json('data.video_containers'))->firstWhere('format', 'mkv');
        $this->assertNotNull($mkv);
        $this->assertTrue((bool) $mkv['available']);

        $this->get('/api/media/transcode?token=invalid')->assertStatus(403);
        $this->get('/')->assertStatus(200)
            ->assertSee('startManagedTranscodeDownload(')
            ->assertSee('id="dlmPauseAllBtn"', false)
            ->assertSee('dlm-status-pill.paused')
            ->assertSee('bytes=${resumeOffset}-', false)
            ->assertSee('Multi-download ready');

        // Global FFmpeg mode override works consistently across platforms
        config()->set('terabox.ffmpeg_mode', 'browser_wasm');
        $status = app(FfmpegService::class)->status();
        $this->assertSame('browser_wasm', $status['mode']);
        $this->assertFalse($status['server_ready']);
        $this->assertTrue($status['browser_wasm_ready']);
        config()->set('terabox.ffmpeg_mode', 'auto');
    }

    public function test_landing_and_welcome_headers_render_dynamic_auth_buttons_for_guests_and_users(): void
    {
        // Guest sees Sign In + Register Free, not My Account or Log Out
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Sign In')
            ->assertSee('Register Free')
            ->assertDontSee('Log Out');

        $this->get('/welcome')
            ->assertStatus(200)
            ->assertSee('Sign In')
            ->assertSee('Register Free')
            ->assertDontSee('Log Out');

        // Pending user sees Account Pending & Log Out
        $pending = User::query()->create([
            'name' => 'Pending Member',
            'email' => 'pendinghdr@example.com',
            'password' => Hash::make('Pass12345'),
            'role' => User::ROLE_USER,
            'status' => User::STATUS_PENDING,
        ]);

        $this->actingAs($pending)->get('/')
            ->assertStatus(200)
            ->assertSee('Pending Member')
            ->assertSee('Account Pending')
            ->assertSee('Log Out')
            ->assertDontSee('Register Free');

        // Active user sees My Account, policy links & Log Out (no redundant header History or Register Free)
        $active = User::query()->create([
            'name' => 'Active Member',
            'email' => 'activehdr@example.com',
            'password' => Hash::make('Pass12345'),
            'role' => User::ROLE_USER,
            'status' => User::STATUS_ACTIVE,
            'approved_at' => now(),
        ]);

        $this->actingAs($active)->get('/')
            ->assertStatus(200)
            ->assertSee('Active Member')
            ->assertSee('My Account')
            ->assertSee('Privacy')
            ->assertSee('Report')
            ->assertDontSee('>History<', false)
            ->assertSee('Log Out')
            ->assertDontSee('Register Free');

        $this->actingAs($active)->get('/welcome')
            ->assertStatus(200)
            ->assertSee('Active Member')
            ->assertSee('My Account')
            ->assertSee('Privacy')
            ->assertSee('Report')
            ->assertDontSee('>History<', false)
            ->assertSee('Log Out')
            ->assertDontSee('Register Free');

        // Admin also gets Admin button in header
        $admin = User::query()->create([
            'name' => 'Header Admin',
            'email' => 'adminhdr@example.com',
            'password' => Hash::make('Pass12345'),
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_ACTIVE,
            'approved_at' => now(),
        ]);

        $this->actingAs($admin)->get('/welcome')
            ->assertStatus(200)
            ->assertSee('Header Admin')
            ->assertSee('Admin');
    }

    public function test_developer_api_docs_page_renders_beginner_guide_playground_and_examples(): void
    {
        $this->get('/api-docs')->assertRedirect(route('docs'));

        $this->get('/docs')
            ->assertStatus(200)
            ->assertSee('Complete Developer API Documentation')
            ->assertSee('Quick Start for Beginners')
            ->assertSee('Live Interactive API Playground')
            ->assertSee('/api/media/resolve')
            ->assertSee('/api/facebook/resolve')
            ->assertSee('/api/facebook/stream')
            ->assertSee('/api/facebook/download')
            ->assertSee('/api/xhamster/resolve')
            ->assertSee('/api/xhamster/hls')
            ->assertSee('xhamster_disabled')
            ->assertSee('Sunset Ocean Timelapse Reel')
            ->assertSee('facebook_reels_disabled')
            ->assertSee('facebook_disabled')
            ->assertSee('/api/batch')
            ->assertSee('/api/hls')
            ->assertSee('/api/cookies/status')
            ->assertSee('JavaScript (Fetch)')
            ->assertSee('Python (Requests)')
            ->assertSee('verification_required')
            ->assertSee('Sign In')
            ->assertSee('Register Free');

        $user = User::query()->create([
            'name' => 'Docs Member',
            'email' => 'docsmember@example.com',
            'password' => Hash::make('Pass12345'),
            'role' => User::ROLE_USER,
            'status' => User::STATUS_ACTIVE,
            'approved_at' => now(),
        ]);

        $this->actingAs($user)->get('/docs')
            ->assertStatus(200)
            ->assertSee('My Account &amp; Keys', false)
            ->assertSee('Embeddable Pro HLS / MP4 Video Player')
            ->assertDontSee('Register Free');
    }

    public function test_pro_embed_player_and_upgraded_player_meta_grid_work_across_views(): void
    {
        // Invalid/missing token returns 404 and allows cross-origin iframe embedding
        $expired = $this->get('/player?token=bad.token');
        $expired->assertStatus(404)
            ->assertSee('Video Token Missing or Expired')
            ->assertHeader('Content-Security-Policy', 'frame-ancestors *');
        $this->assertNull($expired->headers->get('X-Frame-Options'));

        // Public HLS.js + Pro Player JS assets are self-hosted
        $this->assertFileExists(public_path('vendor/hls/hls.min.js'));
        $this->assertFileExists(public_path('js/hoa-player.js'));

        // Upgraded .player-meta-grid renders on / and /welcome, and Pro Player integrates across dedicated pages
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('player-meta-grid', false)
            ->assertSee('/js/hoa-player.js', false)
            ->assertSee('HOA Pro Player')
            ->assertSee('embedShareBox', false);

        $this->get('/welcome')
            ->assertStatus(200)
            ->assertSee('player-meta-grid', false)
            ->assertSee('HOA Pro Player')
            ->assertSee('/player?token=', false);

        $this->get('/facebook')
            ->assertStatus(200)
            ->assertSee('/js/hoa-player.js', false)
            ->assertSee('fbProPlayer', false);

        $this->get('/xhamster')
            ->assertStatus(200)
            ->assertSee('/js/hoa-player.js', false)
            ->assertSee('xhProPlayer', false);

        // API resolve returns signed data.player.{embed_url, iframe_html} and /player renders cleanly
        $fbHtml = '<meta property="og:title" content="Embed Test Clip | Facebook">'
            .'<script>{"browser_native_hd_url":"https:\/\/video.fbcdn.net\/embed_hd.mp4"}</script>';
        Http::fake([
            'https://www.facebook.com/*' => Http::response($fbHtml, 200),
            '*' => Http::response('', 404),
        ]);

        $res = $this->postJson('/api/facebook/resolve', [
            'url' => 'https://www.facebook.com/watch/?v=44556677',
        ]);
        $res->assertStatus(200)
            ->assertJsonStructure(['data' => ['player' => ['embed_url', 'iframe_html']]]);

        $embedUrl = (string) $res->json('data.player.embed_url');
        $this->assertStringContainsString('/player?token=', $embedUrl);

        parse_str((string) parse_url($embedUrl, PHP_URL_QUERY), $q);
        $embedResp = $this->get('/player?token='.urlencode((string) $q['token']).'&autoplay=1&download=0');
        $embedResp->assertStatus(200)
            ->assertHeader('Content-Security-Policy', 'frame-ancestors *')
            ->assertSee('Embed Test Clip')
            ->assertSee('/js/hoa-player.js', false)
            ->assertSee('new window.HoaProPlayer', false);
        $this->assertNull($embedResp->headers->get('X-Frame-Options'));
        $this->get('/')->assertStatus(200)
            ->assertSee('startManagedTranscodeDownload(')
            ->assertSee('id="dlBgPill"', false)
            ->assertSee('dlm-ffmpeg-box')
            ->assertSee('beforeunload')
            ->assertSee('ffmpegBaseCandidates');

        $htaccess = (string) file_get_contents(base_path('.htaccess'));
        $allowPos = strpos($htaccess, 'RewriteRule ^vendor/(ffmpeg|hls)/');
        $blockPos = strpos($htaccess, 'RewriteRule ^(app|bootstrap|config|database|resources|routes|storage|tests|vendor)/');
        $this->assertNotFalse($allowPos);
        $this->assertNotFalse($blockPos);
        $this->assertLessThan($blockPos, $allowPos);
    }
}
