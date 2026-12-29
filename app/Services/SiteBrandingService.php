<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * ============================================================================
 * HOA Downloader — Site Branding, Favicon, Logo & Global SEO Service
 * ============================================================================
 * Purpose:
 *   Centralizes uploaded site favicon, Apple touch icon, brand logos (SVG, WebP,
 *   PNG, JPG/JPEG, GIF, AVIF), Open Graph preview image, website SEO metadata,
 *   search-console verification codes, GA4 measurement ID, social links, and
 *   dynamic PWA web manifest settings.
 *
 * Security / Key Invariants:
 *   - Persisted in existing `terabox_settings` table (zero DB migrations).
 *   - Assets live in `public/uploads/branding/` (protected from Updater wipes
 *     and works on shared hosts without `storage:link` symlinks).
 *   - Uploaded SVGs are strictly sanitized (no <script>, <foreignObject>,
 *     <iframe>, <object>, <embed>, <link>, DTD/ENTITY, on* handlers, or
 *     javascript:/data:text/html URIs).
 *   - Raster images are validated via real content checks (`@getimagesize` /
 *     binary signature check for ICO) — never trusting file extension alone.
 *
 * Related Files:
 *   - app/Http/Controllers/Admin/SiteBrandingAdminController.php
 *   - resources/views/admin/dashboard.branding.blade.php
 *   - resources/views/partials/site-head-branding.blade.php
 *   - resources/views/partials/brand-logo-mark.blade.php
 * ============================================================================
 */
class SiteBrandingService
{
    private const TABLE = 'terabox_settings';

    private const KEY_SETTINGS = 'site_branding_seo';

    private const CACHE_KEY = 'hoa:site_branding_seo:v1';

    private const UPLOAD_SUBDIR = 'uploads/branding';

    public const DEFAULT_LOGO_PATH = 'brand/hoa-downloader-logo.svg';

    public const DEFAULT_FAVICON_PATH = 'brand/hoa-downloader-favicon.svg';

    /** @var array<string, array{label: string, max_kb: int, exts: list<string>, mimes: list<string>}> */
    public const ASSET_SLOTS = [
        'favicon' => [
            'label' => 'Site Favicon',
            'max_kb' => 2048,
            'exts' => ['ico', 'png', 'svg', 'webp', 'jpg', 'jpeg', 'gif'],
            'mimes' => ['image/x-icon', 'image/vnd.microsoft.icon', 'image/png', 'image/svg+xml', 'image/webp', 'image/jpeg', 'image/gif'],
        ],
        'apple_touch_icon' => [
            'label' => 'Apple Touch Icon (180x180)',
            'max_kb' => 2048,
            'exts' => ['png', 'webp', 'jpg', 'jpeg'],
            'mimes' => ['image/png', 'image/webp', 'image/jpeg'],
        ],
        'logo' => [
            'label' => 'Primary Brand Logo',
            'max_kb' => 4096,
            'exts' => ['svg', 'webp', 'png', 'jpg', 'jpeg', 'gif', 'avif'],
            'mimes' => ['image/svg+xml', 'image/webp', 'image/png', 'image/jpeg', 'image/gif', 'image/avif'],
        ],
        'logo_dark' => [
            'label' => 'Light / Alternate Logo',
            'max_kb' => 4096,
            'exts' => ['svg', 'webp', 'png', 'jpg', 'jpeg', 'gif', 'avif'],
            'mimes' => ['image/svg+xml', 'image/webp', 'image/png', 'image/jpeg', 'image/gif', 'image/avif'],
        ],
        'og_image' => [
            'label' => 'Social Share / OG Image (1200x630)',
            'max_kb' => 5120,
            'exts' => ['png', 'jpg', 'jpeg', 'webp'],
            'mimes' => ['image/png', 'image/jpeg', 'image/webp'],
        ],
    ];

    /**
     * @return array<string, mixed>
     */
    public function get(): array
    {
        $stored = Cache::remember(self::CACHE_KEY, 300, function (): array {
            try {
                if (! Schema::hasTable(self::TABLE)) {
                    return [];
                }
                $row = DB::table(self::TABLE)->where('key', self::KEY_SETTINGS)->first();
                if (! $row || ! is_string($row->value)) {
                    return [];
                }
                $decoded = json_decode($row->value, true);

                return is_array($decoded) ? $decoded : [];
            } catch (\Throwable) {
                return [];
            }
        });

        return array_merge($this->defaults(), $stored);
    }

    /**
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        $appName = (string) config('app.name', 'HOA Downloader');

        return [
            // Brand identity
            'brand_name' => $appName,
            'brand_short_name' => 'HOA',
            'brand_tagline' => 'Fast, private multi-platform video and audio downloader.',
            'logo_height' => 34,
            'show_logo_text' => true,
            'theme_color' => '#070b14',
            'accent_color' => '#2563eb',

            // Uploaded asset metadata (relative path under public/, public URL, mime, bytes, ext, width/height)
            'assets' => [
                'favicon' => null,
                'apple_touch_icon' => null,
                'logo' => null,
                'logo_dark' => null,
                'og_image' => null,
            ],

            // SEO metadata
            'seo_title' => "{$appName} — Free Online Video & Audio Downloader",
            'seo_title_suffix' => "— {$appName}",
            'seo_meta_description' => 'Download videos, MP3 audio, and shared files from TeraBox, YouTube, Facebook, Instagram, and X/Twitter in HD or 4K. Fast, mobile-friendly, and free.',
            'seo_meta_keywords' => 'HOA Downloader, TeraBox video downloader, online video downloader, save video MP4, download MP3 audio, HelpOfAi',
            'seo_author' => (string) config('app.author', 'Rajib Adhikary and the HelpOfAi team'),
            'seo_robots' => 'index, follow',
            'seo_canonical_base' => '',
            'og_type' => 'website',
            'twitter_card' => 'summary_large_image',
            'twitter_handle' => '',
            'organization_jsonld' => true,
            'schema_website' => true,
            'schema_webapp' => true,
            'schema_breadcrumbs' => true,
            'schema_faq' => true,

            // Search Console verification & Analytics
            'verify_google' => '',
            'verify_bing' => '',
            'verify_yandex' => '',
            'verify_pinterest' => '',
            'ga_measurement_id' => '',

            // Social links
            'social_facebook' => '',
            'social_twitter' => '',
            'social_instagram' => '',
            'social_youtube' => '',
            'social_telegram' => '',
            'social_github' => '',

            // PWA / Web App Manifest
            'pwa_enabled' => true,
            'pwa_short_name' => 'HOA DL',
            'pwa_description' => 'Fast multi-platform video, audio, and file downloader.',
            'pwa_bg_color' => '#070b14',
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public function save(array $overrides): array
    {
        $current = $this->get();
        $next = array_merge($current, $overrides);

        $this->persist($next);

        return $next;
    }

    /**
     * Public URL for an uploaded asset slot (with cache-busting version param), or null.
     */
    public function assetUrl(string $slot): ?string
    {
        $meta = $this->assetMeta($slot);
        if ($meta === null || empty($meta['path'])) {
            return null;
        }

        $abs = public_path(ltrim((string) $meta['path'], '/'));
        if (! is_file($abs)) {
            return null;
        }

        $url = asset(ltrim((string) $meta['path'], '/'));
        $ver = $meta['updated_at'] ?? null;

        return $ver ? $url.'?v='.$ver : $url;
    }

    /**
     * Built-in default asset URL for a slot (used when no custom upload exists).
     */
    public function defaultAssetUrl(string $slot): ?string
    {
        $path = match ($slot) {
            'logo', 'logo_dark' => self::DEFAULT_LOGO_PATH,
            'favicon', 'apple_touch_icon' => self::DEFAULT_FAVICON_PATH,
            default => null,
        };

        if ($path === null) {
            return null;
        }

        $abs = public_path($path);
        if (! is_file($abs)) {
            return null;
        }

        $ver = @filemtime($abs);

        return $ver ? asset($path).'?v='.$ver : asset($path);
    }

    /**
     * Active asset URL: uploaded custom file first, otherwise built-in animated SVG default.
     */
    public function effectiveAssetUrl(string $slot): ?string
    {
        return $this->assetUrl($slot) ?? $this->defaultAssetUrl($slot);
    }

    /**
     * Active asset MIME type (matches effectiveAssetUrl).
     */
    public function effectiveAssetMime(string $slot): string
    {
        $meta = $this->assetMeta($slot);
        if ($meta !== null && ! empty($meta['mime'])) {
            return (string) $meta['mime'];
        }

        return 'image/svg+xml';
    }

    /**
     * Absolute URL for Open Graph / JSON-LD image usage.
     */
    public function assetAbsoluteUrl(string $slot): ?string
    {
        $url = $this->effectiveAssetUrl($slot);
        if ($url === null) {
            return null;
        }

        return str_starts_with($url, 'http://') || str_starts_with($url, 'https://')
            ? $url
            : url($url);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function assetMeta(string $slot): ?array
    {
        $all = $this->get();
        $assets = is_array($all['assets'] ?? null) ? $all['assets'] : [];
        $meta = $assets[$slot] ?? null;

        return is_array($meta) && ! empty($meta['path']) ? $meta : null;
    }

    /**
     * Securely validate, sanitize (SVG), store, and register an uploaded branding asset.
     *
     * @return array<string, mixed>
     */
    public function storeAsset(string $slot, UploadedFile $file): array
    {
        if (! array_key_exists($slot, self::ASSET_SLOTS)) {
            throw new \InvalidArgumentException("Unknown branding asset slot: {$slot}");
        }

        $spec = self::ASSET_SLOTS[$slot];
        $ext = strtolower((string) $file->getClientOriginalExtension());
        if ($ext === 'jpeg') {
            $ext = 'jpg';
        }
        $allowedExts = array_map(static fn (string $e): string => $e === 'jpeg' ? 'jpg' : $e, $spec['exts']);
        if (! in_array($ext, $allowedExts, true)) {
            throw new \RuntimeException('Unsupported file format for '.$spec['label'].'. Allowed: '.strtoupper(implode(', ', $spec['exts'])).'.');
        }

        $sizeBytes = (int) $file->getSize();
        if ($sizeBytes <= 0 || $sizeBytes > $spec['max_kb'] * 1024) {
            throw new \RuntimeException($spec['label'].' must be under '.round($spec['max_kb'] / 1024, 1).' MB.');
        }

        $raw = (string) file_get_contents($file->getRealPath());
        if ($raw === '') {
            throw new \RuntimeException('Uploaded file is empty.');
        }

        $mime = 'application/octet-stream';
        $width = null;
        $height = null;

        if ($ext === 'svg') {
            $raw = $this->sanitizeSvg($raw);
            $mime = 'image/svg+xml';
        } elseif ($ext === 'ico') {
            $isIco = strlen($raw) >= 6 && substr($raw, 0, 4) === "\x00\x00\x01\x00";
            $isPng = str_starts_with($raw, "\x89PNG\r\n\x1a\n");
            if (! $isIco && ! $isPng) {
                throw new \RuntimeException('Uploaded .ico file is not a valid icon binary.');
            }
            $mime = $isIco ? 'image/x-icon' : 'image/png';
        } else {
            $info = @getimagesize($file->getRealPath());
            if (! is_array($info) || empty($info['mime'])) {
                if ($ext === 'avif' && str_contains(substr($raw, 0, 32), 'ftypavif')) {
                    $mime = 'image/avif';
                } else {
                    throw new \RuntimeException('Uploaded file is not a valid image.');
                }
            } else {
                $mime = (string) $info['mime'];
                if (! in_array($mime, $spec['mimes'], true)) {
                    throw new \RuntimeException("Detected image type ({$mime}) is not allowed for {$spec['label']}.");
                }
                $width = isset($info[0]) ? (int) $info[0] : null;
                $height = isset($info[1]) ? (int) $info[1] : null;
            }
        }

        $targetDir = public_path(self::UPLOAD_SUBDIR);
        if (! is_dir($targetDir) && ! @mkdir($targetDir, 0755, true) && ! is_dir($targetDir)) {
            throw new \RuntimeException('Could not create public/uploads/branding directory. Check folder permissions.');
        }

        $filename = $slot.'-'.Str::lower(Str::random(10)).'.'.$ext;
        $dest = $targetDir.DIRECTORY_SEPARATOR.$filename;
        if (@file_put_contents($dest, $raw) === false) {
            throw new \RuntimeException('Failed to write uploaded asset to public/uploads/branding/.');
        }

        // Remove previous file for this slot safely
        $this->removePhysicalAsset($this->assetMeta($slot));

        $meta = [
            'path' => self::UPLOAD_SUBDIR.'/'.$filename,
            'ext' => $ext,
            'mime' => $mime,
            'bytes' => strlen($raw),
            'width' => $width,
            'height' => $height,
            'original_name' => Str::limit(basename((string) $file->getClientOriginalName()), 80, ''),
            'updated_at' => time(),
        ];

        $current = $this->get();
        $assets = is_array($current['assets'] ?? null) ? $current['assets'] : [];
        $assets[$slot] = $meta;
        $current['assets'] = $assets;
        $this->persist($current);

        return $meta;
    }

    public function deleteAsset(string $slot): bool
    {
        if (! array_key_exists($slot, self::ASSET_SLOTS)) {
            return false;
        }

        $current = $this->get();
        $assets = is_array($current['assets'] ?? null) ? $current['assets'] : [];
        $existing = is_array($assets[$slot] ?? null) ? $assets[$slot] : null;

        $this->removePhysicalAsset($existing);

        $assets[$slot] = null;
        $current['assets'] = $assets;
        $this->persist($current);

        return true;
    }

    /**
     * Strict allowlist sanitizer for uploaded SVG brand logos and favicons.
     */
    public function sanitizeSvg(string $svg): string
    {
        $clean = trim($svg);
        // Reject XML DTD / ENTITY declarations (prevents XXE & billion laughs)
        $clean = preg_replace('/<!DOCTYPE[^>]*(\[.*?\])?>/is', '', $clean) ?? $clean;
        $clean = preg_replace('/<!ENTITY[^>]*>/is', '', $clean) ?? $clean;
        // Strip dangerous container elements completely (including inner text)
        $clean = preg_replace('#<(script|foreignObject|iframe|object|embed|link|meta|style)\b[^>]*>.*?</\1>#is', '', $clean) ?? $clean;
        $clean = preg_replace('#<(script|foreignObject|iframe|object|embed|link|meta)\b[^>]*\/?>#is', '', $clean) ?? $clean;
        // Strip inline event handlers (onclick=, onload=, onmouseover=, etc.)
        $clean = preg_replace('/\s+on[a-z0-9_-]*\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/is', '', $clean) ?? $clean;
        // Neutralize javascript:, vbscript:, and data:text/html URIs in href/src/xlink:href
        $clean = preg_replace('/\s+(xlink:href|href|src)\s*=\s*(["\'])\s*(?:javascript|vbscript|data\s*:\s*text\/html)[^"\']*\2/is', '', $clean) ?? $clean;
        // Strip CSS expression() / url(javascript:...) inside style attributes
        $clean = preg_replace('/\s+style\s*=\s*(["\'])[^"\']*(?:expression|javascript:|vbscript:)[^"\']*\1/is', '', $clean) ?? $clean;

        if (! preg_match('/<svg\b[^>]*>/i', $clean)) {
            throw new \RuntimeException('Uploaded SVG file does not contain a valid <svg> root element.');
        }

        return trim($clean);
    }

    /**
     * Build dynamic PWA Web App Manifest array served at `/manifest.webmanifest`.
     *
     * @return array<string, mixed>
     */
    public function buildManifest(): array
    {
        $b = $this->get();
        $icons = [];

        $seen = [];
        foreach (['apple_touch_icon', 'favicon', 'logo'] as $slot) {
            $meta = $this->assetMeta($slot);
            $url = $this->effectiveAssetUrl($slot);
            if ($url === null || isset($seen[$url])) {
                continue;
            }
            $seen[$url] = true;
            $sizes = ($meta !== null && ! empty($meta['width']) && ! empty($meta['height']))
                ? $meta['width'].'x'.$meta['height']
                : (($meta['ext'] ?? 'svg') === 'svg' ? 'any' : ($slot === 'apple_touch_icon' ? '180x180' : '192x192'));
            $icons[] = [
                'src' => $url,
                'sizes' => $sizes,
                'type' => $this->effectiveAssetMime($slot),
            ];
        }

        return [
            'name' => (string) ($b['brand_name'] ?? config('app.name', 'HOA Downloader')),
            'short_name' => (string) ($b['pwa_short_name'] ?: ($b['brand_short_name'] ?? 'HOA')),
            'description' => (string) ($b['pwa_description'] ?: ($b['seo_meta_description'] ?? '')),
            'start_url' => '/',
            'display' => 'standalone',
            'background_color' => (string) ($b['pwa_bg_color'] ?: '#070b14'),
            'theme_color' => (string) ($b['theme_color'] ?: '#070b14'),
            'icons' => $icons,
        ];
    }

    /**
     * Return non-empty social profile URLs for Organization schema `sameAs`.
     *
     * @return list<string>
     */
    public function socialUrls(): array
    {
        $b = $this->get();
        $urls = [];
        foreach (['social_facebook', 'social_twitter', 'social_instagram', 'social_youtube', 'social_telegram', 'social_github'] as $key) {
            $val = trim((string) ($b[$key] ?? ''));
            if ($val !== '' && preg_match('#^https?://#i', $val) === 1) {
                $urls[] = $val;
            }
        }

        return $urls;
    }

    public function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @param  array<string, mixed>|null  $meta
     */
    private function removePhysicalAsset(?array $meta): void
    {
        if (! is_array($meta) || empty($meta['path'])) {
            return;
        }

        $baseDir = realpath(public_path(self::UPLOAD_SUBDIR));
        $target = realpath(public_path(ltrim((string) $meta['path'], '/')));
        if ($baseDir !== false && $target !== false && str_starts_with($target, $baseDir.DIRECTORY_SEPARATOR) && is_file($target)) {
            @unlink($target);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function persist(array $data): void
    {
        if (! Schema::hasTable(self::TABLE)) {
            throw new \RuntimeException('Settings table is unavailable.');
        }

        $payload = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $now = now();
        $exists = DB::table(self::TABLE)->where('key', self::KEY_SETTINGS)->exists();

        if ($exists) {
            DB::table(self::TABLE)->where('key', self::KEY_SETTINGS)->update([
                'value' => $payload,
                'updated_at' => $now,
            ]);
        } else {
            DB::table(self::TABLE)->insert([
                'key' => self::KEY_SETTINGS,
                'value' => $payload,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $this->forgetCache();
    }
}
