<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace Tests\Feature;

use App\Services\SiteBrandingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SiteBrandingAndSeoTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private array $createdPaths = [];

    protected function tearDown(): void
    {
        foreach ($this->createdPaths as $abs) {
            if (is_file($abs)) {
                @unlink($abs);
            }
        }
        $this->createdPaths = [];
        parent::tearDown();
    }

    public function test_branding_admin_routes_require_authentication(): void
    {
        config()->set('terabox.admin_password', 'admin-test-pass');

        $this->post('/admin/branding/settings')->assertRedirect(route('auth.login'));
        $this->post('/admin/branding/seo')->assertRedirect(route('auth.login'));
        $this->post('/admin/branding/upload/favicon')->assertRedirect(route('auth.login'));
        $this->delete('/admin/branding/asset/favicon')->assertRedirect(route('auth.login'));
    }

    public function test_admin_renders_branding_seo_panel_and_saves_metadata_live(): void
    {
        $this->authenticateAdmin();

        $this->get('/admin')
            ->assertStatus(200)
            ->assertSee('Branding &amp; SEO', false)
            ->assertSee('Live Brand &amp; SEO Preview', false)
            ->assertSee('Favicon &amp; Brand Logos', false)
            ->assertSee('Website SEO &amp; Social Cards', false)
            ->assertSee('Beginner Setup Guide');

        $this->post('/admin/branding/settings', [
            'brand_name' => 'Test Brand Media',
            'brand_short_name' => 'TBM',
            'brand_tagline' => 'Fastest test media tool',
            'logo_height' => 38,
            'show_logo_text' => '1',
            'theme_color' => '#0a192f',
            'accent_color' => '#10b981',
            'pwa_enabled' => '1',
            'pwa_short_name' => 'TBM App',
            'pwa_description' => 'Test PWA description',
            'pwa_bg_color' => '#0a192f',
            'social_github' => 'https://github.com/example/test-brand',
        ])->assertRedirect(route('admin.dashboard').'#branding');

        $this->post('/admin/branding/seo', [
            'seo_title' => 'Test Brand — Save Videos Fast',
            'seo_title_suffix' => '— Test Brand',
            'seo_meta_description' => 'Save HD videos and MP3 audio with Test Brand Media.',
            'seo_meta_keywords' => 'test video, mp3 saver',
            'seo_author' => 'Test Team',
            'seo_robots' => 'index, follow',
            'og_type' => 'website',
            'twitter_card' => 'summary_large_image',
            'twitter_handle' => 'testbrand',
            'organization_jsonld' => '1',
            'verify_google' => 'EXAMPLE_GOOGLE_VERIFY_TOKEN',
            'ga_measurement_id' => 'G-TEST12345',
        ])->assertRedirect(route('admin.dashboard').'#branding');

        $this->get('/welcome')
            ->assertStatus(200)
            ->assertSee('Test Brand — Save Videos Fast')
            ->assertSee('Save HD videos and MP3 audio with Test Brand Media.')
            ->assertSee('EXAMPLE_GOOGLE_VERIFY_TOKEN')
            ->assertSee('@testbrand')
            ->assertSee('G-TEST12345')
            ->assertSee('#0a192f')
            ->assertSee('https://github.com/example/test-brand');

        $this->get('/manifest.webmanifest')
            ->assertStatus(200)
            ->assertJsonPath('name', 'Test Brand Media')
            ->assertJsonPath('short_name', 'TBM App')
            ->assertJsonPath('theme_color', '#0a192f');
    }

    public function test_svg_logo_is_sanitized_png_favicon_works_and_invalid_files_rejected(): void
    {
        $this->authenticateAdmin();
        $svc = app(SiteBrandingService::class);

        // 1. SVG with malicious XSS payload should be strictly sanitized
        $dirtySvg = '<svg xmlns="http://www.w3.org/2000/svg" width="120" height="40" onload="alert(1)"><script>evil()</script><foreignObject><body/></foreignObject><rect width="120" height="40" fill="#2563eb"/><a href="javascript:alert(2)"><text x="10" y="25">HOA</text></a></svg>';
        $svgUpload = UploadedFile::fake()->createWithContent('brand.svg', $dirtySvg);

        $this->post('/admin/branding/upload/logo', ['asset_file' => $svgUpload])
            ->assertRedirect(route('admin.dashboard').'#branding')
            ->assertSessionHas('status');

        $logoMeta = $svc->assetMeta('logo');
        $this->assertNotNull($logoMeta);
        $logoAbs = public_path((string) $logoMeta['path']);
        $this->createdPaths[] = $logoAbs;
        $savedSvg = (string) file_get_contents($logoAbs);

        $this->assertStringContainsString('<svg', $savedSvg);
        $this->assertStringNotContainsString('<script', $savedSvg);
        $this->assertStringNotContainsString('onload=', $savedSvg);
        $this->assertStringNotContainsString('foreignObject', $savedSvg);
        $this->assertStringNotContainsString('javascript:', $savedSvg);

        // 2. Real PNG favicon upload renders in <head>
        $pngUpload = UploadedFile::fake()->image('favicon.png', 32, 32);
        $this->post('/admin/branding/upload/favicon', ['asset_file' => $pngUpload])
            ->assertRedirect(route('admin.dashboard').'#branding')
            ->assertSessionHas('status');

        $favMeta = $svc->assetMeta('favicon');
        $this->assertNotNull($favMeta);
        $favAbs = public_path((string) $favMeta['path']);
        $this->createdPaths[] = $favAbs;

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('rel="icon"', false)
            ->assertSee($favMeta['path'], false);

        $this->get('/welcome')
            ->assertStatus(200)
            ->assertSee($logoMeta['path'], false)
            ->assertSee($favMeta['path'], false);

        // 3. Disguised non-image file rejected cleanly
        $fakePng = UploadedFile::fake()->createWithContent('shell.png', '<?php echo "hacked"; ?>');
        $this->post('/admin/branding/upload/favicon', ['asset_file' => $fakePng])
            ->assertRedirect(route('admin.dashboard').'#branding')
            ->assertSessionHas('error');

        // 4. Delete asset cleans up physical file & reverts cleanly to built-in SVG default
        $this->delete('/admin/branding/asset/favicon')
            ->assertRedirect(route('admin.dashboard').'#branding')
            ->assertSessionHas('status');
        $this->assertNull($svc->assetMeta('favicon'));
        $this->assertFileDoesNotExist($favAbs);
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('brand/hoa-downloader-favicon.svg', false);
    }

    public function test_default_animated_svg_logo_and_favicon_render_site_wide(): void
    {
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('brand/hoa-downloader-favicon.svg', false);

        $this->get('/welcome')
            ->assertStatus(200)
            ->assertSee('brand/hoa-downloader-favicon.svg', false)
            ->assertSee('brand/hoa-downloader-logo.svg', false);

        $this->get('/extension')
            ->assertStatus(200)
            ->assertSee('brand/hoa-downloader-favicon.svg', false)
            ->assertSee('brand/hoa-downloader-logo.svg', false);

        $this->get('/privacy-policy')
            ->assertStatus(200)
            ->assertSee('brand/hoa-downloader-favicon.svg', false)
            ->assertSee('brand/hoa-downloader-logo.svg', false);

        config()->set('terabox.admin_password', 'admin-test-pass');
        $this->get('/admin/login')->assertRedirect(route('auth.login'));
        foreach (['/login', '/register'] as $authUri) {
            $this->get($authUri)
                ->assertStatus(200)
                ->assertSee('brand/hoa-downloader-favicon.svg', false)
                ->assertSee('brand/hoa-downloader-logo.svg', false);
        }

        $manifestResp = $this->get('/manifest.webmanifest')->assertStatus(200);
        $icons = $manifestResp->json('icons');
        $this->assertIsArray($icons);
        $this->assertCount(2, $icons);
        $this->assertStringContainsString('brand/hoa-downloader-favicon.svg', (string) ($icons[0]['src'] ?? ''));
        $this->assertStringContainsString('brand/hoa-downloader-logo.svg', (string) ($icons[1]['src'] ?? ''));
    }

    public function test_advanced_schema_graph_renders_and_respects_admin_toggles(): void
    {
        $this->authenticateAdmin();

        // Admin Branding & SEO tab shows live JSON-LD @graph preview & validator link
        $this->get('/admin')
            ->assertStatus(200)
            ->assertSee('Advanced Schema.org JSON-LD (@graph)')
            ->assertSee('Validate in Google Rich Results');

        // Home outputs unified @graph with Organization, WebSite+SearchAction, WebPage & WebApplication+Offer
        $home = $this->get('/')->assertStatus(200)->getContent();
        $this->assertMatchesRegularExpression('#<script type="application/ld\+json">(.*?)</script>#s', $home);
        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $home, $m);
        $graph = json_decode($m[1] ?? '{}', true);
        $this->assertSame('https://schema.org', $graph['@context'] ?? null);
        $types = array_column($graph['@graph'] ?? [], '@type');
        $this->assertContains('Organization', $types);
        $this->assertContains('WebSite', $types);
        $this->assertContains('WebPage', $types);
        $this->assertContains('WebApplication', $types);

        // Welcome outputs BreadcrumbList & FAQPage inside the same unified @graph
        $welcome = $this->get('/welcome')->assertStatus(200)->getContent();
        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $welcome, $mw);
        $wGraph = json_decode($mw[1] ?? '{}', true);
        $wTypes = array_column($wGraph['@graph'] ?? [], '@type');
        $this->assertContains('BreadcrumbList', $wTypes);
        $this->assertContains('FAQPage', $wTypes);

        // Disabling WebApplication & FAQPage removes them immediately from @graph
        $this->post('/admin/branding/seo', [
            'seo_title' => 'HOA Downloader — Free Video Tool',
            'seo_meta_description' => 'Fast video downloader for everyone.',
            'seo_robots' => 'index, follow',
            'og_type' => 'website',
            'twitter_card' => 'summary_large_image',
            'organization_jsonld' => '1',
            'schema_website' => '1',
            'schema_breadcrumbs' => '1',
            // schema_webapp and schema_faq intentionally unchecked
        ])->assertRedirect(route('admin.dashboard').'#branding');

        $welcomeAfter = $this->get('/welcome')->assertStatus(200)->getContent();
        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $welcomeAfter, $ma);
        $aTypes = array_column((json_decode($ma[1] ?? '{}', true)['@graph'] ?? []), '@type');
        $this->assertNotContains('WebApplication', $aTypes);
        $this->assertNotContains('FAQPage', $aTypes);
        $this->assertContains('Organization', $aTypes);
        $this->assertContains('BreadcrumbList', $aTypes);
    }

    private function authenticateAdmin(): void
    {
        config()->set('terabox.admin_password', 'admin-test-pass');
        $this->post('/admin/login', ['password' => 'admin-test-pass'])
            ->assertRedirect(route('admin.dashboard'));
    }
}
