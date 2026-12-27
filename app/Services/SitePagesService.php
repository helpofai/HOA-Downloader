<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * ============================================================================
 * HOA Downloader — Managed Site Pages, Header/Footer & Inbox Service
 * ============================================================================
 * Purpose:
 *   Powers legal/info pages (Privacy Policy, Terms, About, Contact, Report /
 *   DMCA, Disclaimer, Cookie Policy, plus custom pages), header/footer menu
 *   toggles, brand tagline/copyright, and the Contact/Report submission inbox.
 *
 * Security / Key Invariants:
 *   - Persisted in existing `terabox_settings` table (zero DB migrations).
 *   - Page HTML bodies pass through strict allowlist sanitization (no <script>,
 *     <iframe>, inline event handlers, or javascript: URLs).
 *   - Inbox is capped at 200 entries and stores only validated user submissions.
 *
 * Related Files:
 *   - app/Http/Controllers/SitePageController.php
 *   - app/Http/Controllers/Admin/SitePagesAdminController.php
 *   - resources/views/partials/site-footer.blade.php
 *   - resources/views/pages/show.blade.php
 *   - resources/views/admin/dashboard.pages.blade.php
 * ============================================================================
 */
class SitePagesService
{
    private const TABLE = 'terabox_settings';

    private const KEY_CONFIG = 'site_pages_config';

    private const KEY_PAGES = 'site_pages_items';

    private const KEY_INBOX = 'site_pages_inbox';

    private const CACHE_KEY = 'hoa:site_pages:bundle:v1';

    private const MAX_INBOX_ITEMS = 200;

    // Built-in pages cannot be deleted (only disabled or reset to defaults)
    public const BUILTIN_SLUGS = [
        'privacy-policy',
        'terms',
        'about',
        'contact',
        'report',
        'disclaimer',
        'cookie-policy',
        'faq',
        'disclosure',
        'acceptable-use',
        'refund-policy',
    ];

    /**
     * @return array<string, mixed>
     */
    public function getConfig(): array
    {
        $bundle = $this->loadBundle();
        $stored = is_array($bundle['config'] ?? null) ? $bundle['config'] : [];

        return array_merge($this->defaultConfig(), $stored);
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultConfig(): array
    {
        return [
            'site_name' => (string) config('app.name', 'HOA Downloader'),
            'footer_tagline' => 'Fast, private multi-platform video and audio downloader.',
            'footer_copyright' => '© '.date('Y').' HOA Downloader. All rights reserved.',
            'contact_email' => 'support@example.com',
            'show_header_guide' => true,
            'show_header_extension' => true,
            'show_header_docs' => true,
            'show_footer_links' => true,
            'enable_contact_form' => true,
            'enable_report_form' => true,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveConfig(array $data): void
    {
        $current = $this->getConfig();
        $next = [
            'site_name' => $this->cleanText((string) ($data['site_name'] ?? $current['site_name']), 80) ?: 'HOA Downloader',
            'footer_tagline' => $this->cleanText((string) ($data['footer_tagline'] ?? $current['footer_tagline']), 200),
            'footer_copyright' => $this->cleanText((string) ($data['footer_copyright'] ?? $current['footer_copyright']), 160),
            'contact_email' => $this->cleanText((string) ($data['contact_email'] ?? $current['contact_email']), 150) ?: 'support@example.com',
            'show_header_guide' => (bool) ($data['show_header_guide'] ?? false),
            'show_header_extension' => (bool) ($data['show_header_extension'] ?? false),
            'show_header_docs' => (bool) ($data['show_header_docs'] ?? false),
            'show_footer_links' => (bool) ($data['show_footer_links'] ?? false),
            'enable_contact_form' => (bool) ($data['enable_contact_form'] ?? false),
            'enable_report_form' => (bool) ($data['enable_report_form'] ?? false),
        ];

        $this->writeKey(self::KEY_CONFIG, $next);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getAllPages(): array
    {
        $bundle = $this->loadBundle();
        $stored = is_array($bundle['pages'] ?? null) ? $bundle['pages'] : [];
        $defaults = $this->defaultPages();

        $merged = [];
        foreach ($defaults as $slug => $def) {
            $override = is_array($stored[$slug] ?? null) ? $stored[$slug] : [];
            $merged[$slug] = array_merge($def, $override, [
                'slug' => $slug,
                'is_builtin' => true,
            ]);
        }

        foreach ($stored as $slug => $item) {
            if (! is_array($item) || isset($merged[$slug])) {
                continue;
            }
            $cleanSlug = $this->normalizeSlug((string) $slug);
            if ($cleanSlug === '' || isset($merged[$cleanSlug])) {
                continue;
            }
            $merged[$cleanSlug] = [
                'slug' => $cleanSlug,
                'title' => (string) ($item['title'] ?? ucwords(str_replace('-', ' ', $cleanSlug))),
                'nav_label' => (string) ($item['nav_label'] ?? $item['title'] ?? ucwords(str_replace('-', ' ', $cleanSlug))),
                'meta_description' => (string) ($item['meta_description'] ?? ''),
                'body' => (string) ($item['body'] ?? ''),
                'enabled' => (bool) ($item['enabled'] ?? true),
                'show_in_header' => (bool) ($item['show_in_header'] ?? false),
                'show_in_footer' => (bool) ($item['show_in_footer'] ?? true),
                'order' => (int) ($item['order'] ?? 90),
                'form_type' => null,
                'updated_at' => (string) ($item['updated_at'] ?? now()->toDateString()),
                'is_builtin' => false,
            ];
        }

        $pages = array_values($merged);
        usort($pages, static fn (array $a, array $b): int => ((int) ($a['order'] ?? 99)) <=> ((int) ($b['order'] ?? 99)));

        return $pages;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getPage(string $slug): ?array
    {
        $target = $this->normalizeSlug($slug);
        foreach ($this->getAllPages() as $page) {
            if ($page['slug'] === $target) {
                return $page;
            }
        }

        return null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getHeaderPages(): array
    {
        return array_values(array_filter(
            $this->getAllPages(),
            static fn (array $p): bool => ! empty($p['enabled']) && ! empty($p['show_in_header'])
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getFooterPages(): array
    {
        return array_values(array_filter(
            $this->getAllPages(),
            static fn (array $p): bool => ! empty($p['enabled']) && ! empty($p['show_in_footer'])
        ));
    }

    public function urlForSlug(string $slug): string
    {
        return match ($slug) {
            'privacy-policy' => route('pages.privacy'),
            'terms' => route('pages.terms'),
            'about' => route('pages.about'),
            'contact' => route('pages.contact'),
            'report' => route('pages.report'),
            'disclaimer' => route('pages.disclaimer'),
            'cookie-policy' => route('pages.cookies'),
            'faq' => route('pages.faq'),
            'disclosure' => route('pages.disclosure'),
            'acceptable-use' => route('pages.acceptable_use'),
            'refund-policy' => route('pages.refund'),
            default => route('pages.custom', ['slug' => $slug]),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function savePage(string $slug, array $data): array
    {
        $cleanSlug = $this->normalizeSlug($slug);
        if ($cleanSlug === '') {
            throw new \InvalidArgumentException('Invalid page slug.');
        }

        $bundle = $this->loadBundle();
        $stored = is_array($bundle['pages'] ?? null) ? $bundle['pages'] : [];
        $existing = $this->getPage($cleanSlug) ?? [
            'slug' => $cleanSlug,
            'form_type' => null,
            'is_builtin' => false,
        ];

        $saved = [
            'slug' => $cleanSlug,
            'title' => $this->cleanText((string) ($data['title'] ?? $existing['title'] ?? 'Page'), 120),
            'nav_label' => $this->cleanText((string) ($data['nav_label'] ?? $existing['nav_label'] ?? 'Page'), 40),
            'meta_description' => $this->cleanText((string) ($data['meta_description'] ?? ''), 220),
            'body' => $this->sanitizeHtml((string) ($data['body'] ?? '')),
            'enabled' => (bool) ($data['enabled'] ?? false),
            'show_in_header' => (bool) ($data['show_in_header'] ?? false),
            'show_in_footer' => (bool) ($data['show_in_footer'] ?? false),
            'order' => max(1, min(999, (int) ($data['order'] ?? $existing['order'] ?? 50))),
            'form_type' => $existing['form_type'] ?? null,
            'updated_at' => now()->toDateString(),
        ];

        $stored[$cleanSlug] = $saved;
        $this->writeKey(self::KEY_PAGES, $stored);

        return $saved;
    }

    public function resetPage(string $slug): bool
    {
        $cleanSlug = $this->normalizeSlug($slug);
        $defaults = $this->defaultPages();
        if (! isset($defaults[$cleanSlug])) {
            return false;
        }

        $bundle = $this->loadBundle();
        $stored = is_array($bundle['pages'] ?? null) ? $bundle['pages'] : [];
        unset($stored[$cleanSlug]);
        $this->writeKey(self::KEY_PAGES, $stored);

        return true;
    }

    public function deleteCustomPage(string $slug): bool
    {
        $cleanSlug = $this->normalizeSlug($slug);
        if (in_array($cleanSlug, self::BUILTIN_SLUGS, true)) {
            return false;
        }

        $bundle = $this->loadBundle();
        $stored = is_array($bundle['pages'] ?? null) ? $bundle['pages'] : [];
        if (! isset($stored[$cleanSlug])) {
            return false;
        }

        unset($stored[$cleanSlug]);
        $this->writeKey(self::KEY_PAGES, $stored);

        return true;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getInboxMessages(): array
    {
        $bundle = $this->loadBundle();
        $items = is_array($bundle['inbox'] ?? null) ? $bundle['inbox'] : [];

        return array_values(array_filter($items, 'is_array'));
    }

    public function getOpenInboxCount(): int
    {
        return count(array_filter(
            $this->getInboxMessages(),
            static fn (array $m): bool => ($m['status'] ?? 'open') === 'open'
        ));
    }

    /**
     * @param  array<string, mixed>  $entry
     */
    public function addInboxMessage(array $entry): array
    {
        $messages = $this->getInboxMessages();
        $record = [
            'id' => (string) Str::uuid(),
            'type' => in_array($entry['type'] ?? '', ['contact', 'report'], true) ? $entry['type'] : 'contact',
            'name' => $this->cleanText((string) ($entry['name'] ?? ''), 120),
            'email' => $this->cleanText((string) ($entry['email'] ?? ''), 180),
            'subject' => $this->cleanText((string) ($entry['subject'] ?? ''), 180),
            'target_url' => $this->cleanText((string) ($entry['target_url'] ?? ''), 500),
            'reason' => $this->cleanText((string) ($entry['reason'] ?? ''), 80),
            'message' => $this->cleanText((string) ($entry['message'] ?? ''), 3000),
            'status' => 'open',
            'ip' => $this->cleanText((string) ($entry['ip'] ?? ''), 64),
            'created_at' => now()->toDateTimeString(),
        ];

        array_unshift($messages, $record);
        $messages = array_slice($messages, 0, self::MAX_INBOX_ITEMS);
        $this->writeKey(self::KEY_INBOX, $messages);

        return $record;
    }

    public function markInboxResolved(string $id): bool
    {
        $messages = $this->getInboxMessages();
        $found = false;
        foreach ($messages as &$m) {
            if (($m['id'] ?? '') === $id) {
                $m['status'] = ($m['status'] ?? 'open') === 'resolved' ? 'open' : 'resolved';
                $found = true;
                break;
            }
        }
        unset($m);

        if ($found) {
            $this->writeKey(self::KEY_INBOX, $messages);
        }

        return $found;
    }

    public function deleteInboxMessage(string $id): bool
    {
        $messages = $this->getInboxMessages();
        $filtered = array_values(array_filter(
            $messages,
            static fn (array $m): bool => ($m['id'] ?? '') !== $id
        ));

        if (count($filtered) === count($messages)) {
            return false;
        }

        $this->writeKey(self::KEY_INBOX, $filtered);

        return true;
    }

    public function clearResolvedInbox(): int
    {
        $messages = $this->getInboxMessages();
        $remaining = array_values(array_filter(
            $messages,
            static fn (array $m): bool => ($m['status'] ?? 'open') !== 'resolved'
        ));
        $removed = count($messages) - count($remaining);
        if ($removed > 0) {
            $this->writeKey(self::KEY_INBOX, $remaining);
        }

        return $removed;
    }

    public function normalizeSlug(string $raw): string
    {
        return Str::slug(trim($raw));
    }

    /**
     * Strict allowlist sanitizer so Admin-edited page HTML can never inject scripts or event handlers.
     */
    public function sanitizeHtml(string $html): string
    {
        // Strip script/style/iframe blocks including their inner text before allowlist tag filtering
        $cleaned = (string) preg_replace('#<(script|style|iframe|object|embed)\b[^>]*>.*?</\1>#is', '', $html);
        $allowed = '<p><br><h2><h3><h4><ul><ol><li><strong><b><em><i><a><code><blockquote><hr><table><thead><tbody><tr><th><td>';
        $stripped = strip_tags($cleaned, $allowed);

        // Remove inline event handlers (onclick=, onerror=, etc.) and javascript:/data: hrefs
        $stripped = (string) preg_replace('/\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $stripped);
        $stripped = (string) preg_replace('/\s+style\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $stripped);
        $stripped = (string) preg_replace_callback(
            '/href\s*=\s*("([^"]*)"|\'([^\']*)\')/i',
            static function (array $m): string {
                $url = trim((string) ($m[2] ?? $m[3] ?? ''));
                if ($url === '' || preg_match('/^(https?:\/\/|mailto:|\/|#)/i', $url)) {
                    return 'href="'.htmlspecialchars($url, ENT_QUOTES, 'UTF-8').'"';
                }

                return 'href="#"';
            },
            $stripped
        );

        return trim($stripped);
    }

    private function cleanText(string $value, int $maxLen): string
    {
        return mb_substr(trim(strip_tags($value)), 0, $maxLen);
    }

    /**
     * @return array{config: array<string, mixed>, pages: array<string, mixed>, inbox: list<array<string, mixed>>}
     */
    private function loadBundle(): array
    {
        try {
            if (! Schema::hasTable(self::TABLE)) {
                return ['config' => [], 'pages' => [], 'inbox' => []];
            }

            /** @var array{config: array<string, mixed>, pages: array<string, mixed>, inbox: list<array<string, mixed>>} $bundle */
            $bundle = Cache::remember(self::CACHE_KEY, 300, static function (): array {
                $rows = DB::table(self::TABLE)
                    ->whereIn('key', [self::KEY_CONFIG, self::KEY_PAGES, self::KEY_INBOX])
                    ->get(['key', 'value']);

                $out = ['config' => [], 'pages' => [], 'inbox' => []];
                foreach ($rows as $row) {
                    $decoded = json_decode((string) $row->value, true);
                    if (! is_array($decoded)) {
                        continue;
                    }
                    if ($row->key === self::KEY_CONFIG) {
                        $out['config'] = $decoded;
                    } elseif ($row->key === self::KEY_PAGES) {
                        $out['pages'] = $decoded;
                    } elseif ($row->key === self::KEY_INBOX) {
                        $out['inbox'] = $decoded;
                    }
                }

                return $out;
            });

            return $bundle;
        } catch (\Throwable) {
            return ['config' => [], 'pages' => [], 'inbox' => []];
        }
    }

    private function writeKey(string $key, mixed $value): void
    {
        $now = now();
        DB::table(self::TABLE)->updateOrInsert(
            ['key' => $key],
            [
                'value' => json_encode($value),
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function defaultPages(): array
    {
        /** @var array<string, array<string, mixed>> $pages */
        $pages = require config_path('site_pages_defaults.php');

        return $pages;
    }
}
