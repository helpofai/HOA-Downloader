<?php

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
            ->assertSee('2.0.7')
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
        $this->assertNotFalse($zip->locateName('hoa-extension/icons/icon128.png'));
        $zip->close();

        // 2. Firefox ZIP (manifest.firefox.json promoted to manifest.json)
        $ffResp = $this->get('/extension/download?browser=firefox')->assertOk();
        $ffFile = $ffResp->baseResponse->getFile()->getPathname();

        $zip2 = new ZipArchive;
        $this->assertTrue($zip2->open($ffFile) === true);
        $ffManifest = json_decode((string) $zip2->getFromName('hoa-extension/manifest.json'), true);
        $this->assertIsArray($ffManifest);
        $this->assertSame('hoa-downloader@helpofai.com', $ffManifest['browser_specific_settings']['gecko']['id'] ?? null);
        $this->assertSame(['background.js'], $ffManifest['background']['scripts'] ?? null);
        $zip2->close();
    }

    public function test_extension_version_endpoint_returns_live_manifest_and_hosts(): void
    {
        $this->getJson('/api/extension/version')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('version', '2.0.7')
            ->assertJsonPath('chromium_url', route('extension.download'))
            ->assertJsonPath('firefox_url', route('extension.download', ['browser' => 'firefox']))
            ->assertJsonPath('page_url', route('extension.index'))
            ->assertJsonStructure([
                'success',
                'version',
                'chromium_url',
                'firefox_url',
                'page_url',
                'notes',
                'supported_hosts' => ['terabox', 'xhamster', 'youtube', 'facebook'],
                'checked_at',
            ]);
    }
}
