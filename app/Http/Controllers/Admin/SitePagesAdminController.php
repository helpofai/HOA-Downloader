<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SitePagesService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Admin Control Center actions for /admin#pages:
 *  - Global header/footer branding, tagline, copyright, email & nav toggles
 *  - Built-in legal/info page editor & visibility controls
 *  - Custom page creation & deletion (/page/{slug})
 *  - Contact & Report/DMCA inbox triage
 */
class SitePagesAdminController extends Controller
{
    public function __construct(
        private readonly SitePagesService $pages,
    ) {}

    public function saveConfig(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'site_name' => ['required', 'string', 'min:2', 'max:80'],
            'footer_tagline' => ['nullable', 'string', 'max:200'],
            'footer_copyright' => ['nullable', 'string', 'max:160'],
            'contact_email' => ['nullable', 'email', 'max:150'],
        ]);

        $this->pages->saveConfig([
            ...$validated,
            'show_header_guide' => $request->boolean('show_header_guide'),
            'show_header_extension' => $request->boolean('show_header_extension'),
            'show_header_docs' => $request->boolean('show_header_docs'),
            'show_footer_links' => $request->boolean('show_footer_links'),
            'enable_contact_form' => $request->boolean('enable_contact_form'),
            'enable_report_form' => $request->boolean('enable_report_form'),
        ]);

        return redirect()->route('admin.dashboard')->with('status', 'Header, footer & page settings saved.')->withFragment('pages');
    }

    public function savePage(Request $request, string $slug): RedirectResponse
    {
        $existing = $this->pages->getPage($slug);
        if ($existing === null) {
            return redirect()->route('admin.dashboard')->with('error', 'Page not found.')->withFragment('pages');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:120'],
            'nav_label' => ['required', 'string', 'min:1', 'max:40'],
            'meta_description' => ['nullable', 'string', 'max:220'],
            'body' => ['required', 'string', 'max:30000'],
            'order' => ['nullable', 'integer', 'min:1', 'max:999'],
        ]);

        $this->pages->savePage($slug, [
            ...$validated,
            'enabled' => $request->boolean('enabled'),
            'show_in_header' => $request->boolean('show_in_header'),
            'show_in_footer' => $request->boolean('show_in_footer'),
        ]);

        return redirect()->route('admin.dashboard')->with('status', "Saved page \"{$validated['title']}\".")->withFragment('pages');
    }

    public function createPage(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'slug' => ['required', 'string', 'min:2', 'max:60'],
            'title' => ['required', 'string', 'min:2', 'max:120'],
            'nav_label' => ['required', 'string', 'min:1', 'max:40'],
            'meta_description' => ['nullable', 'string', 'max:220'],
            'body' => ['required', 'string', 'max:30000'],
            'order' => ['nullable', 'integer', 'min:1', 'max:999'],
        ]);

        $cleanSlug = $this->pages->normalizeSlug($validated['slug']);
        if ($cleanSlug === '' || $this->pages->getPage($cleanSlug) !== null) {
            return redirect()->route('admin.dashboard')->with('error', 'Slug is invalid or already exists.')->withFragment('pages');
        }

        $this->pages->savePage($cleanSlug, [
            ...$validated,
            'enabled' => $request->boolean('enabled', true),
            'show_in_header' => $request->boolean('show_in_header'),
            'show_in_footer' => $request->boolean('show_in_footer', true),
        ]);

        return redirect()->route('admin.dashboard')->with('status', "Created custom page /page/{$cleanSlug}.")->withFragment('pages');
    }

    public function resetPage(string $slug): RedirectResponse
    {
        if (! $this->pages->resetPage($slug)) {
            return redirect()->route('admin.dashboard')->with('error', 'Only built-in pages can be reset to defaults.')->withFragment('pages');
        }

        return redirect()->route('admin.dashboard')->with('status', "Reset page \"{$slug}\" to default content.")->withFragment('pages');
    }

    public function deletePage(string $slug): RedirectResponse
    {
        if (! $this->pages->deleteCustomPage($slug)) {
            return redirect()->route('admin.dashboard')->with('error', 'Built-in pages cannot be deleted — disable them instead.')->withFragment('pages');
        }

        return redirect()->route('admin.dashboard')->with('status', "Deleted custom page /page/{$slug}.")->withFragment('pages');
    }

    public function toggleInboxMessage(string $id): RedirectResponse
    {
        if (! $this->pages->markInboxResolved($id)) {
            return redirect()->route('admin.dashboard')->with('error', 'Message not found.')->withFragment('pages');
        }

        return redirect()->route('admin.dashboard')->with('status', 'Updated message status.')->withFragment('pages');
    }

    public function deleteInboxMessage(string $id): RedirectResponse
    {
        if (! $this->pages->deleteInboxMessage($id)) {
            return redirect()->route('admin.dashboard')->with('error', 'Message not found.')->withFragment('pages');
        }

        return redirect()->route('admin.dashboard')->with('status', 'Deleted message from inbox.')->withFragment('pages');
    }

    public function clearResolvedInbox(): RedirectResponse
    {
        $removed = $this->pages->clearResolvedInbox();

        return redirect()->route('admin.dashboard')->with('status', "Cleared {$removed} resolved message(s).")->withFragment('pages');
    }
}
