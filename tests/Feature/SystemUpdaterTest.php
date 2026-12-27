<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace Tests\Feature;

use App\Services\SystemUpdaterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use ZipArchive;

class SystemUpdaterTest extends TestCase
{
    use RefreshDatabase;

    private string $tempRoot;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR.'hoa_updater_test_'.bin2hex(random_bytes(4));
        mkdir($this->tempRoot.DIRECTORY_SEPARATOR.'app', 0755, true);
        mkdir($this->tempRoot.DIRECTORY_SEPARATOR.'bootstrap'.DIRECTORY_SEPARATOR.'cache', 0755, true);
        mkdir($this->tempRoot.DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.'migrations', 0755, true);
        mkdir($this->tempRoot.DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'updater', 0755, true);

        file_put_contents($this->tempRoot.DIRECTORY_SEPARATOR.'.env', "APP_KEY=KEEP_ME_SAFE\n");
        file_put_contents($this->tempRoot.DIRECTORY_SEPARATOR.'version.json', json_encode(['version' => '2.1.0', 'repo' => 'helpofai/HOA-Downloader', 'branch' => 'main']));
        file_put_contents($this->tempRoot.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'Sample.php', "<?php\nreturn 'v1';\n");
    }

    protected function tearDown(): void
    {
        $this->removeDir($this->tempRoot);
        parent::tearDown();
    }

    public function test_updater_routes_require_admin_authentication(): void
    {
        config()->set('terabox.admin_password', 'admin-test-pass');

        $this->get('/admin/updater/status')->assertRedirect(route('admin.login'));
        $this->post('/admin/updater/check')->assertRedirect(route('admin.login'));
        $this->post('/admin/updater/backup')->assertRedirect(route('admin.login'));
        $this->post('/admin/updater/migrations/run')->assertRedirect(route('admin.login'));
    }

    public function test_dashboard_renders_updater_panel_and_masks_github_token(): void
    {
        $this->authenticateAdmin();

        $this->post('/admin/updater/settings', [
            'repo' => 'helpofai/HOA-Downloader',
            'branch' => 'main',
            'channel' => 'stable',
            'keep_backups' => 8,
            'auto_backup_files' => '1',
            'auto_backup_db' => '1',
            'auto_migrate' => '1',
            'auto_clear_cache' => '1',
            'preserve_ffmpeg_wasm' => '1',
            'github_token' => 'ghp_SUPER_SECRET_UPDATER_TOKEN_999',
        ])->assertRedirect(route('admin.dashboard').'#updater');

        $html = $this->get('/admin')->assertStatus(200);
        $html->assertSee('Live Updater Terminal &amp; Progress', false)
            ->assertSee('Safe Downgrade &amp; Backup Vault', false)
            ->assertSee('Shared Hosting Compatibility Preflight')
            ->assertDontSee('ghp_SUPER_SECRET_UPDATER_TOKEN_999');

        $status = $this->getJson('/admin/updater/status')->assertStatus(200);
        $status->assertJsonPath('ok', true)
            ->assertJsonPath('settings.has_github_token', true)
            ->assertJsonPath('preflight.ready', true)
            ->assertJsonMissingPath('settings.github_token');

        $this->assertStringNotContainsString('ghp_SUPER_SECRET_UPDATER_TOKEN_999', $status->getContent());
    }

    public function test_check_update_calls_github_and_handles_release(): void
    {
        $this->authenticateAdmin();

        Http::fake([
            'https://api.github.com/repos/helpofai/HOA-Downloader/releases/latest' => Http::response([
                'tag_name' => 'v2.5.0',
                'name' => 'HOA Downloader 2.5.0',
                'body' => 'Added live updater and safe rollback.',
                'published_at' => '2026-12-24T12:00:00Z',
                'html_url' => 'https://github.com/helpofai/HOA-Downloader/releases/tag/v2.5.0',
                'zipball_url' => 'https://api.github.com/repos/helpofai/HOA-Downloader/zipball/v2.5.0',
            ], 200),
            'https://api.github.com/repos/helpofai/HOA-Downloader/commits/main' => Http::response([
                'sha' => 'abcdef1234567890',
                'commit' => [
                    'message' => 'Release 2.5.0',
                    'committer' => ['date' => '2026-12-24T12:00:00Z'],
                    'author' => ['name' => 'HelpOfAi'],
                ],
            ], 200),
        ]);

        $resp = $this->postJson('/admin/updater/check');
        $resp->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('remote_version', '2.5.0')
            ->assertJsonPath('has_new_release', true)
            ->assertJsonPath('update_available', true)
            ->assertJsonPath('latest_commit.sha', 'abcdef1');
    }

    public function test_check_update_falls_back_to_github_atom_feed_when_api_rate_limited(): void
    {
        $this->authenticateAdmin();

        $atom = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<feed xmlns="http://www.w3.org/2005/Atom">
  <entry>
    <id>tag:github.com,2008:Grit::Commit/97fb6dd1234567890abcdef1234567890abcdef1</id>
    <updated>2026-12-24T09:45:00Z</updated>
    <title>Fix JSON-LD @context directive</title>
    <author><name>helpofai</name></author>
  </entry>
</feed>
XML;

        Http::fake([
            'https://api.github.com/*' => Http::response(['message' => 'API rate limit exceeded'], 403, [
                'X-RateLimit-Remaining' => '0',
            ]),
            'https://github.com/helpofai/HOA-Downloader/commits/main.atom' => Http::response($atom, 200),
        ]);

        $this->postJson('/admin/updater/check')
            ->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('source', 'github_atom_fallback')
            ->assertJsonPath('latest_commit.sha', '97fb6dd')
            ->assertJsonPath('latest_commit.message', 'Fix JSON-LD @context directive')
            ->assertJsonPath('download_url', 'https://github.com/helpofai/HOA-Downloader/archive/refs/heads/main.zip');
    }

    public function test_safe_zip_upgrade_preserves_env_blocks_zip_slip_and_rolls_back(): void
    {
        $svc = new SystemUpdaterService(
            basePath: $this->tempRoot,
            storageDir: $this->tempRoot.DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'updater',
        );

        // 1. Build a valid update ZIP wrapped in a GitHub-style root folder
        $validZip = $this->tempRoot.DIRECTORY_SEPARATOR.'good.zip';
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($validZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true);
        $zip->addFromString('helpofai-HOA-Downloader-abc123/version.json', json_encode(['version' => '2.2.0']));
        $zip->addFromString('helpofai-HOA-Downloader-abc123/app/Sample.php', "<?php\nreturn 'v2';\n");
        $zip->addFromString('helpofai-HOA-Downloader-abc123/.env', "APP_KEY=EVIL_OVERWRITE\n");
        $zip->close();

        $result = $svc->applyZipUpdate($validZip, [
            'backup_files' => true,
            'backup_db' => false,
            'run_migrations' => false,
            'clear_cache' => false,
            'source' => 'test',
        ]);

        $this->assertTrue($result['ok']);
        $this->assertSame('2.2.0', $result['version']);
        $this->assertNotNull($result['backup_id']);
        $this->assertStringContainsString("'v2'", (string) file_get_contents($this->tempRoot.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'Sample.php'));
        // .env MUST remain untouched!
        $this->assertSame("APP_KEY=KEEP_ME_SAFE\n", (string) file_get_contents($this->tempRoot.DIRECTORY_SEPARATOR.'.env'));

        // 2. Reject malicious Zip Slip archive
        $evilZip = $this->tempRoot.DIRECTORY_SEPARATOR.'evil.zip';
        $zip2 = new ZipArchive;
        $this->assertTrue($zip2->open($evilZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true);
        $zip2->addFromString('../outside.php', '<?php evil();');
        $zip2->close();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Unsafe path detected');
        try {
            $svc->inspectUpdateZip($evilZip);
        } finally {
            // 3. Verify safe downgrade/rollback restores v1 while keeping .env intact
            $rollback = $svc->rollbackFromBackup((string) $result['backup_id'], false);
            $this->assertTrue($rollback['ok']);
            $this->assertStringContainsString("'v1'", (string) file_get_contents($this->tempRoot.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'Sample.php'));
            $this->assertSame('2.1.0', $svc->currentVersion()['version']);
            $this->assertSame("APP_KEY=KEEP_ME_SAFE\n", (string) file_get_contents($this->tempRoot.DIRECTORY_SEPARATOR.'.env'));
            $this->assertTrue($svc->deleteBackup((string) $result['backup_id']));
            $this->assertFalse($svc->deleteBackup('../../etc/passwd'));
        }
    }

    public function test_streaming_preflight_and_invalid_backup_download_protection(): void
    {
        $this->authenticateAdmin();

        $streamResp = $this->post('/admin/updater/maintenance/preflight');
        $streamResp->assertStatus(200);
        $content = $streamResp->streamedContent();
        $this->assertStringContainsString('Shared Hosting Mode', $content);
        $this->assertStringContainsString('"done":true', $content);

        // Path traversal / invalid backup ID safely rejected
        $this->deleteJson('/admin/updater/backups/bad..id')->assertStatus(404);
    }

    public function test_commit_resolver_reads_git_head_reflog_and_compares_with_remote(): void
    {
        $gitDir = $this->tempRoot.DIRECTORY_SEPARATOR.'.git';
        mkdir($gitDir.DIRECTORY_SEPARATOR.'refs'.DIRECTORY_SEPARATOR.'heads', 0755, true);
        mkdir($gitDir.DIRECTORY_SEPARATOR.'logs', 0755, true);

        $localSha = '1111111222222233333334444444555555566666';
        file_put_contents($gitDir.DIRECTORY_SEPARATOR.'HEAD', "ref: refs/heads/main\n");
        file_put_contents($gitDir.DIRECTORY_SEPARATOR.'refs'.DIRECTORY_SEPARATOR.'heads'.DIRECTORY_SEPARATOR.'main', $localSha."\n");
        file_put_contents(
            $gitDir.DIRECTORY_SEPARATOR.'logs'.DIRECTORY_SEPARATOR.'HEAD',
            "0000000000000000000000000000000000000000 {$localSha} Rajib Adhikary <contact@helpofai.com> 1798347005 +0530\tcommit: Polish updater commit status\n"
        );

        $svc = new SystemUpdaterService(
            basePath: $this->tempRoot,
            storageDir: $this->tempRoot.DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'updater',
        );

        $commit = $svc->currentCommit();
        $this->assertNotNull($commit);
        $this->assertSame('1111111', $commit['sha']);
        $this->assertSame('Polish updater commit status', $commit['message']);
        $this->assertSame('Rajib Adhikary', $commit['author']);
        $this->assertSame('git_head', $commit['source']);

        // First check: matching remote SHA -> no new commit
        // Second check: newer remote SHA -> has_new_commit true
        Http::fake([
            'https://api.github.com/repos/helpofai/HOA-Downloader/releases/latest' => Http::response([], 404),
            'https://api.github.com/repos/helpofai/HOA-Downloader/commits/main' => Http::sequence()
                ->push([
                    'sha' => $localSha,
                    'commit' => [
                        'message' => 'Polish updater commit status',
                        'committer' => ['date' => '2026-12-27T04:50:05Z'],
                        'author' => ['name' => 'Rajib Adhikary'],
                    ],
                ], 200)
                ->push([
                    'sha' => 'abcdef1234567890abcdef1234567890abcdef12',
                    'commit' => [
                        'message' => 'Add latest commit card',
                        'committer' => ['date' => '2026-12-27T05:10:00Z'],
                        'author' => ['name' => 'Rajib Adhikary'],
                    ],
                ], 200),
        ]);

        $same = $svc->checkForUpdates();
        $this->assertFalse($same['has_new_commit']);
        $this->assertFalse($same['update_available']);

        $newer = $svc->checkForUpdates();
        $this->assertTrue($newer['has_new_commit']);
        $this->assertTrue($newer['update_available']);
        $this->assertSame('1111111', $newer['current_commit']['sha']);
        $this->assertSame('abcdef1', $newer['latest_commit']['sha']);

        // Dashboard renders the commit status comparison section
        $this->authenticateAdmin();
        $this->get('/admin')
            ->assertStatus(200)
            ->assertSee('Last Installed Commit')
            ->assertSee('Latest Remote Commit')
            ->assertSee('Commit Status');

        // Fast-forward reflog text should not leak as a bogus commit message
        file_put_contents(
            $gitDir.DIRECTORY_SEPARATOR.'logs'.DIRECTORY_SEPARATOR.'HEAD',
            "0000000000000000000000000000000000000000 {$localSha} Rajib Adhikary <contact@helpofai.com> 1798347005 +0530\tpull: Fast-forward\n"
        );
        $ffCommit = $svc->currentCommit();
        $this->assertNotNull($ffCommit);
        $this->assertSame('', $ffCommit['message']);

        // Newer updater_state commit supersedes stale .git/HEAD
        $svc->saveSettings([
            'installed_commit' => [
                'sha' => '69bd173',
                'full_sha' => '69bd173000000000000000000000000000000000',
                'message' => 'Polish Admin, Portal & Welcome UI',
                'date' => '2026-12-27T05:24:00Z',
                'author' => 'helpofai',
                'applied_at' => '2026-12-27T05:28:00Z',
            ],
        ]);
        $stateCommit = $svc->currentCommit();
        $this->assertNotNull($stateCommit);
        $this->assertSame('69bd173', $stateCommit['sha']);
        $this->assertSame('updater_state', $stateCommit['source']);
    }

    private function authenticateAdmin(): void
    {
        config()->set('terabox.admin_password', 'admin-test-pass');
        $this->post('/admin/login', ['password' => 'admin-test-pass'])
            ->assertRedirect(route('admin.dashboard'));
    }

    private function removeDir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            if ($item->isDir()) {
                @rmdir($item->getPathname());
            } else {
                @unlink($item->getPathname());
            }
        }
        @rmdir($dir);
    }
}
