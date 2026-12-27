<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace Tests\Feature;

use Tests\TestCase;
use ZipArchive;

class ExtensionLandingPageTest extends TestCase
{
    public function test_extension_landing_page_renders_and_is_linked_from_homepage(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(route('extension.index'), false)
            ->assertSee('Extension');

        $this->get('/extension')
            ->assertOk()
            ->assertSee('One Extension.')
            ->assertSee('Zero Server Blocks.')
            ->assertSee('2.2.0')
            ->assertSee('Download for Chrome / Edge / Brave / Opera')
            ->assertSee('Download for Firefox 121+')
            ->assertSee('Step-by-Step Installation Guide')
            ->assertSee('Honest Answers Before You Install');
    }

    public function test_extension_downloads_valid_chromium_and_firefox_zip_archives(): void
    {
        if (! class_exists(ZipArchive::class)) {
            $this->markTestSkipped('ZipArchive is not enabled.');
        }

        // 1. Chromium ZIP
        $chromeResp = $this->get('/extension/download')->assertOk();
        $this->assertStringContainsString('application/zip', (string) $chromeResp->headers->get('content-type'));
        $chromeFile = $chromeResp->baseResponse->getFile()->getPathname();

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($chromeFile) === true);
        $chromeManifest = json_decode((string) $zip->getFromName('hoa-extension/manifest.json'), true);
        $this->assertIsArray($chromeManifest);
        $this->assertSame('background.js', $chromeManifest['background']['service_worker'] ?? null);
        $this->assertNotFalse($zip->locateName('hoa-extension/content.js'));
        $this->assertNotFalse($zip->locateName('hoa-extension/drawer-styles.js'));
        $this->assertNotFalse($zip->locateName('hoa-extension/hls-grabber.js'));
        $this->assertNotFalse($zip->locateName('hoa-extension/page-bridge.js'));
        $this->assertNotFalse($zip->locateName('hoa-extension/updater.js'));
        $this->assertNotFalse($zip->locateName('hoa-extension/update-hoa.bat'));
        $this->assertNotFalse($zip->locateName('hoa-extension/update-hoa.sh'));
        $this->assertNotFalse($zip->locateName('hoa-extension/icons/icon128.png'));
        $bat = (string) $zip->getFromName('hoa-extension/update-hoa.bat');
        $sh = (string) $zip->getFromName('hoa-extension/update-hoa.sh');
        $this->assertStringContainsString('/api/extension/version', $bat);
        $this->assertStringContainsString('manifest.json', $bat);
        $this->assertStringContainsString('/extension/download', $sh);
        $this->assertStringContainsString('manifest.json', $sh);
        $this->assertStringNotContainsString("\r\n", $sh);
        $zip->close();

        // 2. Firefox ZIP (manifest.firefox.json promoted to manifest.json)
        $ffResp = $this->get('/extension/download?browser=firefox')->assertOk();
        $ffFile = $ffResp->baseResponse->getFile()->getPathname();

        $zip2 = new ZipArchive;
        $this->assertTrue($zip2->open($ffFile) === true);
        $ffManifest = json_decode((string) $zip2->getFromName('hoa-extension/manifest.json'), true);
        $this->assertIsArray($ffManifest);
        $this->assertSame('hoa-downloader@helpofai.com', $ffManifest['browser_specific_settings']['gecko']['id'] ?? null);
        $this->assertSame('https://downloader.helpofai.com/api/extension/firefox-updates.json', $ffManifest['browser_specific_settings']['gecko']['update_url'] ?? null);
        $this->assertSame(['background.js'], $ffManifest['background']['scripts'] ?? null);
        $this->assertNotFalse($zip2->locateName('hoa-extension/updater.js'));
        $this->assertNotFalse($zip2->locateName('hoa-extension/update-hoa.bat'));
        $this->assertNotFalse($zip2->locateName('hoa-extension/update-hoa.sh'));
        $zip2->close();
    }

    public function test_extension_version_endpoint_returns_live_manifest_and_hosts(): void
    {
        $this->getJson('/api/extension/version')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('version', '2.2.0')
            ->assertJsonPath('chromium_url', route('extension.download'))
            ->assertJsonPath('firefox_url', route('extension.download', ['browser' => 'firefox']))
            ->assertJsonPath('firefox_updates_url', route('api.extension.firefox_updates'))
            ->assertJsonPath('page_url', route('extension.index'))
            ->assertJsonPath('updater_scripts.windows', 'update-hoa.bat')
            ->assertJsonPath('updater_scripts.unix', 'update-hoa.sh')
            ->assertJsonStructure([
                'success',
                'version',
                'chromium_url',
                'firefox_url',
                'firefox_updates_url',
                'page_url',
                'notes',
                'updater_scripts' => ['windows', 'unix'],
                'update_commands' => ['windows', 'unix'],
                'supported_hosts' => ['terabox', 'xhamster', 'youtube', 'facebook'],
                'checked_at',
            ]);
    }

    public function test_firefox_updates_manifest_endpoint_returns_valid_gecko_feed(): void
    {
        config()->set('terabox.extension.firefox_xpi_url', null);

        $resp1 = $this->getJson('/api/extension/firefox-updates.json')
            ->assertOk()
            ->assertHeader('X-HOA-Firefox-Signed', 'false');
        $update1 = $resp1->json('addons')['hoa-downloader@helpofai.com']['updates'][0] ?? null;
        $this->assertIsArray($update1);
        $this->assertSame('2.2.0', $update1['version']);
        $this->assertSame(route('extension.download', ['browser' => 'firefox']), $update1['update_link']);
        $this->assertSame('121.0', $update1['browser_specific_settings']['gecko']['strict_min_version']);

        config()->set('terabox.extension.firefox_xpi_url', 'https://downloader.helpofai.com/releases/hoa-2.0.8.xpi');

        $resp2 = $this->getJson('/api/extension/firefox-updates.json')
            ->assertOk()
            ->assertHeader('X-HOA-Firefox-Signed', 'true');
        $update2 = $resp2->json('addons')['hoa-downloader@helpofai.com']['updates'][0] ?? null;
        $this->assertSame('https://downloader.helpofai.com/releases/hoa-2.0.8.xpi', $update2['update_link'] ?? null);
    }
}
