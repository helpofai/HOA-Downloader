<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Http\Controllers;

use App\Services\SitePagesService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Renders managed legal & informational pages (/privacy-policy, /terms, /about,
 * /contact, /report, /disclaimer, /cookie-policy, /page/{slug}) and processes
 * rate-limited Contact & Report/DMCA submissions.
 */
class SitePageController extends Controller
{
    public function __construct(
        private readonly SitePagesService $pages,
    ) {}

    public function privacy(): View
    {
        return $this->renderSlug('privacy-policy');
    }

    public function terms(): View
    {
        return $this->renderSlug('terms');
    }

    public function about(): View
    {
        return $this->renderSlug('about');
    }

    public function contact(): View
    {
        return $this->renderSlug('contact');
    }

    public function report(): View
    {
        return $this->renderSlug('report');
    }

    public function disclaimer(): View
    {
        return $this->renderSlug('disclaimer');
    }

    public function cookies(): View
    {
        return $this->renderSlug('cookie-policy');
    }

    public function faq(): View
    {
        return $this->renderSlug('faq');
    }

    public function disclosure(): View
    {
        return $this->renderSlug('disclosure');
    }

    public function acceptableUse(): View
    {
        return $this->renderSlug('acceptable-use');
    }

    public function refundPolicy(): View
    {
        return $this->renderSlug('refund-policy');
    }

    public function showCustom(string $slug): View
    {
        return $this->renderSlug($slug);
    }

    /**
     * Generates a dynamic XML sitemap covering core public pages and every published managed page.
     */
    public function sitemap(): Response
    {
        $entries = [
            ['loc' => route('home'), 'lastmod' => now()->toDateString(), 'priority' => '1.0'],
            ['loc' => route('welcome'), 'lastmod' => now()->toDateString(), 'priority' => '0.8'],
            ['loc' => route('extension.index'), 'lastmod' => now()->toDateString(), 'priority' => '0.9'],
            ['loc' => route('docs'), 'lastmod' => now()->toDateString(), 'priority' => '0.8'],
        ];

        foreach ($this->pages->getAllPages() as $page) {
            if (empty($page['enabled'])) {
                continue;
            }
            $entries[] = [
                'loc' => $this->pages->urlForSlug($page['slug']),
                'lastmod' => (string) ($page['updated_at'] ?? now()->toDateString()),
                'priority' => in_array($page['slug'], ['about', 'faq', 'privacy-policy', 'terms'], true) ? '0.7' : '0.5',
            ];
        }

        $xml = ['<?xml version="1.0" encoding="UTF-8"?>', '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'];
        foreach ($entries as $e) {
            $loc = htmlspecialchars($e['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $mod = htmlspecialchars($e['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $xml[] = "  <url><loc>{$loc}</loc><lastmod>{$mod}</lastmod><priority>{$e['priority']}</priority></url>";
        }
        $xml[] = '</urlset>';

        return response(implode("\n", $xml), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=1800',
        ]);
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /portal',
            'Disallow: /api',
            'Sitemap: '.route('sitemap'),
            '',
        ];

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function submitContact(Request $request): RedirectResponse
    {
        $config = $this->pages->getConfig();
        if (empty($config['enable_contact_form'])) {
            abort(403, 'Contact form is currently disabled.');
        }

        // Silent honeypot check to drop automated spam bots cleanly
        if (trim((string) $request->input('website', '')) !== '') {
            return redirect()->route('pages.contact')->with('status', 'Thank you! Your message has been received.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:180'],
            'subject' => ['required', 'string', 'min:3', 'max:180'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        $this->pages->addInboxMessage([
            'type' => 'contact',
            'name' => $validated['name'],
            'email' => $validated['email'],
            'subject' => $validated['subject'],
            'message' => $validated['message'],
            'ip' => (string) $request->ip(),
        ]);

        return redirect()->route('pages.contact')->with('status', 'Thank you! Your message has been sent and queued for review.');
    }

    public function submitReport(Request $request): RedirectResponse
    {
        $config = $this->pages->getConfig();
        if (empty($config['enable_report_form'])) {
            abort(403, 'Report form is currently disabled.');
        }

        if (trim((string) $request->input('website', '')) !== '') {
            return redirect()->route('pages.report')->with('status', 'Thank you! Your report has been received.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:180'],
            'reason' => ['required', 'string', 'in:copyright_dmca,illegal_content,broken_link,abuse_spam,privacy_removal,other'],
            'target_url' => ['required', 'string', 'max:500'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        $this->pages->addInboxMessage([
            'type' => 'report',
            'name' => $validated['name'],
            'email' => $validated['email'],
            'subject' => 'Report: '.str_replace('_', ' ', ucfirst($validated['reason'])),
            'reason' => $validated['reason'],
            'target_url' => $validated['target_url'],
            'message' => $validated['message'],
            'ip' => (string) $request->ip(),
        ]);

        return redirect()->route('pages.report')->with('status', 'Your report has been logged for administrator review. Thank you.');
    }

    private function renderSlug(string $slug): View
    {
        $page = $this->pages->getPage($slug);
        if ($page === null || empty($page['enabled'])) {
            abort(404);
        }

        return view('pages.show', [
            'page' => $page,
            'siteConfig' => $this->pages->getConfig(),
            'headerPages' => $this->pages->getHeaderPages(),
            'footerPages' => $this->pages->getFooterPages(),
            'pagesService' => $this->pages,
        ]);
    }
}
