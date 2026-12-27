<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace Tests\Feature;

use App\Models\ApiApp;
use App\Models\ApiToken;
use App\Models\AuthAuditLog;
use App\Models\MediaActivity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AuthAndDeveloperPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_security_headers_are_applied_to_responses(): void
    {
        $response = $this->get('/');

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_full_user_registration_admin_approval_app_creation_and_scoped_api_flow(): void
    {
        config()->set('terabox.require_user_approval', true);
        config()->set('terabox.require_app_approval', true);
        config()->set('terabox.require_api_key', true);
        config()->set('terabox.cookies', ['ndus=pool_cookie_1234']);
        config()->set('terabox.cache_ttl', 0);

        $admin = User::query()->create([
            'name' => 'Site Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('AdminPass123'),
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_ACTIVE,
            'approved_at' => now(),
        ]);

        // 1. User registers -> starts as pending and is blocked from /portal
        $this->post('/register', [
            'name' => 'Dev User',
            'email' => 'dev@example.com',
            'password' => 'DevPass123',
            'password_confirmation' => 'DevPass123',
        ])->assertRedirect(route('auth.pending'));

        $devUser = User::query()->where('email', 'dev@example.com')->firstOrFail();
        $this->assertSame(User::STATUS_PENDING, $devUser->status);

        $this->actingAs($devUser)->get('/portal')->assertRedirect(route('auth.pending'));

        // 2. Admin approves user
        $this->actingAs($admin)
            ->post(route('admin.users.approve', $devUser))
            ->assertRedirect(route('admin.dashboard'));

        $devUser->refresh();
        $this->assertSame(User::STATUS_ACTIVE, $devUser->status);

        // 3. Developer creates an app -> pending admin approval; cannot mint token yet
        $this->actingAs($devUser)->post('/portal/apps', [
            'name' => 'Mobile Client',
            'description' => 'Video helper',
            'scopes' => ['resolve'],
        ])->assertRedirect(route('portal.index'));

        $app = ApiApp::query()->where('user_id', $devUser->id)->firstOrFail();
        $this->assertSame(ApiApp::STATUS_PENDING, $app->status);

        $this->actingAs($devUser)
            ->post(route('portal.tokens.create', $app), ['name' => 'Main Key'])
            ->assertSessionHas('error');

        // 4. Admin approves app with rate limit 10/min and daily quota 2
        $this->actingAs($admin)->post(route('admin.apps.approve', $app), [
            'rate_limit_per_minute' => 10,
            'daily_quota' => 2,
        ])->assertRedirect(route('admin.dashboard'));

        $app->refresh();
        $this->assertTrue($app->isApproved());

        // 5. Developer mints an API token; verify raw token is NOT stored in DB (only SHA-256 hash)
        $createTokenResp = $this->actingAs($devUser)->post(route('portal.tokens.create', $app), [
            'name' => 'Prod Key',
            'scopes' => ['resolve'],
        ]);
        $createTokenResp->assertRedirect(route('portal.index'));

        $rawToken = session('new_raw_token');
        $this->assertIsString($rawToken);
        $this->assertStringStartsWith('hoa_live_', $rawToken);

        $tokenRecord = ApiToken::query()->where('api_app_id', $app->id)->firstOrFail();
        $this->assertNotSame($rawToken, $tokenRecord->key_hash);
        $this->assertSame(ApiToken::hashToken($rawToken), $tokenRecord->key_hash);

        // 6. Test scoped API enforcement
        Http::fake([
            '*/sharing/link*' => Http::response('{"jsToken":"ABCDEF1234567890ABCDEF12","shareid":10,"uk":20,"sign":"sig","timestamp":1700000000}', 200),
            '*/share/list*' => Http::response([
                'errno' => 0,
                'share_id' => 10,
                'uk' => 20,
                'sign' => 'sig',
                'timestamp' => 1700000000,
                'list' => [[
                    'fs_id' => '101',
                    'server_filename' => 'clip.mp4',
                    'size' => 1000,
                    'isdir' => 0,
                    'category' => 1,
                    'dlink' => 'https://d.terabox.com/file/clip',
                ]],
            ], 200),
            'https://d.terabox.com/*' => Http::response('', 200),
            '*' => Http::response([], 404),
        ]);

        // Missing 'admin' scope -> 403
        $this->getJson('/api/cookies/status', ['X-API-Key' => $rawToken])->assertStatus(403);

        // Missing 'stream' scope -> 403
        $this->getJson('/api/stream?url=https://terabox.com/s/1abc', ['X-API-Key' => $rawToken])->assertStatus(403);

        // Allowed 'resolve' scope -> 200 (consumes quota 1/2)
        $this->postJson('/api/resolve', ['url' => 'https://terabox.com/s/1abc'], ['X-API-Key' => $rawToken])
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        // Second request succeeds (consumes quota 2/2)
        $this->postJson('/api/resolve', ['url' => 'https://terabox.com/s/1abc'], ['X-API-Key' => $rawToken])
            ->assertStatus(200);

        // Third request exceeds daily_quota=2 -> 429
        $this->postJson('/api/resolve', ['url' => 'https://terabox.com/s/1abc'], ['X-API-Key' => $rawToken])
            ->assertStatus(429);

        // 7. Rotate token -> old token fails (401), new token works once quota increased
        $this->actingAs($admin)->post(route('admin.apps.approve', $app), [
            'rate_limit_per_minute' => 10,
            'daily_quota' => 50,
        ]);

        $this->actingAs($devUser)->post(route('portal.tokens.rotate', [$app, $tokenRecord]))
            ->assertRedirect(route('portal.index'));
        $rotatedToken = session('new_raw_token');

        $this->postJson('/api/resolve', ['url' => 'https://terabox.com/s/1abc'], ['X-API-Key' => $rawToken])
            ->assertStatus(401);
        $this->postJson('/api/resolve', ['url' => 'https://terabox.com/s/1abc'], ['X-API-Key' => $rotatedToken])
            ->assertStatus(200);

        // 8. Admin suspending app immediately revokes API access (403)
        $this->actingAs($admin)->post(route('admin.apps.suspend', $app));
        $this->postJson('/api/resolve', ['url' => 'https://terabox.com/s/1abc'], ['X-API-Key' => $rotatedToken])
            ->assertStatus(403);

        // Audit logs recorded key events
        $this->assertTrue(AuthAuditLog::query()->where('event', 'app_approved')->exists());
        $this->assertTrue(AuthAuditLog::query()->where('event', 'token_rotated')->exists());
    }

    public function test_ip_and_origin_allowlist_and_login_rate_limiting(): void
    {
        config()->set('terabox.require_api_key', true);

        $user = User::query()->create([
            'name' => 'Allowed Dev',
            'email' => 'ipdev@example.com',
            'password' => Hash::make('StrongPass123'),
            'role' => User::ROLE_USER,
            'status' => User::STATUS_ACTIVE,
            'approved_at' => now(),
        ]);

        $app = ApiApp::query()->create([
            'user_id' => $user->id,
            'name' => 'Locked App',
            'slug' => 'locked-app',
            'status' => ApiApp::STATUS_APPROVED,
            'scopes' => ['resolve', 'stream', 'download'],
            'allowed_ips' => ['203.0.113.5'],
            'allowed_origins' => ['https://trusted.example.com'],
            'rate_limit_per_minute' => 60,
            'daily_quota' => 100,
        ]);

        $raw = ApiToken::generateRawToken();
        $app->tokens()->create([
            'name' => 'Restricted',
            'key_prefix' => ApiToken::extractPrefix($raw),
            'key_hash' => ApiToken::hashToken($raw),
        ]);

        // Wrong IP -> 403
        $this->postJson('/api/resolve', ['url' => 'https://terabox.com/s/1x'], [
            'X-API-Key' => $raw,
            'Origin' => 'https://trusted.example.com',
        ])->assertStatus(403);

        // Right IP, wrong Origin -> 403
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.5'])
            ->postJson('/api/resolve', ['url' => 'https://terabox.com/s/1x'], [
                'X-API-Key' => $raw,
                'Origin' => 'https://evil.example.com',
            ])->assertStatus(403);

        // Login brute-force throttle after 5 failed attempts -> 429
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'ipdev@example.com',
                'password' => 'wrong-pass',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/login', [
            'email' => 'ipdev@example.com',
            'password' => 'wrong-pass',
        ])->assertStatus(429);
    }

    public function test_portal_displays_history_profile_settings_api_docs_and_error_docs(): void
    {
        $user = User::query()->create([
            'name' => 'Portal Member',
            'email' => 'portalmember@example.com',
            'password' => Hash::make('PortalPass123'),
            'role' => User::ROLE_USER,
            'status' => User::STATUS_ACTIVE,
            'approved_at' => now(),
        ]);

        $otherUser = User::query()->create([
            'name' => 'Other Member',
            'email' => 'other@example.com',
            'password' => Hash::make('PortalPass123'),
            'role' => User::ROLE_USER,
            'status' => User::STATUS_ACTIVE,
            'approved_at' => now(),
        ]);

        $myActivity = MediaActivity::query()->create([
            'user_id' => $user->id,
            'platform' => 'terabox',
            'platform_label' => 'TeraBox',
            'action_type' => MediaActivity::ACTION_DOWNLOADED,
            'title' => 'My Saved Video.mp4',
            'source_url' => 'https://dm.terabox.app/sharing/link?surl=portal1',
            'quality' => '1080p',
            'format' => 'mp4',
            'size_formatted' => '33.72 MB',
        ]);

        $otherActivity = MediaActivity::query()->create([
            'user_id' => $otherUser->id,
            'platform' => 'youtube',
            'platform_label' => 'YouTube',
            'action_type' => MediaActivity::ACTION_DOWNLOADED,
            'title' => 'Private Other Video',
            'source_url' => 'https://youtube.com/watch?v=other123',
            'quality' => '720p',
            'format' => 'mp4',
        ]);

        // 1. Portal renders all upgraded sections cleanly
        $page = $this->actingAs($user)->get('/portal');
        $page->assertStatus(200)
            ->assertSee('Account Overview')
            ->assertSee('Download History')
            ->assertSee('My Saved Video.mp4')
            ->assertDontSee('Private Other Video')
            ->assertSee('Edit Profile')
            ->assertSee('Account Security &amp; Change Password', false)
            ->assertSee('REST API Reference')
            ->assertSee('API Error Codes &amp; Upstream Status Reference', false)
            ->assertSee('human_verification_required');

        // 2. Edit profile updates name & email and records audit event
        $this->actingAs($user)->post('/portal/profile', [
            'name' => 'Portal Member Updated',
            'email' => 'updatedmember@example.com',
        ])->assertRedirect(route('portal.index').'#profile');

        $user->refresh();
        $this->assertSame('Portal Member Updated', $user->name);
        $this->assertSame('updatedmember@example.com', $user->email);
        $this->assertTrue(AuthAuditLog::query()->where('user_id', $user->id)->where('event', 'profile_updated')->exists());

        // 3. Cannot delete another user's history item (403), can delete own and clear all
        $this->actingAs($user)->delete(route('portal.history.delete', $otherActivity))
            ->assertStatus(403);

        $this->actingAs($user)->delete(route('portal.history.delete', $myActivity))
            ->assertRedirect(route('portal.index').'#history');
        $this->assertDatabaseMissing('media_activities', ['id' => $myActivity->id]);

        MediaActivity::query()->create([
            'user_id' => $user->id,
            'platform' => 'youtube',
            'platform_label' => 'YouTube',
            'action_type' => MediaActivity::ACTION_PLAYED,
            'title' => 'Another Clip',
            'source_url' => 'https://youtube.com/watch?v=clip2',
        ]);

        $this->actingAs($user)->post(route('portal.history.clear'))
            ->assertRedirect(route('portal.index').'#history');
        $this->assertSame(0, MediaActivity::query()->where('user_id', $user->id)->count());
        $this->assertSame(1, MediaActivity::query()->where('user_id', $otherUser->id)->count());
    }
}
