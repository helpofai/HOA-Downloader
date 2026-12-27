<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SiteBrandingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Admin Control Center controller for `/admin#branding`:
 *  - Brand name, short name, tagline, colors, logo display options & PWA settings
 *  - Secure uploads/deletes for Favicon, Apple Touch Icon, Brand Logos (SVG/WebP/PNG/JPG/GIF/AVIF), and OG Image
 *  - Website SEO metadata, robots directives, social cards, Search Console verification & GA4 ID
 */
class SiteBrandingAdminController extends Controller
{
    public function __construct(
        private readonly SiteBrandingService $branding,
    ) {}

    public function saveBranding(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'brand_name' => ['required', 'string', 'min:2', 'max:80'],
            'brand_short_name' => ['nullable', 'string', 'max:12'],
            'brand_tagline' => ['nullable', 'string', 'max:200'],
            'logo_height' => ['required', 'integer', 'min:20', 'max:80'],
            'theme_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accent_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'pwa_short_name' => ['nullable', 'string', 'max:30'],
            'pwa_description' => ['nullable', 'string', 'max:200'],
            'pwa_bg_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'social_facebook' => ['nullable', 'url', 'max:255'],
            'social_twitter' => ['nullable', 'url', 'max:255'],
            'social_instagram' => ['nullable', 'url', 'max:255'],
            'social_youtube' => ['nullable', 'url', 'max:255'],
            'social_telegram' => ['nullable', 'url', 'max:255'],
            'social_github' => ['nullable', 'url', 'max:255'],
        ]);

        $this->branding->save([
            'brand_name' => trim($validated['brand_name']),
            'brand_short_name' => trim((string) ($validated['brand_short_name'] ?? 'HOA')) ?: 'HOA',
            'brand_tagline' => trim((string) ($validated['brand_tagline'] ?? '')),
            'logo_height' => (int) $validated['logo_height'],
            'show_logo_text' => $request->boolean('show_logo_text'),
            'theme_color' => strtolower($validated['theme_color']),
            'accent_color' => strtolower($validated['accent_color']),
            'pwa_enabled' => $request->boolean('pwa_enabled'),
            'pwa_short_name' => trim((string) ($validated['pwa_short_name'] ?? '')),
            'pwa_description' => trim((string) ($validated['pwa_description'] ?? '')),
            'pwa_bg_color' => strtolower((string) ($validated['pwa_bg_color'] ?? '#070b14')),
            'social_facebook' => trim((string) ($validated['social_facebook'] ?? '')),
            'social_twitter' => trim((string) ($validated['social_twitter'] ?? '')),
            'social_instagram' => trim((string) ($validated['social_instagram'] ?? '')),
            'social_youtube' => trim((string) ($validated['social_youtube'] ?? '')),
            'social_telegram' => trim((string) ($validated['social_telegram'] ?? '')),
            'social_github' => trim((string) ($validated['social_github'] ?? '')),
        ]);

        return redirect()->route('admin.dashboard')
            ->with('status', 'Brand identity, colors, social links & PWA settings saved.')
            ->withFragment('branding');
    }

    public function saveSeo(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'seo_title' => ['required', 'string', 'min:3', 'max:120'],
            'seo_title_suffix' => ['nullable', 'string', 'max:60'],
            'seo_meta_description' => ['required', 'string', 'max:320'],
            'seo_meta_keywords' => ['nullable', 'string', 'max:400'],
            'seo_author' => ['nullable', 'string', 'max:120'],
            'seo_robots' => ['required', Rule::in(['index, follow', 'index, nofollow', 'noindex, follow', 'noindex, nofollow'])],
            'seo_canonical_base' => ['nullable', 'url', 'max:255'],
            'og_type' => ['required', 'in:website,webapp'],
            'twitter_card' => ['required', 'in:summary_large_image,summary'],
            'twitter_handle' => ['nullable', 'string', 'max:60'],
            'verify_google' => ['nullable', 'string', 'max:128'],
            'verify_bing' => ['nullable', 'string', 'max:128'],
            'verify_yandex' => ['nullable', 'string', 'max:128'],
            'verify_pinterest' => ['nullable', 'string', 'max:128'],
            'ga_measurement_id' => ['nullable', 'regex:/^(G-[A-Z0-9]+)?$/i'],
        ]);

        $handle = trim((string) ($validated['twitter_handle'] ?? ''));
        if ($handle !== '' && ! str_starts_with($handle, '@')) {
            $handle = '@'.$handle;
        }

        $this->branding->save([
            'seo_title' => trim($validated['seo_title']),
            'seo_title_suffix' => trim((string) ($validated['seo_title_suffix'] ?? '')),
            'seo_meta_description' => trim($validated['seo_meta_description']),
            'seo_meta_keywords' => trim((string) ($validated['seo_meta_keywords'] ?? '')),
            'seo_author' => trim((string) ($validated['seo_author'] ?? '')),
            'seo_robots' => $validated['seo_robots'],
            'seo_canonical_base' => rtrim(trim((string) ($validated['seo_canonical_base'] ?? '')), '/'),
            'og_type' => $validated['og_type'],
            'twitter_card' => $validated['twitter_card'],
            'twitter_handle' => $handle,
            'organization_jsonld' => $request->boolean('organization_jsonld'),
            'schema_website' => $request->boolean('schema_website'),
            'schema_webapp' => $request->boolean('schema_webapp'),
            'schema_breadcrumbs' => $request->boolean('schema_breadcrumbs'),
            'schema_faq' => $request->boolean('schema_faq'),
            'verify_google' => trim((string) ($validated['verify_google'] ?? '')),
            'verify_bing' => trim((string) ($validated['verify_bing'] ?? '')),
            'verify_yandex' => trim((string) ($validated['verify_yandex'] ?? '')),
            'verify_pinterest' => trim((string) ($validated['verify_pinterest'] ?? '')),
            'ga_measurement_id' => strtoupper(trim((string) ($validated['ga_measurement_id'] ?? ''))),
        ]);

        return redirect()->route('admin.dashboard')
            ->with('status', 'Website SEO, verification codes & analytics settings saved.')
            ->withFragment('branding');
    }

    public function uploadAsset(Request $request, string $slot): RedirectResponse
    {
        if (! array_key_exists($slot, SiteBrandingService::ASSET_SLOTS)) {
            return redirect()->route('admin.dashboard')
                ->with('error', 'Unknown branding asset slot.')
                ->withFragment('branding');
        }

        $spec = SiteBrandingService::ASSET_SLOTS[$slot];
        $request->validate([
            'asset_file' => ['required', 'file', 'max:'.$spec['max_kb']],
        ]);

        try {
            $meta = $this->branding->storeAsset($slot, $request->file('asset_file'));
            $extLabel = strtoupper((string) ($meta['ext'] ?? 'file'));

            return redirect()->route('admin.dashboard')
                ->with('status', "Uploaded {$spec['label']} ({$extLabel}, ".number_format($meta['bytes'] / 1024, 1).' KB).')
                ->withFragment('branding');
        } catch (\Throwable $e) {
            return redirect()->route('admin.dashboard')
                ->with('error', $e->getMessage())
                ->withFragment('branding');
        }
    }

    public function deleteAsset(string $slot): RedirectResponse
    {
        if (! array_key_exists($slot, SiteBrandingService::ASSET_SLOTS)) {
            return redirect()->route('admin.dashboard')
                ->with('error', 'Unknown branding asset slot.')
                ->withFragment('branding');
        }

        $spec = SiteBrandingService::ASSET_SLOTS[$slot];
        $this->branding->deleteAsset($slot);

        return redirect()->route('admin.dashboard')
            ->with('status', "Removed {$spec['label']}. Default fallback icon is now active.")
            ->withFragment('branding');
    }
}
