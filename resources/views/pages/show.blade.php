{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $page['title'] }} — {{ $siteConfig['site_name'] ?? config('app.name', 'HOA Downloader') }}</title>
    <meta name="description" content="{{ $page['meta_description'] ?: $page['title'] }}">
    {!! view()->file(resource_path('views/partials/site-head-branding.blade.php'), [
        'schemaContext' => [
            'page_url' => url()->current(),
            'page_title' => $page['title'].' — '.($siteConfig['site_name'] ?? config('app.name', 'HOA Downloader')),
            'page_description' => $page['meta_description'] ?: $page['title'],
            'date_modified' => $page['updated_at'] ?? null,
            'breadcrumbs' => [
                ['name' => 'Home', 'url' => route('home')],
                ['name' => $page['title'], 'url' => url()->current()],
            ],
        ],
    ])->render() !!}
    <style>
{!! view()->file(resource_path('views/pages/styles.blade.php'), $__data)->render() !!}
    </style>
</head>
<body>
@php
    $__sanitizedBody = $pagesService->sanitizeHtml((string) ($page['body'] ?? ''));
    $__wordCount = str_word_count(strip_tags($__sanitizedBody));
    $__readMin = max(1, (int) ceil($__wordCount / 190));
    $__isFormPage = in_array($page['form_type'] ?? null, ['contact', 'report'], true);
    $__formEnabled = ($page['form_type'] ?? null) === 'contact'
        ? ! empty($siteConfig['enable_contact_form'])
        : ! empty($siteConfig['enable_report_form']);
@endphp

<div class="read-progress" id="readProgress" aria-hidden="true"></div>

<div class="wrap">
    <header class="nav">
        <a href="{{ route('home') }}" class="brand">
            @php $__pgBrandSvc = app(\App\Services\SiteBrandingService::class); $__pgBrand = $__pgBrandSvc->get(); $__pgCustom = $__pgBrandSvc->assetUrl('logo') !== null; @endphp
            {!! view()->file(resource_path('views/partials/brand-logo-mark.blade.php'), ['variant' => 'full', 'height' => 42])->render() !!}
            @if ($__pgCustom && ! empty($__pgBrand['show_logo_text']))
                <span>{{ $siteConfig['site_name'] ?? $__pgBrand['brand_name'] ?? config('app.name', 'HOA Downloader') }}</span>
            @endif
        </a>
        <nav class="nav-links" aria-label="Primary navigation">
            <a href="{{ route('home') }}" class="nav-btn primary">Downloader</a>
            @if (! empty($siteConfig['show_header_guide']))
                <a href="{{ route('welcome') }}" class="nav-btn">Guide</a>
            @endif
            @if (! empty($siteConfig['show_header_extension']))
                <a href="{{ route('extension.index') }}" class="nav-btn">Extension</a>
            @endif
            @if (! empty($siteConfig['show_header_docs']))
                <a href="{{ route('docs') }}" class="nav-btn">API Docs</a>
            @endif
            @foreach ($headerPages as $hp)
                <a href="{{ $pagesService->urlForSlug($hp['slug']) }}" class="nav-btn {{ $hp['slug'] === $page['slug'] ? 'active' : '' }}">{{ $hp['nav_label'] }}</a>
            @endforeach
            {!! view()->file(resource_path('views/partials/net-speed-meter.blade.php'))->render() !!}
        </nav>
    </header>

    <section class="page-hero">
        <div class="hero-top">
            <span class="eyebrow"><span class="dot"></span>{{ ($page['form_type'] ?? null) === 'contact' ? 'Support & Inquiries' : (($page['form_type'] ?? null) === 'report' ? 'Trust & Safety' : 'Official Policy & Info') }}</span>
            <div class="hero-actions">
                <button type="button" class="util-btn" id="copyPageLinkBtn">Copy Link</button>
                <button type="button" class="util-btn" onclick="window.print()">Print</button>
            </div>
        </div>
        <h1>{{ $page['title'] }}</h1>
        @if (! empty($page['meta_description']))
            <p class="hero-desc">{{ $page['meta_description'] }}</p>
        @endif
        <div class="meta-pills">
            <span class="meta-pill">&#128197; Updated {{ $page['updated_at'] ?? now()->toDateString() }}</span>
            <span class="meta-pill">&#9201; {{ $__readMin }} min read</span>
            @if (! empty($siteConfig['contact_email']))
                <span class="meta-pill">&#9993; <a href="mailto:{{ $siteConfig['contact_email'] }}">{{ $siteConfig['contact_email'] }}</a></span>
            @endif
        </div>
    </section>

    @if (session('status'))
        <div class="alert ok" role="status">&#10003; {{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert err" role="alert">&#9888; {{ $errors->first() }}</div>
    @endif

    @if ($__isFormPage && $__formEnabled)
        <div class="split-grid">
            <aside class="card">
                <div class="prose" id="pageProse">
                    {!! $__sanitizedBody !!}
                </div>
                <div class="info-stack">
                    @if (! empty($siteConfig['contact_email']))
                        <div class="info-tile">
                            <div class="tile-ico">&#9993;</div>
                            <div>
                                <div class="tile-title">Direct Email</div>
                                <p class="tile-sub"><a href="mailto:{{ $siteConfig['contact_email'] }}">{{ $siteConfig['contact_email'] }}</a></p>
                            </div>
                        </div>
                    @endif
                    <div class="info-tile">
                        <div class="tile-ico">&#128737;</div>
                        <div>
                            <div class="tile-title">Protected &amp; Rate-Limited</div>
                            <p class="tile-sub">Protected with CSRF tokens, IP rate limiting, and silent honeypot anti-spam filtering.</p>
                        </div>
                    </div>
                    <div class="info-tile">
                        <div class="tile-ico">&#9200;</div>
                        <div>
                            <div class="tile-title">Response Time</div>
                            <p class="tile-sub">{{ ($page['form_type'] ?? '') === 'report' ? 'Priority review within 24 hours for valid DMCA and abuse reports.' : 'Most messages are answered within 24–48 business hours.' }}</p>
                        </div>
                    </div>
                </div>
            </aside>

            <main class="card">
                @if (($page['form_type'] ?? null) === 'contact')
                    <h2 class="form-title">Send Us a Message</h2>
                    <p class="form-sub">Fill out the details below. We never share your email with third parties.</p>
                    <form method="POST" action="{{ route('pages.contact.submit') }}" id="pageActionForm">
                        @csrf
                        <div class="hp" aria-hidden="true">
                            <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                        </div>
                        <div class="form-grid">
                            <div class="field">
                                <label for="contactName">Your Name</label>
                                <input type="text" id="contactName" name="name" value="{{ old('name') }}" required minlength="2" maxlength="120" placeholder="Jane Doe">
                            </div>
                            <div class="field">
                                <label for="contactEmail">Your Email</label>
                                <input type="email" id="contactEmail" name="email" value="{{ old('email') }}" required maxlength="180" placeholder="you@example.com">
                            </div>
                        </div>
                        <div class="field">
                            <label for="contactSubject">Subject</label>
                            <input type="text" id="contactSubject" name="subject" value="{{ old('subject') }}" required minlength="3" maxlength="180" placeholder="Question, bug report, or feedback">
                        </div>
                        <div class="field">
                            <label for="contactMessage">
                                <span>Message</span>
                                <span class="char-cnt" id="msgCharCnt">0 / 3000</span>
                            </label>
                            <textarea id="contactMessage" name="message" required minlength="10" maxlength="3000" placeholder="Tell us clearly how we can help...">{{ old('message') }}</textarea>
                        </div>
                        <button type="submit" class="submit-btn" id="pageSubmitBtn">Send Message</button>
                        <div class="form-foot">By submitting, you agree to our <a href="{{ route('pages.privacy') }}" style="color:#7dd3fc;">Privacy Policy</a>.</div>
                    </form>
                @else
                    <h2 class="form-title">Submit a Report / DMCA Notice</h2>
                    <p class="form-sub">Provide accurate details so our administrators can review and take action promptly.</p>
                    <form method="POST" action="{{ route('pages.report.submit') }}" id="pageActionForm">
                        @csrf
                        <div class="hp" aria-hidden="true">
                            <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                        </div>
                        <div class="form-grid">
                            <div class="field">
                                <label for="reportName">Your Name / Organization</label>
                                <input type="text" id="reportName" name="name" value="{{ old('name') }}" required minlength="2" maxlength="120" placeholder="Jane Doe">
                            </div>
                            <div class="field">
                                <label for="reportEmail">Your Email</label>
                                <input type="email" id="reportEmail" name="email" value="{{ old('email') }}" required maxlength="180" placeholder="legal@example.com">
                            </div>
                        </div>
                        <div class="form-grid">
                            <div class="field">
                                <label for="reportReason">Reason</label>
                                <select id="reportReason" name="reason" required>
                                    <option value="copyright_dmca" @selected(old('reason') === 'copyright_dmca')>Copyright / DMCA Takedown</option>
                                    <option value="privacy_removal" @selected(old('reason') === 'privacy_removal')>Privacy / Personal Data Removal</option>
                                    <option value="illegal_content" @selected(old('reason') === 'illegal_content')>Illegal or Harmful Content</option>
                                    <option value="abuse_spam" @selected(old('reason') === 'abuse_spam')>Abuse or Spam</option>
                                    <option value="broken_link" @selected(old('reason') === 'broken_link')>Broken Link / Bug</option>
                                    <option value="other" @selected(old('reason') === 'other')>Other</option>
                                </select>
                            </div>
                            <div class="field">
                                <label for="reportUrl">Reported URL</label>
                                <input type="text" id="reportUrl" name="target_url" value="{{ old('target_url') }}" required maxlength="500" placeholder="https://example.com/video/123">
                            </div>
                        </div>
                        <div class="field">
                            <label for="reportMessage">
                                <span>Details &amp; Ownership Proof</span>
                                <span class="char-cnt" id="msgCharCnt">0 / 3000</span>
                            </label>
                            <textarea id="reportMessage" name="message" required minlength="10" maxlength="3000" placeholder="Describe the issue, original source link, or authorization details...">{{ old('message') }}</textarea>
                        </div>
                        <button type="submit" class="submit-btn" id="pageSubmitBtn">Submit Report</button>
                        <div class="form-foot">Abuse submissions are reviewed under our <a href="{{ route('pages.terms') }}" style="color:#7dd3fc;">Terms of Service</a>.</div>
                    </form>
                @endif
            </main>
        </div>
    @else
        <div class="doc-grid">
            <aside class="toc-card" aria-label="Table of contents">
                <div class="toc-title">On This Page</div>
                <nav class="toc-list" id="tocList">
                    <span style="font-size:0.8rem; color:#64748b;">Loading sections...</span>
                </nav>
                <div class="toc-meta">
                    <span>Need assistance?</span>
                    <a href="{{ route('pages.contact') }}">Contact Us &rarr;</a>
                    <a href="{{ route('pages.report') }}">Report / DMCA &rarr;</a>
                </div>
            </aside>

            <main class="card">
                <article class="prose" id="pageProse">
                    {!! $__sanitizedBody !!}
                </article>
            </main>
        </div>
    @endif

    <section class="quick-cta" aria-label="Helpful pages">
        <a href="{{ route('home') }}" class="cta-tile">
            <strong>Open Media Downloader</strong>
            <span>Resolve, preview, and download supported links cleanly.</span>
        </a>
        <a href="{{ route('pages.privacy') }}" class="cta-tile">
            <strong>Privacy Policy</strong>
            <span>See exactly how we process links, cookies, and data.</span>
        </a>
        <a href="{{ route('pages.contact') }}" class="cta-tile">
            <strong>Contact &amp; Support</strong>
            <span>Send feedback, questions, or data removal requests.</span>
        </a>
        <a href="{{ route('pages.report') }}" class="cta-tile">
            <strong>Report / DMCA</strong>
            <span>Report abuse or submit a copyright notice.</span>
        </a>
    </section>

    {!! view()->file(resource_path('views/partials/site-footer.blade.php'), $__data)->render() !!}
</div>

<script>
(() => {
    const progress = document.getElementById('readProgress');
    const updateProgress = () => {
        const doc = document.documentElement;
        const max = Math.max(1, doc.scrollHeight - window.innerHeight);
        const pct = Math.min(100, Math.max(0, (window.scrollY / max) * 100));
        if (progress) progress.style.width = `${pct}%`;
    };
    window.addEventListener('scroll', updateProgress, { passive: true });
    updateProgress();

    const copyBtn = document.getElementById('copyPageLinkBtn');
    if (copyBtn) {
        copyBtn.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(window.location.href);
                const prev = copyBtn.textContent;
                copyBtn.textContent = '✓ Copied';
                setTimeout(() => { copyBtn.textContent = prev; }, 1400);
            } catch {
                copyBtn.textContent = 'Copy Failed';
            }
        });
    }

    // Dynamic Table of Contents + active heading highlight
    const tocList = document.getElementById('tocList');
    const prose = document.getElementById('pageProse');
    if (tocList && prose) {
        const headings = Array.from(prose.querySelectorAll('h2'));
        tocList.textContent = '';
        if (headings.length === 0) {
            const p = document.createElement('span');
            p.style.cssText = 'font-size:0.8rem; color:#64748b;';
            p.textContent = 'Overview';
            tocList.append(p);
        } else {
            const links = headings.map((h, i) => {
                const id = h.id || `sec-${i + 1}-${h.textContent.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 40)}`;
                h.id = id;
                const a = document.createElement('a');
                a.href = `#${id}`;
                a.className = `toc-link${i === 0 ? ' active' : ''}`;
                a.textContent = h.textContent.trim();
                tocList.append(a);
                return { id, a, h };
            });

            const onScrollSpy = () => {
                let current = links[0];
                for (const item of links) {
                    if (item.h.getBoundingClientRect().top <= 130) current = item;
                }
                links.forEach((item) => item.a.classList.toggle('active', item === current));
            };
            window.addEventListener('scroll', onScrollSpy, { passive: true });
        }
    }

    // Live character counter & submit guard for Contact/Report forms
    const msgEl = document.getElementById('contactMessage') || document.getElementById('reportMessage');
    const cntEl = document.getElementById('msgCharCnt');
    if (msgEl && cntEl) {
        const sync = () => { cntEl.textContent = `${msgEl.value.length} / 3000`; };
        msgEl.addEventListener('input', sync);
        sync();
    }
    const form = document.getElementById('pageActionForm');
    const submitBtn = document.getElementById('pageSubmitBtn');
    if (form && submitBtn) {
        form.addEventListener('submit', () => {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Submitting...';
        });
    }
})();
</script>
</body>
</html>
