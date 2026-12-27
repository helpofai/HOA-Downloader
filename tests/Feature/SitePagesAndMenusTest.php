<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace Tests\Feature;

use App\Services\SitePagesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitePagesAndMenusTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_header_and_footer_are_clean_and_include_legal_links(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        // Top header bar should not carry extra FB Reels / xHamster / History links
        $this->assertStringNotContainsString('>FB Reels<', $html);
        $this->assertStringNotContainsString('>History<', $html);
        $this->assertStringNotContainsString('Text Domain: helpofai', $html);
        $this->assertStringNotContainsString('Author: <a', $html);

        // Legal links appear cleanly in header and footer
        $this->assertStringContainsString(route('pages.about'), $html);
        $this->assertStringContainsString(route('pages.contact'), $html);
        $this->assertStringContainsString(route('pages.privacy'), $html);
        $this->assertStringContainsString(route('pages.terms'), $html);
        $this->assertStringContainsString(route('pages.report'), $html);
        $this->assertStringContainsString(route('pages.disclaimer'), $html);
        $this->assertStringContainsString(route('pages.cookies'), $html);
    }

    public function test_all_builtin_legal_and_info_pages_render_cleanly(): void
    {
        $routes = [
            route('pages.privacy') => 'Privacy Policy',
            route('pages.terms') => 'Terms of Service',
            route('pages.about') => 'About Us',
            route('pages.contact') => 'Contact Us',
            route('pages.report') => 'Report / DMCA',
            route('pages.disclaimer') => 'Disclaimer',
            route('pages.cookies') => 'Cookie Policy',
            route('pages.faq') => 'Help Center &amp; FAQ',
            route('pages.disclosure') => 'Advertising &amp; Affiliate Disclosure',
            route('pages.acceptable_use') => 'Acceptable Use Policy',
            route('pages.refund') => 'Refund &amp; Cancellation Policy',
        ];

        foreach ($routes as $url => $title) {
            $this->get($url)
                ->assertOk()
                ->assertSee($title, false)
                ->assertDontSee('Text Domain: helpofai');
        }

        // Verify upgraded table & checklist details render cleanly
        $this->get(route('pages.cookies'))
            ->assertOk()
            ->assertSee('<table>', false)
            ->assertSee('XSRF-TOKEN');

        $this->get(route('pages.report'))
            ->assertOk()
            ->assertSee('5-Point DMCA Notice Checklist');

        $this->get(route('pages.disclaimer'))
            ->assertOk()
            ->assertSee('Not Legal Advice');
    }

    public function test_sitemap_xml_and_robots_txt_are_served_dynamically(): void
    {
        $xmlResp = $this->get(route('sitemap'))->assertOk();
        $this->assertStringContainsString('xml', (string) $xmlResp->headers->get('content-type'));
        $xml = (string) $xmlResp->getContent();
        $this->assertStringContainsString('<urlset', $xml);
        $this->assertStringContainsString(route('pages.privacy'), $xml);
        $this->assertStringContainsString(route('pages.terms'), $xml);
        $this->assertStringContainsString(route('pages.faq'), $xml);

        // Disable FAQ -> excluded from sitemap
        app(SitePagesService::class)->savePage('faq', [
            'title' => 'FAQ',
            'nav_label' => 'FAQ',
            'body' => '<p>Hidden</p>',
            'enabled' => false,
            'show_in_header' => false,
            'show_in_footer' => false,
            'order' => 80,
        ]);
        $xml2 = (string) $this->get(route('sitemap'))->assertOk()->getContent();
        $this->assertStringNotContainsString(route('pages.faq'), $xml2);

        $robots = $this->get(route('robots'))->assertOk();
        $this->assertStringContainsString('Sitemap: '.route('sitemap'), (string) $robots->getContent());
        $this->assertStringContainsString('Disallow: /admin', (string) $robots->getContent());
    }

    public function test_contact_and_report_forms_persist_to_inbox_and_ignore_honeypot(): void
    {
        // Spam bot filling hidden honeypot is ignored silently
        $this->post(route('pages.contact.submit'), [
            'name' => 'Bot',
            'email' => 'bot@example.com',
            'subject' => 'Spam',
            'message' => 'Buy cheap things now!',
            'website' => 'https://spam.example.com',
        ])->assertRedirect(route('pages.contact'));

        $svc = app(SitePagesService::class);
        $this->assertCount(0, $svc->getInboxMessages());

        $this->post(route('pages.contact.submit'), [
            'name' => 'Alice Reader',
            'email' => 'alice@example.com',
            'subject' => 'Feedback',
            'message' => 'Love the clean new header and footer layout!',
        ])->assertRedirect(route('pages.contact'));

        $this->post(route('pages.report.submit'), [
            'name' => 'Bob Rights',
            'email' => 'bob@example.com',
            'reason' => 'copyright_dmca',
            'target_url' => 'https://example.com/video/42',
            'message' => 'Please review and block this unauthorized clip.',
        ])->assertRedirect(route('pages.report'));

        $messages = $svc->getInboxMessages();
        $this->assertCount(2, $messages);
        $this->assertSame(2, $svc->getOpenInboxCount());
        $this->assertSame('report', $messages[0]['type']);
        $this->assertSame('contact', $messages[1]['type']);
    }

    public function test_admin_can_manage_pages_menus_custom_pages_xss_sanitization_and_inbox(): void
    {
        $admin = ['terabox_admin_authenticated' => true];

        $this->withSession($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Pages &amp; Menus', false)
            ->assertSee('Global Header, Footer &amp; Form Controls', false)
            ->assertSee('Beginner Setup &amp; Troubleshooting Guide', false);

        // Save global header/footer config
        $this->withSession($admin)
            ->post(route('admin.pages.config'), [
                'site_name' => 'My Media Hub',
                'footer_tagline' => 'Clean, simple downloads.',
                'footer_copyright' => '© 2026 My Media Hub.',
                'contact_email' => 'hello@mymedia.example',
                'show_header_guide' => '0',
                'show_header_extension' => '1',
                'show_header_docs' => '1',
                'show_footer_links' => '1',
                'enable_contact_form' => '1',
                'enable_report_form' => '1',
            ])->assertRedirect(route('admin.dashboard').'#pages');

        $this->get('/')
            ->assertOk()
            ->assertSee('My Media Hub')
            ->assertSee('Clean, simple downloads.')
            ->assertSee('hello@mymedia.example');

        // Edit page with unsafe HTML and confirm sanitization
        $this->withSession($admin)
            ->post(route('admin.pages.save', 'privacy-policy'), [
                'title' => 'Updated Privacy',
                'nav_label' => 'Privacy',
                'meta_description' => 'Updated desc',
                'body' => '<p onclick="alert(1)">Safe text</p><script>evil()</script><a href="javascript:alert(2)">Bad</a>',
                'order' => 30,
                'enabled' => '1',
                'show_in_header' => '1',
                'show_in_footer' => '1',
            ])->assertRedirect(route('admin.dashboard').'#pages');

        $this->get('/privacy-policy')
            ->assertOk()
            ->assertSee('Updated Privacy')
            ->assertSee('Safe text')
            ->assertDontSee('<script>evil()</script>', false)
            ->assertDontSee('evil()', false)
            ->assertDontSee('onclick="alert(1)"', false)
            ->assertDontSee('javascript:', false);

        // Disable page -> 404
        $this->withSession($admin)
            ->post(route('admin.pages.save', 'disclaimer'), [
                'title' => 'Disclaimer',
                'nav_label' => 'Disclaimer',
                'meta_description' => '',
                'body' => '<p>Hidden</p>',
                'order' => 60,
            ])->assertRedirect(route('admin.dashboard').'#pages');
        $this->get('/disclaimer')->assertNotFound();

        // Reset built-in page -> live again
        $this->withSession($admin)
            ->post(route('admin.pages.reset', 'disclaimer'))
            ->assertRedirect(route('admin.dashboard').'#pages');
        $this->get('/disclaimer')->assertOk()->assertSee('Disclaimer');

        // Create & delete custom page
        $this->withSession($admin)
            ->post(route('admin.pages.create'), [
                'slug' => 'dmca-faq',
                'title' => 'DMCA FAQ',
                'nav_label' => 'DMCA FAQ',
                'meta_description' => 'Quick answers',
                'body' => '<p>Custom answer body.</p>',
                'order' => 85,
                'enabled' => '1',
                'show_in_footer' => '1',
            ])->assertRedirect(route('admin.dashboard').'#pages');
        $this->get('/page/dmca-faq')->assertOk()->assertSee('Custom answer body.');

        $this->withSession($admin)
            ->delete(route('admin.pages.delete', 'dmca-faq'))
            ->assertRedirect(route('admin.dashboard').'#pages');
        $this->get('/page/dmca-faq')->assertNotFound();

        // Inbox resolve & clear
        $msg = app(SitePagesService::class)->addInboxMessage([
            'type' => 'contact',
            'name' => 'Test User',
            'email' => 'test@example.com',
            'subject' => 'Help',
            'message' => 'Testing inbox flow.',
        ]);
        $this->withSession($admin)
            ->post(route('admin.pages.inbox.toggle', $msg['id']))
            ->assertRedirect(route('admin.dashboard').'#pages');
        $this->assertSame(0, app(SitePagesService::class)->getOpenInboxCount());

        $this->withSession($admin)
            ->post(route('admin.pages.inbox.clear_resolved'))
            ->assertRedirect(route('admin.dashboard').'#pages');
        $this->assertCount(0, app(SitePagesService::class)->getInboxMessages());
    }
}
