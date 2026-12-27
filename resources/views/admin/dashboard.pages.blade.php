{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
{{-- ==================== SECTION: PAGES, MENUS & LEGAL INBOX ==================== --}}
<section class="section-panel" data-section-panel="pages" data-title="Pages, Menus, Legal Policies &amp; Inbox">
    @php
        $pgSvc = $sitePagesService ?? app(\App\Services\SitePagesService::class);
        $pgCfg = $sitePagesConfig ?? $pgSvc->getConfig();
        $pgList = $sitePages ?? $pgSvc->getAllPages();
        $pgInbox = $siteInbox ?? $pgSvc->getInboxMessages();
        $pgOpen = $siteInboxOpenCount ?? $pgSvc->getOpenInboxCount();
    @endphp

    {{-- Summary KPIs --}}
    <div class="stat-grid" style="margin-bottom:16px;">
        <div class="stat-card">
            <div class="stat-label">Total Pages</div>
            <div class="stat-value">{{ count($pgList) }}</div>
            <div class="sub">{{ count(array_filter($pgList, fn ($p) => ! empty($p['enabled']))) }} published live</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Header Links</div>
            <div class="stat-value">{{ count(array_filter($pgList, fn ($p) => ! empty($p['enabled']) && ! empty($p['show_in_header']))) }}</div>
            <div class="sub">Dynamic policy links shown in top bar</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Footer Links</div>
            <div class="stat-value">{{ count(array_filter($pgList, fn ($p) => ! empty($p['enabled']) && ! empty($p['show_in_footer']))) }}</div>
            <div class="sub">Shown in shared site footer</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Inbox Messages</div>
            <div class="stat-value">{{ $pgOpen }}</div>
            <div class="sub">{{ count($pgInbox) }} total Contact / Report entries</div>
        </div>
    </div>

    {{-- 1. Global Header & Footer Settings --}}
    <div class="card" style="margin-bottom:16px;">
        <div class="card-head">
            <div>
                <h2>1. Global Header, Footer &amp; Form Controls</h2>
                <div class="sub">Customize branding, clean footer tagline, copyright line, support email, and built-in navigation links. Changes apply instantly site-wide (no database migration required).</div>
            </div>
        </div>
        <form method="POST" action="{{ route('admin.pages.config') }}">
            @csrf
            <div class="form-grid" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:12px;">
                <div class="field">
                    <label>Website Brand Name</label>
                    <input type="text" name="site_name" value="{{ $pgCfg['site_name'] ?? 'HOA Downloader' }}" maxlength="80" required>
                </div>
                <div class="field">
                    <label>Contact / Legal Email</label>
                    <input type="email" name="contact_email" value="{{ $pgCfg['contact_email'] ?? 'support@example.com' }}" maxlength="150">
                </div>
                <div class="field">
                    <label>Footer Tagline (short &amp; clean)</label>
                    <input type="text" name="footer_tagline" value="{{ $pgCfg['footer_tagline'] ?? '' }}" maxlength="200" placeholder="Fast, private multi-platform media downloader.">
                </div>
                <div class="field">
                    <label>Footer Copyright Line</label>
                    <input type="text" name="footer_copyright" value="{{ $pgCfg['footer_copyright'] ?? '' }}" maxlength="160" placeholder="© 2026 HOA Downloader. All rights reserved.">
                </div>
            </div>

            <div style="display:flex; flex-wrap:wrap; gap:14px; margin:12px 0 14px; font-size:0.86rem;">
                <label style="display:inline-flex; align-items:center; gap:6px; cursor:pointer;">
                    <input type="checkbox" name="show_header_guide" value="1" @checked(! empty($pgCfg['show_header_guide']))>
                    Show <strong>Guide</strong> in header
                </label>
                <label style="display:inline-flex; align-items:center; gap:6px; cursor:pointer;">
                    <input type="checkbox" name="show_header_extension" value="1" @checked(! empty($pgCfg['show_header_extension']))>
                    Show <strong>Extension</strong> in header
                </label>
                <label style="display:inline-flex; align-items:center; gap:6px; cursor:pointer;">
                    <input type="checkbox" name="show_header_docs" value="1" @checked(! empty($pgCfg['show_header_docs']))>
                    Show <strong>API Docs</strong> in header
                </label>
                <label style="display:inline-flex; align-items:center; gap:6px; cursor:pointer;">
                    <input type="checkbox" name="show_footer_links" value="1" @checked(! empty($pgCfg['show_footer_links']))>
                    Show legal links in footer
                </label>
                <label style="display:inline-flex; align-items:center; gap:6px; cursor:pointer;">
                    <input type="checkbox" name="enable_contact_form" value="1" @checked(! empty($pgCfg['enable_contact_form']))>
                    Enable <strong>Contact Us</strong> form
                </label>
                <label style="display:inline-flex; align-items:center; gap:6px; cursor:pointer;">
                    <input type="checkbox" name="enable_report_form" value="1" @checked(! empty($pgCfg['enable_report_form']))>
                    Enable <strong>Report / DMCA</strong> form
                </label>
            </div>

            <button type="submit" class="btn-primary">Save Header &amp; Footer Settings</button>
        </form>
    </div>

    {{-- 2. Contact & Report / DMCA Inbox --}}
    <div class="card" style="margin-bottom:16px;">
        <div class="card-head" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
            <div>
                <h2>2. Contact &amp; Report / DMCA Inbox ({{ $pgOpen }} open)</h2>
                <div class="sub">Messages sent from <code>/contact</code> and <code>/report</code> arrive here safely (rate-limited with honeypot spam protection).</div>
            </div>
            @if (count($pgInbox) > 0)
                <form method="POST" action="{{ route('admin.pages.inbox.clear_resolved') }}">
                    @csrf
                    <button type="submit" class="btn-sec btn-sm">Clear Resolved</button>
                </form>
            @endif
        </div>

        @if (count($pgInbox) === 0)
            <div class="sub" style="padding:12px 0;">No messages or reports received yet.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Sender</th>
                            <th>Details</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pgInbox as $msg)
                            <tr>
                                <td>
                                    <span class="pill {{ ($msg['type'] ?? '') === 'report' ? 'warn' : 'ok' }}">{{ strtoupper($msg['type'] ?? 'contact') }}</span>
                                    <div class="sub" style="margin-top:4px;">{{ $msg['created_at'] ?? '' }}</div>
                                </td>
                                <td>
                                    <strong>{{ $msg['name'] ?? 'Guest' }}</strong>
                                    <div class="sub">{{ $msg['email'] ?? '' }}</div>
                                    <div class="sub">IP: {{ $msg['ip'] ?? '—' }}</div>
                                </td>
                                <td style="max-width:420px;">
                                    <strong>{{ $msg['subject'] ?? '' }}</strong>
                                    @if (! empty($msg['target_url']))
                                        <div class="sub" style="word-break:break-all;">URL: <code>{{ $msg['target_url'] }}</code></div>
                                    @endif
                                    <div class="sub" style="margin-top:4px; white-space:pre-line;">{{ $msg['message'] ?? '' }}</div>
                                </td>
                                <td>
                                    <span class="pill {{ ($msg['status'] ?? 'open') === 'resolved' ? 'ok' : 'warn' }}">
                                        {{ ($msg['status'] ?? 'open') === 'resolved' ? 'Resolved' : 'Open' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="row-actions">
                                        <form method="POST" action="{{ route('admin.pages.inbox.toggle', $msg['id']) }}">
                                            @csrf
                                            <button type="submit" class="btn-sec btn-sm">{{ ($msg['status'] ?? 'open') === 'resolved' ? 'Reopen' : 'Resolve' }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.pages.inbox.delete', $msg['id']) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-danger btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- 3. Built-in & Custom Page Editor --}}
    <div class="card" style="margin-bottom:16px;">
        <div class="card-head">
            <div>
                <h2>3. Edit Pages &amp; Menu Visibility</h2>
                <div class="sub">Click any page below to edit its title, navigation label, SEO description, safe HTML content, and Header/Footer toggles.</div>
            </div>
        </div>

        <div style="display:flex; flex-direction:column; gap:10px;">
            @foreach ($pgList as $p)
                <details style="border:1px solid rgba(148,163,184,0.2); border-radius:12px; padding:12px 14px; background:rgba(15,23,42,0.5);">
                    <summary style="cursor:pointer; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; font-weight:700;">
                        <span>
                            {{ $p['title'] }}
                            <code style="margin-left:6px; font-weight:400;">{{ $pgSvc->urlForSlug($p['slug']) }}</code>
                        </span>
                        <span style="display:inline-flex; gap:6px; flex-wrap:wrap; font-size:0.75rem;">
                            <span class="pill {{ ! empty($p['enabled']) ? 'ok' : 'warn' }}">{{ ! empty($p['enabled']) ? 'Live' : 'Hidden' }}</span>
                            @if (! empty($p['show_in_header'])) <span class="pill ok">Header</span> @endif
                            @if (! empty($p['show_in_footer'])) <span class="pill ok">Footer</span> @endif
                            <span class="pill">Order {{ $p['order'] ?? 50 }}</span>
                        </span>
                    </summary>

                    <form method="POST" action="{{ route('admin.pages.save', $p['slug']) }}" style="margin-top:14px; padding-top:12px; border-top:1px solid rgba(148,163,184,0.14);">
                        @csrf
                        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:10px;">
                            <div class="field">
                                <label>Page Title</label>
                                <input type="text" name="title" value="{{ $p['title'] }}" required maxlength="120">
                            </div>
                            <div class="field">
                                <label>Menu Label (Short)</label>
                                <input type="text" name="nav_label" value="{{ $p['nav_label'] }}" required maxlength="40">
                            </div>
                            <div class="field">
                                <label>Menu Order</label>
                                <input type="number" name="order" value="{{ $p['order'] ?? 50 }}" min="1" max="999">
                            </div>
                        </div>
                        <div class="field">
                            <label>SEO Meta Description</label>
                            <input type="text" name="meta_description" value="{{ $p['meta_description'] ?? '' }}" maxlength="220">
                        </div>
                        <div class="field">
                            <label>Page Content (safe HTML: <code>&lt;p&gt; &lt;h2&gt; &lt;h3&gt; &lt;ul&gt; &lt;li&gt; &lt;strong&gt; &lt;a&gt; &lt;code&gt;</code>)</label>
                            <textarea name="body" rows="7" style="width:100%; font-family:ui-monospace,Consolas,monospace; font-size:0.84rem;" required>{{ $p['body'] }}</textarea>
                        </div>
                        <div style="display:flex; flex-wrap:wrap; gap:14px; margin:8px 0 12px; font-size:0.85rem;">
                            <label style="display:inline-flex; align-items:center; gap:6px; cursor:pointer;">
                                <input type="checkbox" name="enabled" value="1" @checked(! empty($p['enabled']))> Published (Live)
                            </label>
                            <label style="display:inline-flex; align-items:center; gap:6px; cursor:pointer;">
                                <input type="checkbox" name="show_in_header" value="1" @checked(! empty($p['show_in_header']))> Show in Header Menu
                            </label>
                            <label style="display:inline-flex; align-items:center; gap:6px; cursor:pointer;">
                                <input type="checkbox" name="show_in_footer" value="1" @checked(! empty($p['show_in_footer']))> Show in Footer Menu
                            </label>
                        </div>
                        <div class="row-actions" style="flex-wrap:wrap;">
                            <button type="submit" class="btn-primary btn-sm">Save Page</button>
                            <a href="{{ $pgSvc->urlForSlug($p['slug']) }}" target="_blank" rel="noopener" class="btn-sec btn-sm">View Live &#8599;</a>
                        </div>
                    </form>

                    <div class="row-actions" style="margin-top:10px; justify-content:flex-end;">
                        @if (! empty($p['is_builtin']))
                            <form method="POST" action="{{ route('admin.pages.reset', $p['slug']) }}">
                                @csrf
                                <button type="submit" class="btn-sec btn-sm">Reset Default Text</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('admin.pages.delete', $p['slug']) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-danger btn-sm">Delete Custom Page</button>
                            </form>
                        @endif
                    </div>
                </details>
            @endforeach
        </div>
    </div>

    {{-- 4. Create Custom Page --}}
    <div class="card" style="margin-bottom:16px;">
        <div class="card-head">
            <div>
                <h2>4. Create a Custom Page</h2>
                <div class="sub">Add extra pages (for example: <code>faq</code>, <code>dmca-policy</code>, or <code>affiliate-disclosure</code>). Accessible at <code>/page/{slug}</code>.</div>
            </div>
        </div>
        <form method="POST" action="{{ route('admin.pages.create') }}">
            @csrf
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:10px;">
                <div class="field">
                    <label>URL Slug (lowercase, dashes)</label>
                    <input type="text" name="slug" placeholder="example-faq" required maxlength="60">
                </div>
                <div class="field">
                    <label>Page Title</label>
                    <input type="text" name="title" placeholder="Frequently Asked Questions" required maxlength="120">
                </div>
                <div class="field">
                    <label>Menu Label</label>
                    <input type="text" name="nav_label" placeholder="FAQ" required maxlength="40">
                </div>
                <div class="field">
                    <label>Order</label>
                    <input type="number" name="order" value="80" min="1" max="999">
                </div>
            </div>
            <div class="field">
                <label>Meta Description</label>
                <input type="text" name="meta_description" placeholder="Short summary shown in search engines." maxlength="220">
            </div>
            <div class="field">
                <label>Page Content (safe HTML)</label>
                <textarea name="body" rows="5" placeholder="<p>Write your page content here...</p>" required></textarea>
            </div>
            <div style="display:flex; flex-wrap:wrap; gap:14px; margin:8px 0 12px; font-size:0.85rem;">
                <label style="display:inline-flex; align-items:center; gap:6px;"><input type="checkbox" name="enabled" value="1" checked> Publish immediately</label>
                <label style="display:inline-flex; align-items:center; gap:6px;"><input type="checkbox" name="show_in_header" value="1"> Show in Header</label>
                <label style="display:inline-flex; align-items:center; gap:6px;"><input type="checkbox" name="show_in_footer" value="1" checked> Show in Footer</label>
            </div>
            <button type="submit" class="btn-primary">Create Page</button>
        </form>
    </div>

    {{-- 5. Beginner Setup & Compliance Guide --}}
    <div class="card">
        <div class="card-head">
            <div>
                <h2>5. Beginner Setup &amp; Troubleshooting Guide</h2>
                <div class="sub">Quick steps for customizing your site's header, footer, and legal pages safely.</div>
            </div>
        </div>
        <div class="sub" style="line-height:1.7;">
            <p><strong>Step 1 — Set your real contact email:</strong> In Section 1 above, replace <code>support@example.com</code> with your real inbox (e.g. <code>contact@yourdomain.com</code>) and update the tagline &amp; copyright line.</p>
            <p><strong>Step 2 — Control Header vs. Footer clutter:</strong> Keep only 3–5 short labels in the header (e.g. <code>About</code>, <code>Contact</code>, <code>Privacy</code>, <code>Terms</code>, <code>Report</code>) and put longer legal pages like <code>Disclaimer</code> and <code>Cookies</code> in the footer only.</p>
            <p><strong>Step 3 — Safe HTML editing:</strong> Scripts (<code>&lt;script&gt;</code>), iframes, inline <code>onclick</code> handlers, and <code>javascript:</code> links are automatically stripped on save to keep visitors protected.</p>
            <p><strong>Step 4 — Review Contact &amp; DMCA reports:</strong> Whenever someone submits <code>/contact</code> or <code>/report</code>, the sidebar badge updates with the open count so you can resolve or delete entries right from Section 2.</p>
            <p><strong>Troubleshooting:</strong> If a page shows <code>404 Not Found</code>, expand that page in Section 3 and make sure <strong>Published (Live)</strong> is ticked and saved. Changes clear cache immediately.</p>
        </div>
    </div>
</section>
