<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

/**
 * ============================================================================
 * HOA Downloader — Default Managed Site Pages Content (Global Edition)
 * ============================================================================
 * Purpose:
 *   Stores comprehensive, globally compliant default content for About Us,
 *   Contact Us, Privacy Policy (GDPR, UK GDPR, CCPA/CPRA, DPDP India, LGPD,
 *   PIPEDA), Terms of Service (DMCA, international compliance, API terms),
 *   Report / DMCA, Disclaimer, and Cookie Policy.
 *
 *   Admins can edit or reset any page live from /admin#pages (stored inside
 *   `terabox_settings` with strict HTML XSS sanitization).
 *
 * Related Files:
 *   - app/Services/SitePagesService.php
 *   - resources/views/pages/show.blade.php
 * ============================================================================
 */
$today = '2026-12-27';

return [
    'about' => [
        'slug' => 'about',
        'title' => 'About Us',
        'nav_label' => 'About',
        'meta_description' => 'Learn about HOA Downloader — our mission, privacy-first multi-platform engine, supported features, and responsible use standards.',
        'enabled' => true,
        'show_in_header' => true,
        'show_in_footer' => true,
        'order' => 10,
        'form_type' => null,
        'updated_at' => $today,
        'body' => <<<'HTML'
<p><strong>HOA Downloader</strong> is a fast, modern, privacy-focused multi-platform media utility built for users worldwide to inspect, play, and save publicly accessible media links cleanly across desktop and mobile devices — without intrusive pop-ups, bloated installers, or deceptive redirects.</p>

<h2>Our Mission</h2>
<p>Downloading media you own or have permission to save should be straightforward, transparent, and safe. We built HOA Downloader around three core principles: <strong>speed</strong>, <strong>simplicity</strong>, and <strong>respect for user privacy and creator rights</strong>.</p>

<h2>How It Works</h2>
<ol>
    <li><strong>Paste a Supported Link:</strong> Copy a public share or video URL from a supported platform and paste it into the resolver box on the home page.</li>
    <li><strong>Inspect Available Options:</strong> Our engine fetches metadata (title, duration, thumbnail, codec, and file size estimates) and presents available video and audio qualities in organized lists.</li>
    <li><strong>Stream or Save Directly:</strong> Preview inside the built-in player or download directly through short-lived, HMAC-signed links that protect upstream requests.</li>
</ol>

<h2>Key Features &amp; Capabilities</h2>
<ul>
    <li><strong>Multi-Platform Support:</strong> Works across TeraBox, YouTube, Facebook, xHamster, Instagram, TikTok, and X (Twitter), with dedicated tools and clean mobile-first layouts.</li>
    <li><strong>High-Quality Video &amp; Audio:</strong> Supports adaptive streaming, HD/4K video options when provided by the source platform, and audio extraction (M4A, Opus, and MP3).</li>
    <li><strong>Browser-First Hybrid Options:</strong> Pair the web downloader with our optional Manifest V3 browser extension for direct in-browser saves and 1-click updates.</li>
    <li><strong>Developer-Friendly API:</strong> Registered developers can manage apps, scoped API keys, and rate limits safely inside the Developer Portal and API Docs.</li>
    <li><strong>Built-In Security Controls:</strong> Rate limiting, HMAC-SHA256 signed download tokens, honeypot spam protection, and HTML sanitization keep the service resilient and safe.</li>
</ul>

<h2>What We Do Not Do</h2>
<ul>
    <li>We <strong>do not host, store, or permanently archive</strong> third-party videos or audio files on our servers.</li>
    <li>We <strong>do not support bypassing DRM</strong> (such as Netflix, Prime Video, or paid subscription platforms).</li>
    <li>We <strong>do not sell personal data</strong>, inject adware, or silently track your browsing history on other websites.</li>
</ul>

<h2>Responsible Use &amp; Global Compliance</h2>
<p>HOA Downloader is provided strictly for lawful personal use — such as backing up your own uploads, saving Creative Commons or public-domain media, or accessing content where you hold explicit permission from the copyright owner. Please review our <a href="/terms">Terms of Service</a> and <a href="/disclaimer">Disclaimer</a> for full details.</p>

<h2>Get in Touch</h2>
<p>Have feedback, feature requests, or a partnership inquiry? Visit our <a href="/contact">Contact Us</a> page. To report abuse or file a copyright / DMCA notice, please use our <a href="/report">Report / DMCA</a> page so our team can respond promptly.</p>
HTML,
    ],
    'contact' => [
        'slug' => 'contact',
        'title' => 'Contact Us',
        'nav_label' => 'Contact',
        'meta_description' => 'Contact the HOA Downloader team for support, bug reports, feature requests, or privacy inquiries.',
        'enabled' => true,
        'show_in_header' => true,
        'show_in_footer' => true,
        'order' => 20,
        'form_type' => 'contact',
        'updated_at' => $today,
        'body' => <<<'HTML'
<p>Need help with a feature, spotted a bug, have a suggestion, or want to discuss API access or privacy requests? Send us a message using the form and our team will review it as quickly as possible.</p>

<h2>Before You Write</h2>
<ul>
    <li><strong>Copyright / DMCA Notices:</strong> Please submit takedown or abuse notices through our dedicated <a href="/report">Report / DMCA</a> page so they are prioritized properly.</li>
    <li><strong>Technical &amp; API Help:</strong> Check the <a href="/welcome">User Guide</a> and <a href="/docs">API Documentation</a> for quick answers on rate limits, API keys, and supported formats.</li>
    <li><strong>Bug Reports:</strong> Please include the platform name, approximate time of the issue, and any visible error message — never paste personal passwords or private session cookies into the form.</li>
</ul>

<h2>Typical Response Times</h2>
<p>General inquiries and bug reports are typically reviewed within <strong>24–48 business hours</strong>. Urgent privacy removal, child-safety, and DMCA notices are prioritized first.</p>
HTML,
    ],
    'privacy-policy' => [
        'slug' => 'privacy-policy',
        'title' => 'Privacy Policy',
        'nav_label' => 'Privacy',
        'meta_description' => 'Comprehensive global Privacy Policy for HOA Downloader covering GDPR, UK GDPR, CCPA/CPRA, India DPDP Act, LGPD, PIPEDA, cookies, security, and user rights.',
        'enabled' => true,
        'show_in_header' => true,
        'show_in_footer' => true,
        'order' => 30,
        'form_type' => null,
        'updated_at' => $today,
        'body' => <<<'HTML'
<p><strong>Effective &amp; Last Updated:</strong> December 27, 2026</p>
<p>Welcome to <strong>HOA Downloader</strong> (&ldquo;we,&rdquo; &ldquo;us,&rdquo; or &ldquo;our&rdquo;). Because our website, APIs, developer portal, and optional browser extension are accessible globally, this Privacy Policy explains in clear detail how we collect, process, safeguard, transfer, retain, and delete information for users around the world — including rights under <strong>GDPR (EU/EEA)</strong>, <strong>UK GDPR</strong>, <strong>CCPA/CPRA (California &amp; US State Laws)</strong>, <strong>India&rsquo;s DPDP Act 2023</strong>, <strong>Brazil&rsquo;s LGPD</strong>, <strong>Canada&rsquo;s PIPEDA</strong>, and <strong>Australia&rsquo;s Privacy Act 1988</strong>.</p>

<blockquote><strong>Quick Summary (TL;DR):</strong> We do <strong>not</strong> sell or rent your personal data. We do <strong>not</strong> permanently store third-party video files. We collect only the minimum data needed to resolve requested links, secure accounts and APIs, prevent spam/abuse, and respond to support or legal notices.</blockquote>

<h2>1. Scope &amp; Data Controller</h2>
<p>This Privacy Policy governs all public web pages, media resolver tools, developer portal features, REST API endpoints, Contact/Report forms, and companion browser extension integrations operated on this domain. It does not apply to independent third-party websites or platforms whose links you choose to inspect or download.</p>
<p>The operator of this website acts as the <strong>Data Controller</strong> (or &ldquo;Data Fiduciary&rdquo; / &ldquo;Business&rdquo; under applicable regional laws) for personal data submitted directly through this service. You may reach us anytime via our <a href="/contact">Contact Us</a> page or the contact email listed above.</p>

<h2>2. Information We Collect &amp; Process</h2>
<p>Depending on how you interact with our service, we may process the following categories of data:</p>
<ul>
    <li><strong>Submitted Media URLs &amp; Parameters:</strong> Public links you paste (and optional folder paths or share passwords) are processed temporarily in memory/cache to fetch media metadata and generate short-lived, signed stream or download tokens. We do not build permanent public archives of third-party videos.</li>
    <li><strong>Account &amp; Developer Portal Data (Optional):</strong> If you register an account, we collect your name, email address, hashed password (never stored in plain text), account approval status, role, last login timestamp, and login IP address.</li>
    <li><strong>Developer Apps &amp; API Keys:</strong> When approved developers create applications, we store app names, descriptions, quotas, usage counters, and hashed/scoped API tokens (<code>hoa_live_...</code>) for authentication, billing/quota enforcement, and abuse prevention.</li>
    <li><strong>Activity History (Signed-In Users):</strong> For registered accounts, lightweight metadata of resolved, played, or downloaded links (title, platform, quality, thumbnail URL, timestamp) may be shown inside your personal <em>My Account</em> dashboard. You can delete individual items or clear your entire history at any time.</li>
    <li><strong>Optional User-Submitted Cookies:</strong> If you explicitly click to submit or forward a platform cookie (for troubleshooting or admin cookie pools), that submission is handled strictly as opt-in and stored masked/redacted for administrator review only. Never submit personal banking or primary account passwords.</li>
    <li><strong>Contact &amp; Report / DMCA Form Submissions:</strong> When you use <code>/contact</code> or <code>/report</code>, we collect your name, email address, subject/reason, reported URL (if applicable), message content, submission timestamp, and IP address strictly to review, respond to, and comply with legal obligations.</li>
    <li><strong>Technical, Diagnostic &amp; Security Logs:</strong> Like all modern web services, our server logs IP addresses, browser user agent strings, request paths, HTTP status codes, response latencies, and redacted error diagnostics to defend against bots, enforce rate limits, and maintain reliability.</li>
</ul>

<h2>3. Legal Bases for Processing (Global Standards)</h2>
<p>Where required by GDPR, UK GDPR, LGPD, or similar laws, we rely on the following legal bases:</p>
<ul>
    <li><strong>Performance of a Contract / Requested Service:</strong> Processing submitted URLs, managing user accounts, issuing developer API keys, and delivering requested media streams.</li>
    <li><strong>Legitimate Interests:</strong> Protecting the platform from spam, scraping, fraud, and denial-of-service attacks; maintaining diagnostic logs; enforcing quotas; and improving reliability and user experience.</li>
    <li><strong>Consent:</strong> Optional opt-in features such as forwarding third-party cookies, registering a developer account, or submitting a Contact form. You may withdraw consent at any time.</li>
    <li><strong>Legal Obligations:</strong> Investigating valid copyright/DMCA notices, court orders, child-safety alerts, or lawful regulatory requests.</li>
</ul>

<h2>4. How We Use Collected Information</h2>
<ul>
    <li>To resolve requested links and deliver fast, tamper-resistant, HMAC-signed stream or download URLs.</li>
    <li>To operate user accounts, approval workflows, developer portals, and scoped API access.</li>
    <li>To enforce rate limits, human verification challenges, and anti-abuse controls.</li>
    <li>To process and respond to support questions, bug reports, privacy rights requests, and DMCA/takedown notices.</li>
    <li>To diagnose technical issues, maintain uptime, and prevent unauthorized exploitation.</li>
    <li><strong>What we never do:</strong> We never sell personal data, trade email lists, run invasive cross-site behavioral ad profiling, or claim ownership over media you resolve.</li>
</ul>

<h2>5. Cookies, Sessions &amp; Browser Local Storage</h2>
<p>We keep tracking minimal and rely on essential cookies and browser storage:</p>
<ul>
    <li><strong>Essential Session Cookies:</strong> Keep signed-in users authenticated and maintain CSRF security tokens that protect forms from forgery attacks.</li>
    <li><strong>Human Verification Tokens:</strong> Short-lived tokens confirming that guest requests passed basic bot checks.</li>
    <li><strong>Local UI Storage:</strong> Stores non-sensitive preferences directly in your browser (such as sidebar state, player volume, theme/filter choices, and extension popup drag position).</li>
</ul>
<p>For full details, see our <a href="/cookie-policy">Cookie Policy</a>. You may block or delete cookies via your browser settings at any time, though blocking essential session cookies may prevent sign-in features from functioning.</p>

<h2>6. Companion Browser Extension Privacy</h2>
<p>If you choose to install the optional <strong>HOA Downloader</strong> browser extension:</p>
<ul>
    <li>Page parsing, media filtering, and native downloads execute locally inside your own browser profile.</li>
    <li>We operate <strong>zero background telemetry</strong> and never record your general browsing history.</li>
    <li>Third-party site cookies are <strong>never</strong> uploaded automatically; cookie forwarding occurs only when you explicitly toggle it or click <em>Send Cookie to HOA Admin</em>.</li>
    <li>Update checks query only your configured HOA server URL (<code>/api/extension/version</code>) and do not transmit personal browsing data.</li>
</ul>

<h2>7. Third-Party Platforms, Relays &amp; Infrastructure Providers</h2>
<p>Because the service processes links from external platforms globally, limited technical metadata (such as your request path, user agent, or a requested target URL) may transit through:</p>
<ul>
    <li><strong>Upstream Media Platforms:</strong> The third-party platform hosting the URL you chose to resolve (subject to that platform&rsquo;s own privacy policy and terms).</li>
    <li><strong>Hosting, CDN &amp; DNS Providers:</strong> Infrastructure vendors (such as web hosting and CDN/DDoS protection providers) that deliver this website securely worldwide.</li>
    <li><strong>Optional Proxy / Relay Nodes:</strong> When enabled by the site operator to mitigate regional/network errors, outbound metadata requests may pass through configured proxy or relay servers configured with domain allowlists and secret-redaction safeguards.</li>
    <li><strong>Legal Authorities:</strong> Only when strictly required by applicable law, valid subpoena, court order, or urgent safety obligation.</li>
</ul>

<h2>8. Data Retention &amp; Automatic Deletion</h2>
<ul>
    <li><strong>Signed Media &amp; Segment Tokens:</strong> Automatically expire from short-term cache (typically within 60 minutes).</li>
    <li><strong>Resolved Metadata &amp; Cookies Submitted via Guest Form:</strong> Processed ephemerally; optional admin cookie submissions are deleted upon rejection or rotation.</li>
    <li><strong>Account &amp; Developer Portal Data:</strong> Retained until you delete your account or request erasure (or until an admin removes an inactive/suspended account).</li>
    <li><strong>Contact &amp; Report Inbox:</strong> Retained only as long as reasonably necessary to resolve your inquiry, defend legal claims, or satisfy record-keeping laws; resolved entries can be purged from the admin panel at any time.</li>
    <li><strong>Security &amp; Diagnostic Logs:</strong> Automatically capped and rotated on a rolling schedule.</li>
</ul>

<h2>9. Security Measures &amp; Safeguards</h2>
<p>We apply layered, modern security practices to safeguard information against unauthorized access, alteration, disclosure, or destruction:</p>
<ul>
    <li>Transport encryption via HTTPS/TLS (when served over secure connections) and secure HTTP security headers.</li>
    <li>One-way salted password hashing (<code>bcrypt</code> / Argon2 via Laravel Auth) — passwords are never stored in plain text.</li>
    <li><strong>HMAC-SHA256 signed download tokens</strong> hiding upstream CDN URLs, cookies, and relay secrets from public query strings.</li>
    <li>Automatic masking/redaction of cookies, API keys, and proxy credentials in logs and admin views.</li>
    <li>Rate limiting, CSRF protection, honeypot anti-spam fields, strict SSRF domain allowlisting on relays, and allowlist HTML sanitization (stripping scripts, iframes, and event handlers).</li>
</ul>
<p>No internet transmission or electronic storage system is 100% guaranteed against all risks; users are encouraged to use strong, unique passwords and avoid sharing API keys publicly.</p>

<h2>10. International Cross-Border Data Transfers</h2>
<p>Because HOA Downloader is globally accessible, information processed when you use the site or contact us may be transferred to, stored, or accessed from servers located outside your country or region (including regions whose data-protection laws may differ from your home jurisdiction).</p>
<p>Where required by applicable law (such as GDPR / UK GDPR), we take reasonable technical and organizational measures — including TLS encryption, data minimization, and Standard Contractual Clauses (SCCs) or adequacy mechanisms where applicable through our infrastructure providers — to ensure an appropriate level of protection.</p>

<h2>11. Regional Privacy Rights Worldwide</h2>
<p>Depending on where you live, you may hold specific statutory rights regarding your personal information:</p>
<ul>
    <li><strong>European Union / EEA (GDPR) &amp; United Kingdom (UK GDPR):</strong> Rights of access, rectification, erasure (&ldquo;right to be forgotten&rdquo;), restriction of processing, data portability, objection to processing, withdrawal of consent, and the right to lodge a complaint with your local Data Protection Authority (e.g., EDPB member authority or UK ICO).</li>
    <li><strong>United States — California (CCPA / CPRA) &amp; State Privacy Laws (VA, CO, CT, UT, TX, etc.):</strong> Rights to know/access categories and specific pieces of personal data collected, request correction or deletion, opt out of any &ldquo;sale&rdquo; or &ldquo;sharing&rdquo; for cross-context behavioral advertising (we do <strong>not</strong> sell or share personal information), limit use of sensitive data, and freedom from discrimination for exercising your rights.</li>
    <li><strong>India (Digital Personal Data Protection Act, 2023 — DPDP Act):</strong> Rights to obtain a summary of personal data processed, request correction/completion/erasure, grievance redressal via our <a href="/contact">Contact Us</a> page, and nominate an individual in accordance with the Act.</li>
    <li><strong>Brazil (LGPD):</strong> Rights of confirmation, access, correction, anonymization/blocking/deletion of unnecessary data, portability, information about sharing, and revocation of consent.</li>
    <li><strong>Canada (PIPEDA) &amp; Australia (Privacy Act 1988):</strong> Rights to access and correct personal information we hold about you and to raise privacy concerns directly with us or your national privacy commissioner.</li>
</ul>
<p>To exercise any right, contact us through <a href="/contact">Contact Us</a> with the subject <em>&ldquo;Privacy Request&rdquo;</em>. We may ask to verify account ownership before fulfilling sensitive deletion or access requests, and we aim to respond within 30 days (or the shorter period required by your local law).</p>

<h2>12. Do Not Track (DNT), Global Privacy Control &amp; Automated Decisions</h2>
<p>Because we do not conduct cross-site behavioral ad tracking or sell personal information, our site respects privacy-by-default principles regardless of DNT or Global Privacy Control (GPC) browser signals. We do not make legally significant decisions solely through automated profiling; automated rate limits and bot checks are used purely for security and abuse prevention.</p>

<h2>13. Children&rsquo;s Privacy</h2>
<p>This website is not intended for children under the age of <strong>13</strong> (or under <strong>16</strong> in the EEA/UK, or the minimum age of digital consent in your country). We do not knowingly collect personal information from children. Furthermore, certain third-party platforms accessible via user-submitted links may contain mature or age-restricted content; parents and guardians are responsible for supervising minors. If you believe a child has submitted personal data to us, please notify us via <a href="/contact">Contact Us</a> for prompt deletion.</p>

<h2>14. Changes to This Privacy Policy</h2>
<p>We may revise this Privacy Policy periodically to reflect new features, evolving global privacy regulations, security upgrades, or infrastructure changes. Material updates will be reflected by the &ldquo;Effective &amp; Last Updated&rdquo; date at the top of this page. Your continued use of the service after changes take effect constitutes acceptance of the revised policy.</p>

<h2>15. Contact, Data Requests &amp; Supervisory Complaints</h2>
<p>If you have questions about this Privacy Policy, wish to exercise a statutory privacy right, or want to submit a removal/grievance notice, please reach out through our <a href="/contact">Contact Us</a> page or file an urgent notice via <a href="/report">Report / DMCA</a>.</p>
<p><em>Legal Notice: This policy is provided as an operational privacy disclosure and should be reviewed by qualified legal counsel to address any jurisdiction-specific requirements applicable to your organization.</em></p>
HTML,
    ],
    'terms' => [
        'slug' => 'terms',
        'title' => 'Terms of Service',
        'nav_label' => 'Terms',
        'meta_description' => 'Comprehensive global Terms of Service for HOA Downloader covering lawful use, prohibited conduct, developer APIs, DMCA/copyright, disclaimers, and liability.',
        'enabled' => true,
        'show_in_header' => true,
        'show_in_footer' => true,
        'order' => 40,
        'form_type' => null,
        'updated_at' => $today,
        'body' => <<<'HTML'
<p><strong>Effective &amp; Last Updated:</strong> December 27, 2026</p>
<p>Please read these Terms of Service (&ldquo;Terms&rdquo;) carefully before accessing or using <strong>HOA Downloader</strong> (&ldquo;the Service,&rdquo; &ldquo;we,&rdquo; &ldquo;us,&rdquo; or &ldquo;our&rdquo;), including our website, streaming proxy, developer portal, REST APIs, forms, and optional companion browser extension. These Terms constitute a legally binding agreement between you and the operator of this Service worldwide.</p>

<blockquote><strong>Key Rule (TL;DR):</strong> Use this tool <strong>only</strong> for content you own, created, or have legal permission to download. Do not abuse APIs, bypass DRM or paywalls, break local laws, or redistribute copyrighted material. We do not host third-party videos.</blockquote>

<h2>1. Acceptance of Terms &amp; Eligibility</h2>
<p>By accessing, browsing, registering an account, invoking any API endpoint, or submitting any link or form through the Service, you acknowledge that you have read, understood, and agree to be bound by these Terms and our <a href="/privacy-policy">Privacy Policy</a>.</p>
<p>You represent that you are at least the age of legal majority in your jurisdiction (or at least 13–16+ with verified parental/guardian permission where permitted by law), and that you are legally permitted to access the Service under the laws of your country.</p>
<p>If you do not agree to every part of these Terms, you must stop using the Service immediately.</p>

<h2>2. Description of the Service</h2>
<p>HOA Downloader is a technical utility that enables users to:</p>
<ul>
    <li>Resolve publicly accessible metadata and media stream links submitted directly by the user from supported platforms.</li>
    <li>Preview streams inside a browser player and generate temporary, signed download links for lawful offline saving.</li>
    <li>Optionally install our companion Manifest V3 browser extension for direct browser-based downloads.</li>
    <li>Optionally register for a Developer Portal account to manage apps, API keys, and documented REST API integrations.</li>
</ul>
<p><strong>No Hosting or Archiving:</strong> We act solely as an automated technical conduit initiated by your request. We do <strong>not</strong> host, store, curate, endorse, or permanently archive third-party video or audio files on our servers.</p>

<h2>3. Permitted &amp; Lawful Use</h2>
<p>Subject to these Terms, we grant you a limited, non-exclusive, non-transferable, revocable license to use the Service strictly for lawful purposes, including:</p>
<ul>
    <li>Backing up or saving content that you personally created or own.</li>
    <li>Downloading content distributed under Creative Commons, open-source, or public-domain licenses.</li>
    <li>Accessing media for which you hold written permission or a valid license from the rights holder.</li>
    <li>Educational, research, commentary, or archival uses strictly where permitted as &ldquo;fair use,&rdquo; &ldquo;fair dealing,&rdquo; or equivalent exceptions under your local laws.</li>
</ul>

<h2>4. Prohibited Conduct &amp; Abuse Restrictions</h2>
<p>You agree <strong>not</strong> to use the Service (or allow others to use your account/API key) to:</p>
<ul>
    <li>Download, copy, distribute, publicly perform, sell, or monetize copyrighted material without authorization from the copyright owner.</li>
    <li>Attempt to bypass Digital Rights Management (DRM), encryption, paywalls, private-account access controls, or age-verification laws applicable in your region.</li>
    <li>Resolve, process, or report illegal, exploitative, non-consensual intimate, hateful, defamatory, or harmful content (including CSAM — which we have zero tolerance for and will report to relevant authorities).</li>
    <li>Launch automated scraping bursts, denial-of-service attacks (DoS/DDoS), credential stuffing, SQL/XSS injection attempts, or probe/exploit server infrastructure or relay nodes.</li>
    <li>Circumvent rate limits, human verification challenges, API authentication, IP bans, or domain blocklists.</li>
    <li>Resell, sublicense, or impersonate the Service as your own product without explicit written authorization.</li>
    <li>Use the Service in any manner prohibited by international trade sanctions, export-control laws, or applicable national laws in your jurisdiction.</li>
</ul>

<h2>5. Global Access &amp; Local Law Compliance</h2>
<p>The Service may be accessed from countries around the world. However, content availability, age-restriction mandates, copyright rules, and internet regulations vary significantly by country (for example, the EU Copyright Directive, US DMCA, UK Online Safety Act, India&rsquo;s IT Rules, and regional geo-restrictions enforced by upstream platforms).</p>
<p><strong>You are solely responsible</strong> for ensuring that your access to the Service, any URL you submit, and your subsequent use of downloaded media comply with all laws, regulations, and third-party platform terms applicable in your location. We reserve the right to restrict, block, or disable access to specific features, domains, or regions to comply with legal obligations.</p>

<h2>6. User Accounts, Security &amp; Developer API Terms</h2>
<ul>
    <li><strong>Account Accuracy &amp; Security:</strong> When registering an account, you must provide accurate information and safeguard your password and API keys (<code>hoa_live_...</code>). You are responsible for all activity occurring under your credentials. Notify us immediately via <a href="/contact">Contact Us</a> if you suspect unauthorized access.</li>
    <li><strong>Approval &amp; Quotas:</strong> Developer accounts, apps, and API keys are subject to manual approval, rate limits, daily quotas, and scope restrictions. We may adjust quotas, revoke compromised keys, or suspend abusive applications at any time without prior notice.</li>
    <li><strong>No Secret Sharing:</strong> Never embed private master API keys inside public frontend websites, mobile APKs, or public GitHub repositories.</li>
    <li><strong>No Guaranteed Uptime for Free Tiers:</strong> API endpoints may change, require updated authentication, or experience downtime when upstream platforms alter their protocols.</li>
</ul>

<h2>7. Companion Browser Extension Terms</h2>
<p>Use of the optional HOA Downloader browser extension is governed by these Terms. The extension operates locally within your browser and relies on your browser&rsquo;s native download capabilities and your explicit settings. You remain responsible for complying with your browser vendor&rsquo;s policies and the terms of every website you visit while using the extension.</p>

<h2>8. Intellectual Property &amp; Third-Party Trademarks</h2>
<p>The Service&rsquo;s original source code, interface design, logos, documentation, branding, and custom scripts are owned by or licensed to the operator of HOA Downloader and protected by applicable copyright and intellectual property laws.</p>
<p>All third-party platform names, logos, trademarks, video titles, thumbnails, and media referenced via user-submitted URLs belong exclusively to their respective owners. Reference to any third-party platform does <strong>not</strong> imply affiliation, partnership, sponsorship, or endorsement.</p>

<h2>9. Copyright Policy, DMCA Notices &amp; Repeat Infringers</h2>
<p>We respect the intellectual property rights of creators and publishers worldwide and respond promptly to valid takedown or abuse notices under the U.S. Digital Millennium Copyright Act (<strong>17 U.S.C. § 512</strong>) and equivalent international frameworks.</p>
<p>Because we do not host third-party video files, our remediation actions may include disabling resolution for specific URLs or domains, revoking offending API keys, or suspending repeat-infringer accounts.</p>
<p>To submit a valid copyright/DMCA notice, please visit our <a href="/report">Report / DMCA</a> page and include:</p>
<ol>
    <li>Your full name, organization (if applicable), and verifiable contact email address.</li>
    <li>Identification of the copyrighted work claimed to be infringed (with an official original source link).</li>
    <li>The exact URL(s) or domain(s) alleged to be misused.</li>
    <li>A good-faith statement that the complained-of use is not authorized by the owner, its agent, or the law.</li>
    <li>A statement that the information in your notice is accurate and that you are authorized to act on behalf of the owner.</li>
</ol>
<p><strong>Repeat Infringer Policy:</strong> Accounts, IP ranges, or API applications that repeatedly violate copyright or abuse rules may be permanently terminated.</p>

<h2>10. User Submissions (Contact &amp; Report Forms)</h2>
<p>When you submit feedback, bug reports, feature requests, or support messages through our forms, you represent that the submission is truthful and lawful, and grant us a limited license to read, store, and act upon it to support and improve the Service. Please do not send confidential credentials, private keys, or payment card numbers via web forms.</p>

<h2>11. Service Availability, Modifications &amp; Third-Party Changes</h2>
<p>Third-party platforms frequently modify their layouts, codecs, authentication rules, bot protections, or regional policies without notice. Accordingly, we reserve the right at any time — with or without notice — to add, modify, pause, or discontinue any platform integration, endpoint, feature, or free tier, without liability to you.</p>

<h2>12. Suspension, Termination &amp; Access Restrictions</h2>
<p>We may suspend, throttle, or permanently terminate your access to the Service, your user account, or your API keys immediately if we reasonably believe you have breached these Terms, created legal/security risk, engaged in abuse, or triggered automated threat protection. Provisions regarding intellectual property, disclaimers, limitation of liability, indemnification, and governing law survive termination.</p>

<h2>13. Disclaimers &amp; No Warranties</h2>
<p>TO THE MAXIMUM EXTENT PERMITTED BY APPLICABLE LAW, THE SERVICE IS PROVIDED ON AN <strong>&ldquo;AS IS&rdquo;</strong> AND <strong>&ldquo;AS AVAILABLE&rdquo;</strong> BASIS, WITH ALL FAULTS AND WITHOUT WARRANTIES OF ANY KIND — WHETHER EXPRESS, IMPLIED, OR STATUTORY — INCLUDING IMPLIED WARRANTIES OF MERCHANTABILITY, FITNESS FOR A PARTICULAR PURPOSE, TITLE, NON-INFRINGEMENT, ACCURACY, SECURITY, OR UNINTERRUPTED AVAILABILITY.</p>
<p>We do not warrant that resolved links will remain valid, that downloaded files will be free of upstream errors, or that the Service will be compatible with every device, browser, or third-party platform.</p>

<h2>14. Limitation of Liability</h2>
<p>TO THE FULLEST EXTENT PERMITTED BY LAW, IN NO EVENT SHALL THE OPERATOR, CONTRIBUTORS, HOSTING PROVIDERS, OR AFFILIATES OF HOA DOWNLOADER BE LIABLE FOR ANY INDIRECT, INCIDENTAL, SPECIAL, CONSEQUENTIAL, EXEMPLARY, OR PUNITIVE DAMAGES — INCLUDING LOSS OF PROFITS, DATA, GOODWILL, BUSINESS INTERRUPTION, OR LEGAL CLAIMS ARISING FROM YOUR USE OR INABILITY TO USE THE SERVICE, DOWNLOADED CONTENT, OR THIRD-PARTY PLATFORMS — EVEN IF ADVISED OF THE POSSIBILITY OF SUCH DAMAGES.</p>
<p>Where liability cannot be excluded by mandatory consumer law in your jurisdiction, total aggregate liability shall not exceed the amount (if any) you actually paid directly to us for the Service during the twelve (12) months preceding the claim, or USD $10.00, whichever is greater.</p>

<h2>15. Indemnification</h2>
<p>You agree to indemnify, defend, and hold harmless HOA Downloader, its operators, administrators, and service providers from and against any claims, liabilities, damages, losses, fines, and reasonable legal fees arising out of or relating to: (a) your violation of these Terms or applicable laws, (b) any media or URL you submit, download, share, or redistribute, (c) your infringement of any third party&rsquo;s copyright, privacy, or other rights, or (d) misuse of your account or API keys.</p>

<h2>16. Severability, Waiver &amp; Entire Agreement</h2>
<p>If any provision of these Terms is found invalid, illegal, or unenforceable by a court of competent jurisdiction, that provision shall be enforced to the maximum extent permissible and the remaining provisions shall remain in full force and effect. Our failure to enforce any right or provision does not constitute a waiver of that right. These Terms, together with our <a href="/privacy-policy">Privacy Policy</a>, <a href="/disclaimer">Disclaimer</a>, and <a href="/cookie-policy">Cookie Policy</a>, constitute the entire agreement between you and us regarding the Service.</p>

<h2>17. Governing Law, Dispute Resolution &amp; Contact</h2>
<p>These Terms shall be interpreted in accordance with applicable laws of the operator&rsquo;s primary jurisdiction, without regard to conflict-of-law principles, while preserving any non-waivable statutory consumer protections granted to you in your country of residence.</p>
<p>Before initiating any formal legal claim, both parties agree to attempt in good faith to resolve the dispute informally by submitting a written notice via our <a href="/contact">Contact Us</a> page. For copyright or abuse notices, please use <a href="/report">Report / DMCA</a>.</p>
<p><em>Legal Notice: These Terms of Service are provided as a comprehensive operational baseline and should be reviewed by qualified legal counsel in your jurisdiction for binding legal tailoring.</em></p>
HTML,
    ],
    'report' => [
        'slug' => 'report',
        'title' => 'Report / DMCA',
        'nav_label' => 'Report',
        'meta_description' => 'Submit a copyright / DMCA takedown notice, privacy removal request, abuse report, or broken-link notice to HOA Downloader.',
        'enabled' => true,
        'show_in_header' => true,
        'show_in_footer' => true,
        'order' => 50,
        'form_type' => 'report',
        'updated_at' => $today,
        'body' => <<<'HTML'
<p><strong>HOA Downloader</strong> respects intellectual property rights, personal privacy, and user safety worldwide. We do <strong>not</strong> host, store, or permanently archive third-party media files on our servers.</p>

<h2>What You Can Report Here</h2>
<ul>
    <li><strong>Copyright / DMCA Takedown (17 U.S.C. § 512):</strong> Request blocking of a specific URL or domain being misused without authorization.</li>
    <li><strong>Privacy / Personal Data Removal:</strong> Request removal of personal information or unauthorized content links under GDPR, UK GDPR, CCPA, or India&rsquo;s DPDP Act.</li>
    <li><strong>Illegal, Exploitative, or Safety Abuse:</strong> Zero-tolerance reporting for CSAM, non-consensual intimate content, fraud, or malicious links.</li>
    <li><strong>Broken Links &amp; Spam:</strong> Report technical defects, misleading URLs, or automated abuse.</li>
</ul>

<h2>5-Point DMCA Notice Checklist</h2>
<ol>
    <li>Your full name, organization (if applicable), and verifiable email address.</li>
    <li>Description and official source link of the copyrighted work.</li>
    <li>The exact URL(s) or domain(s) involved.</li>
    <li>A good-faith statement that the use is not authorized by the owner, its agent, or the law.</li>
    <li>A statement that your notice is accurate and you are authorized to act on the owner&rsquo;s behalf.</li>
</ol>

<h2>What Happens After You Submit</h2>
<ul>
    <li><strong>Priority Safety &amp; CSAM Reports:</strong> Reviewed urgently, blocked immediately, and escalated to appropriate authorities where legally required.</li>
    <li><strong>Valid DMCA &amp; Privacy Notices:</strong> Typically reviewed within <strong>24 hours</strong>; actions may include URL/domain blocking, API key revocation, or repeat-infringer suspension.</li>
    <li><strong>Counter-Notice Process:</strong> If you believe a block resulted from mistake or misidentification, reply via <a href="/contact">Contact Us</a> with proof of ownership or license.</li>
</ul>
HTML,
    ],
    'disclaimer' => [
        'slug' => 'disclaimer',
        'title' => 'Disclaimer',
        'nav_label' => 'Disclaimer',
        'meta_description' => 'Legal disclaimer covering non-affiliation, third-party trademarks, external links, accuracy, availability, and responsible use.',
        'enabled' => true,
        'show_in_header' => false,
        'show_in_footer' => true,
        'order' => 60,
        'form_type' => null,
        'updated_at' => $today,
        'body' => <<<'HTML'
<p><strong>Effective &amp; Last Updated:</strong> December 27, 2026</p>
<p>The information and tools provided on <strong>HOA Downloader</strong> are offered for general, lawful utility purposes only. By using this website, you acknowledge and agree to the disclaimers below.</p>

<h2>1. Non-Affiliation &amp; Third-Party Trademarks</h2>
<p>HOA Downloader is an <strong>independent software tool</strong> and is not affiliated with, endorsed by, sponsored by, or partnered with YouTube, Google, TeraBox, Meta (Facebook/Instagram), TikTok, X (Twitter), xHamster, or any other third-party platform. All product names, logos, brands, and trademarks belong strictly to their respective owners.</p>

<h2>2. No Hosting or Archiving of Third-Party Media</h2>
<p>We do not host, upload, edit, moderate, or permanently store third-party videos, audio tracks, or files on our servers. All links resolved by this tool are requested directly by you and originate from external third-party sources.</p>

<h2>3. User Responsibility &amp; Copyright Compliance</h2>
<p>Users are solely responsible for verifying that they have the legal right, ownership, license, or statutory exception (such as fair use or fair dealing in their country) to download, store, or use any media accessed through this Service. Please review our <a href="/terms">Terms of Service</a> before downloading.</p>

<h2>4. External Links &amp; Third-Party Content</h2>
<p>This website may display links or metadata sourced from external websites. We have no control over the nature, safety, legality, privacy policies, or availability of those external sites, and referencing a link does not imply endorsement.</p>

<h2>5. Accuracy &amp; Service Availability</h2>
<p>Estimated file sizes, codecs, durations, thumbnails, and bitrates are provided &ldquo;as reported&rdquo; by upstream platforms and may vary from the final saved file. Third-party platforms frequently change formats or regional restrictions, so uninterrupted availability is never guaranteed.</p>

<h2>6. Age-Restricted &amp; Mature Content Notice</h2>
<p>Certain third-party platforms reachable through user-submitted URLs may contain mature or age-restricted material. Users must be of legal age in their jurisdiction to access such sources and must comply with all local online-safety regulations. Parents and guardians are responsible for supervising minors.</p>

<h2>7. Not Legal Advice</h2>
<p>Nothing on this website — including our Privacy Policy, Terms of Service, DMCA guidance, or FAQ — constitutes formal legal advice. Consult a qualified attorney regarding copyright or privacy obligations specific to your country.</p>
HTML,
    ],
    'cookie-policy' => [
        'slug' => 'cookie-policy',
        'title' => 'Cookie Policy',
        'nav_label' => 'Cookies',
        'meta_description' => 'Detailed Cookie Policy listing every essential cookie and browser storage key used by HOA Downloader, plus how to manage or clear them.',
        'enabled' => true,
        'show_in_header' => false,
        'show_in_footer' => true,
        'order' => 70,
        'form_type' => null,
        'updated_at' => $today,
        'body' => <<<'HTML'
<p><strong>Effective &amp; Last Updated:</strong> December 27, 2026</p>
<p>This Cookie Policy explains what cookies and browser storage technologies <strong>HOA Downloader</strong> uses, why they are necessary, and how you can control or delete them. We do <strong>not</strong> use cross-site advertising cookies or behavioral tracking pixels.</p>

<h2>1. Essential Cookies &amp; Browser Storage Table</h2>
<table>
    <thead>
        <tr>
            <th>Name / Key</th>
            <th>Type</th>
            <th>Purpose</th>
            <th>Typical Duration</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><code>hoa_downloader_session</code> (or Laravel session cookie)</td>
            <td>Strictly Necessary</td>
            <td>Maintains authenticated user / admin sessions securely across page loads.</td>
            <td>Session / up to 2 hours</td>
        </tr>
        <tr>
            <td><code>XSRF-TOKEN</code></td>
            <td>Security (CSRF)</td>
            <td>Protects forms (login, Contact, Report, API portal) against cross-site request forgery.</td>
            <td>Session / up to 2 hours</td>
        </tr>
        <tr>
            <td><code>remember_web_*</code></td>
            <td>Functional (Optional)</td>
            <td>Created only if you explicitly choose to stay signed in.</td>
            <td>Up to 30 days</td>
        </tr>
        <tr>
            <td>UI Preference Keys (<code>localStorage</code>)</td>
            <td>Preference</td>
            <td>Stores sidebar collapse state, active tab, player volume, and companion extension drawer position locally on your device.</td>
            <td>Until cleared by you</td>
        </tr>
    </tbody>
</table>

<h2>2. Companion Browser Extension Storage</h2>
<p>If you install our optional browser extension, settings (server URL, preferred quality defaults, and optional API key) are stored locally in your browser&rsquo;s extension storage (<code>chrome.storage</code> / <code>browser.storage</code>). Third-party website cookies are <strong>never</strong> uploaded automatically — only when you explicitly opt in.</p>

<h2>3. Third-Party Cookies</h2>
<p>When you visit external links or resolve third-party URLs directly inside your browser, those external websites may set their own cookies under their own policies. HOA Downloader does not control third-party cookies.</p>

<h2>4. How to Manage or Clear Cookies</h2>
<ul>
    <li><strong>Google Chrome / Brave / Edge:</strong> Open <em>Settings &rarr; Privacy and security &rarr; Delete browsing data</em> (or click the padlock icon in the address bar &rarr; <em>Cookies and site data</em>).</li>
    <li><strong>Mozilla Firefox:</strong> Open <em>Settings &rarr; Privacy &amp; Security &rarr; Cookies and Site Data &rarr; Manage Data</em>.</li>
    <li><strong>Safari (macOS / iOS):</strong> Open <em>Settings &rarr; Privacy &rarr; Manage Website Data</em>.</li>
</ul>
<p>Note that blocking strictly necessary session or CSRF cookies may prevent login, Developer Portal, or form submission features from functioning properly.</p>

<h2>5. Questions</h2>
<p>If you have any questions about our use of cookies, visit <a href="/privacy-policy">Privacy Policy</a> or contact us via <a href="/contact">Contact Us</a>.</p>
HTML,
    ],
    'faq' => [
        'slug' => 'faq',
        'title' => 'Help Center & FAQ',
        'nav_label' => 'FAQ',
        'meta_description' => 'Frequently asked questions about HOA Downloader — formats, MP3 audio, 1080p/4K streams, browser extension updates, privacy, and API keys.',
        'enabled' => true,
        'show_in_header' => false,
        'show_in_footer' => true,
        'order' => 80,
        'form_type' => null,
        'updated_at' => $today,
        'body' => <<<'HTML'
<p>Find fast, beginner-friendly answers to the most common questions about downloading videos, converting MP3 audio, using the browser extension, and connecting developer APIs.</p>

<h2>1. Why is a download missing sound (NO AUDIO)?</h2>
<p>Modern platforms (especially YouTube) split high-resolution video (1080p, 2K, 4K) into separate <em>video-only</em> and <em>audio-only</em> streams. Always pick rows marked <strong>A+V</strong> for instant video + sound playback, or merge streams when using server/WASM FFmpeg.</p>

<h2>2. How do MP3 conversions (128–320 kbps) work?</h2>
<p>When the server has FFmpeg enabled, MP3 conversions stream directly from the server with zero browser memory limits. If a hosting server does not have FFmpeg available, HOA Downloader seamlessly offers in-browser WebAssembly (WASM) conversion for smaller files (recommended under 350 MB).</p>

<h2>3. Why did a video download fail with HTTP 403, 451, or Geo-Block?</h2>
<ul>
    <li><strong>HTTP 451 / Region Block:</strong> Some platforms restrict access in specific countries (for example, UK Online Safety rules or regional music/TV licensing). Server cookies do not bypass country locks; use the browser extension on your own network where permitted.</li>
    <li><strong>HTTP 403 / Bot Check:</strong> Temporary tokens expire quickly or trigger anti-bot challenges. Re-resolve the link fresh or use the companion browser extension.</li>
</ul>

<h2>4. Why can&rsquo;t I download Netflix, Prime Video, or paid subscriptions?</h2>
<p>Paid streaming services encrypt content using hardware-level Widevine/FairPlay DRM. HOA Downloader does <strong>not</strong> bypass DRM, paywalls, or private accounts.</p>

<h2>5. How do I update the HOA browser extension without re-uploading?</h2>
<p>Every downloaded extension ZIP includes built-in 1-click in-place updaters: double-click <code>update-hoa.bat</code> (Windows) or run <code>bash update-hoa.sh</code> (macOS/Linux) inside your extension folder. It updates files in place, preserves your Extension ID and saved settings, and then you just click <strong>Reload</strong> once in your browser&rsquo;s extensions page.</p>

<h2>6. Why does the website ask for Human Verification?</h2>
<p>Guest human verification protects the server from automated bot abuse and keeps downloads fast for real visitors. Sign in with a free account (or pass a valid <code>hoa_live_...</code> API key from the Developer Portal) to skip guest verification.</p>

<h2>7. Are my downloads or third-party cookies stored on your servers?</h2>
<p>No. We do not permanently archive downloaded videos, and third-party site cookies are never uploaded unless you explicitly opt in. Read our <a href="/privacy-policy">Privacy Policy</a> for full details.</p>

<h2>8. How do developers get an API key?</h2>
<p>Register an account on the site, wait for admin approval if enabled, open <strong>My Account</strong> (Developer Portal), create an App, and generate a scoped <code>hoa_live_...</code> key. Full request examples are available in <a href="/docs">API Docs</a>.</p>

<h2>9. How do I report abuse or file a DMCA notice?</h2>
<p>Please visit our <a href="/report">Report / DMCA</a> page with the exact URL and ownership details so our team can investigate and take prompt action.</p>

<h2>10. Still need help?</h2>
<p>Send us a message anytime through our <a href="/contact">Contact Us</a> page — include the platform name and any visible error message so we can assist you faster.</p>
HTML,
    ],
    'disclosure' => [
        'slug' => 'disclosure',
        'title' => 'Advertising & Affiliate Disclosure',
        'nav_label' => 'Disclosure',
        'meta_description' => 'Transparent advertising, Google AdSense, sponsored content, and affiliate link disclosure for HOA Downloader.',
        'enabled' => true,
        'show_in_header' => false,
        'show_in_footer' => true,
        'order' => 90,
        'form_type' => null,
        'updated_at' => $today,
        'body' => <<<'HTML'
<p><strong>Effective &amp; Last Updated:</strong> December 27, 2026</p>
<p>In accordance with global transparency standards — including the U.S. Federal Trade Commission (<strong>FTC</strong>) Endorsement Guides, the UK Advertising Standards Authority (<strong>ASA</strong>), and the EU Unfair Commercial Practices Directive — this page explains how <strong>HOA Downloader</strong> may display advertisements or affiliate links to help cover hosting and maintenance costs.</p>

<h2>1. Display Advertising (e.g., Google AdSense)</h2>
<p>If display ads are enabled on this website, third-party advertising partners (such as Google AdSense or similar networks) may serve ads when you visit. These partners may use cookies or anonymous identifiers in accordance with their own privacy policies and applicable consent laws (such as GDPR/UK GDPR consent banners where required).</p>
<ul>
    <li>We never inject deceptive fake &ldquo;Download&rdquo; buttons disguised as ads.</li>
    <li>Users in the EEA, UK, or California can manage ad personalization preferences directly via their browser settings or Google&rsquo;s <em>Ads Settings</em>.</li>
</ul>

<h2>2. Affiliate Links &amp; Commissions</h2>
<p>Certain guides, tools, or recommendation links on this website (for example, hosting providers, cloud storage, or software utilities) may be <strong>affiliate links</strong>. If you click an affiliate link and make a qualifying purchase, we may earn a small commission at <strong>no extra cost to you</strong>.</p>

<h2>3. Editorial Independence</h2>
<p>Advertising revenue and affiliate relationships do not influence our technical documentation, security recommendations, or honest pros/cons comparisons. We strive to recommend only tools and services we believe are genuinely useful and transparent.</p>

<h2>4. Questions &amp; Ad Concerns</h2>
<p>If you spot a misleading, broken, or inappropriate advertisement on this site, please notify us via <a href="/contact">Contact Us</a> or <a href="/report">Report / DMCA</a> so we can review and block the advertiser immediately.</p>
HTML,
    ],
    'acceptable-use' => [
        'slug' => 'acceptable-use',
        'title' => 'Acceptable Use Policy',
        'nav_label' => 'Acceptable Use',
        'meta_description' => 'Global Acceptable Use Policy defining lawful usage, prohibited conduct, API abuse limits, and enforcement for HOA Downloader.',
        'enabled' => true,
        'show_in_header' => false,
        'show_in_footer' => true,
        'order' => 100,
        'form_type' => null,
        'updated_at' => $today,
        'body' => <<<'HTML'
<p><strong>Effective &amp; Last Updated:</strong> December 27, 2026</p>
<p>This Acceptable Use Policy (&ldquo;AUP&rdquo;) applies to every visitor, registered user, developer, and API client using <strong>HOA Downloader</strong> worldwide. It supplements our <a href="/terms">Terms of Service</a>.</p>

<h2>1. Permitted Uses</h2>
<ul>
    <li>Resolving and saving media you own, created, or are legally authorized to download.</li>
    <li>Saving public-domain, Creative Commons, or explicitly downloadable files.</li>
    <li>Building legitimate, rate-limit-compliant integrations using approved developer API keys (<code>hoa_live_...</code>).</li>
</ul>

<h2>2. Strictly Prohibited Conduct</h2>
<ul>
    <li><strong>Child Safety &amp; Exploitation (Zero Tolerance):</strong> Any attempt to resolve, link, or report child sexual abuse material (CSAM) or exploitative content results in immediate permanent bans and reporting to relevant authorities.</li>
    <li><strong>Non-Consensual &amp; Illegal Material:</strong> Processing unlawful, defamatory, violent extremist, or non-consensual intimate content is strictly forbidden.</li>
    <li><strong>Copyright &amp; DRM Violations:</strong> Unauthorized downloading/redistribution of copyrighted works, bypassing DRM (Widevine/FairPlay), paywalls, or private accounts.</li>
    <li><strong>Network &amp; Security Abuse:</strong> DoS/DDoS attacks, aggressive scraping bursts, credential stuffing, vulnerability probing, SSRF/XSS/SQLi payloads, or bypassing rate limits/human verification.</li>
    <li><strong>API Key Misuse:</strong> Sharing private API keys publicly, creating duplicate accounts to dodge quotas, or reselling raw API access without written consent.</li>
    <li><strong>Malware &amp; Spam:</strong> Submitting phishing URLs, malware payloads, or automated spam via Contact/Report forms.</li>
</ul>

<h2>3. Monitoring &amp; Automated Enforcement</h2>
<p>To keep the service fast and safe for everyone, we enforce automated rate limits, honeypot filters, domain blocklists, and short-lived signed tokens. We do not manually inspect private browsing outside submitted requests or abuse investigations.</p>

<h2>4. Consequences of Violations</h2>
<p>Violations may result in temporary throttling, URL/domain blocking, immediate revocation of API keys, account suspension, permanent IP blocking, or legal escalation where required by law.</p>

<h2>5. Reporting Violations</h2>
<p>If you witness abuse or misuse of the Service, please report it immediately via our <a href="/report">Report / DMCA</a> page.</p>
HTML,
    ],
    'refund-policy' => [
        'slug' => 'refund-policy',
        'title' => 'Refund & Cancellation Policy',
        'nav_label' => 'Refunds',
        'meta_description' => 'Refund, billing error, and subscription cancellation policy for HOA Downloader free tools and optional future paid plans.',
        'enabled' => true,
        'show_in_header' => false,
        'show_in_footer' => true,
        'order' => 110,
        'form_type' => null,
        'updated_at' => $today,
        'body' => <<<'HTML'
<p><strong>Effective &amp; Last Updated:</strong> December 27, 2026</p>
<p>This Refund &amp; Cancellation Policy applies to any paid plans, premium API quotas, add-ons, or digital services offered now or in the future by <strong>HOA Downloader</strong>.</p>

<blockquote><strong>Current Status:</strong> Core web downloader features and standard developer accounts are currently <strong>free of charge</strong>. When no payment is collected, no refund applies. The terms below govern any optional paid upgrades or API subscriptions.</blockquote>

<h2>1. Subscription Cancellation</h2>
<ul>
    <li>You may cancel any recurring paid plan at any time before the next renewal date by contacting us via <a href="/contact">Contact Us</a> (or from your billing dashboard if enabled).</li>
    <li>Cancellation stops future billing immediately; access generally remains active until the end of your current paid billing period.</li>
</ul>

<h2>2. Eligible Refund Requests</h2>
<p>We gladly issue full or prorated refunds in the following situations:</p>
<ul>
    <li><strong>Duplicate or Accidental Charges:</strong> You were billed twice for the same plan or billing period.</li>
    <li><strong>Billing Errors:</strong> An incorrect amount was charged due to a verified system issue.</li>
    <li><strong>Extended Service Outage:</strong> Paid API features become materially unavailable due to our infrastructure for an extended period and cannot be restored promptly.</li>
    <li><strong>First-Time Unconditional Window (Where Offered):</strong> Requests submitted within <strong>7 days</strong> of an initial purchase where substantial API quota has not yet been consumed.</li>
</ul>

<h2>3. Non-Refundable Situations</h2>
<ul>
    <li>Accounts or API keys suspended/terminated for violating our <a href="/terms">Terms of Service</a> or <a href="/acceptable-use">Acceptable Use Policy</a>.</li>
    <li>Changes, blocks, or restrictions imposed independently by third-party platforms (e.g., upstream geo-locks or DRM).</li>
    <li>Partially used billing periods after the applicable refund window (except where required by law).</li>
</ul>

<h2>4. Regional Consumer Protection Rights (EU, UK &amp; Global)</h2>
<p>Nothing in this policy limits mandatory consumer rights under the laws of your country (including applicable EU/UK 14-day withdrawal rights for unused digital services, except where you expressly consented to immediate delivery and waived withdrawal).</p>

<h2>5. How to Request a Refund</h2>
<p>Send a message via <a href="/contact">Contact Us</a> with the subject <em>&ldquo;Refund Request&rdquo;</em> and include your account email, invoice/transaction ID, date of payment, and brief reason. Approved refunds are typically processed back to the original payment method within <strong>5–10 business days</strong> (bank settlement times vary).</p>
<p>Please contact us before filing a payment dispute/chargeback so we can resolve billing issues faster.</p>
HTML,
    ],
];
