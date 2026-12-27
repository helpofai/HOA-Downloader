{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
{{-- Platform-specific beginner cookie guide rendered inside API Key & Custom Cookie Options --}}
<details id="cookieGuideDetails" style="border:1px solid rgba(148,163,184,0.22); border-radius:10px; background:rgba(15,23,42,0.5); padding:8px 10px; font-size:0.78rem; line-height:1.55;">
    <summary style="cursor:pointer; font-weight:600; color:#cbd5e1; list-style:none; display:flex; align-items:center; justify-content:space-between; gap:8px;">
        <span id="cookieGuideSummary">&#128214; How to get a cookie &amp; safe example (All Platforms)</span>
        <span style="font-size:0.72rem; color:#93c5fd;">Step-by-step &#9662;</span>
    </summary>

    <div style="margin-top:10px; display:flex; flex-direction:column; gap:10px; color:#cbd5e1;">
        <div style="padding:7px 9px; border-radius:8px; background:rgba(245,158,11,0.12); border:1px solid rgba(245,158,11,0.32); color:#fde68a; font-size:0.74rem;">
            <strong>Safety rule:</strong> Always use a <strong>secondary / throwaway account</strong> &mdash; never paste cookies from your main personal login. Close the browser tab <strong>without clicking Sign Out</strong>.
        </div>

        <div data-cookie-doc="terabox" style="display:flex; flex-direction:column; gap:4px;">
            <strong style="color:#93c5fd;">TeraBox &mdash; <code>ndus</code> Token (&rarr; Admin <code>#cookies</code>)</strong>
            <ol style="margin:0; padding-left:18px; color:#cbd5e1;">
                <li>Sign in to <code>www.terabox.com</code> (or <code>1024terabox.com</code>) in Chrome/Edge.</li>
                <li>Press <code>F12</code> &rarr; <strong>Application</strong> tab &rarr; <strong>Cookies</strong> &rarr; click the TeraBox domain.</li>
                <li>Find <strong><code>ndus</code></strong>, double-click its Value, and copy it.</li>
                <li>Paste as <code>ndus=YOUR_TOKEN</code> (or raw token) &rarr; click <strong>Send Cookie to Admin</strong>.</li>
            </ol>
            <code style="display:block; padding:6px 8px; border-radius:6px; background:rgba(0,0,0,0.35); overflow-x:auto; white-space:nowrap;">ndus=EXAMPLE_NDUS_TOKEN_123456</code>
        </div>

        <div data-cookie-doc="youtube" style="display:flex; flex-direction:column; gap:4px;">
            <strong style="color:#93c5fd;">YouTube &mdash; Bot-Check &amp; Age Gate (&rarr; Admin <code>#youtube</code>)</strong>
            <ol style="margin:0; padding-left:18px; color:#cbd5e1;">
                <li>Open an <strong>Incognito</strong> window and sign in to <code>www.youtube.com</code> with a secondary Google account.</li>
                <li>Press <code>F12</code> &rarr; <strong>Network</strong> &rarr; filter <strong>Fetch/XHR</strong> &rarr; reload (<code>F5</code>).</li>
                <li>Click any <code>www.youtube.com</code> request &rarr; <strong>Request Headers</strong> &rarr; copy the value after <code>cookie:</code>.</li>
                <li>Paste it above &rarr; click <strong>Send Cookie to Admin</strong> (fixes <code>LOGIN_REQUIRED</code>, not country geo-blocks).</li>
            </ol>
            <code style="display:block; padding:6px 8px; border-radius:6px; background:rgba(0,0,0,0.35); overflow-x:auto; white-space:nowrap;">SID=EXAMPLE_SID; SAPISID=EXAMPLE_SAPISID; __Secure-1PSID=EXAMPLE_1PSID</code>
        </div>

        <div data-cookie-doc="facebook" style="display:flex; flex-direction:column; gap:4px;">
            <strong style="color:#93c5fd;">Facebook &mdash; Watch &amp; Reels (&rarr; Admin <code>#facebook</code>)</strong>
            <ol style="margin:0; padding-left:18px; color:#cbd5e1;">
                <li>Open <code>www.facebook.com</code> in a secondary account session.</li>
                <li>Press <code>F12</code> &rarr; <strong>Application</strong> &rarr; <strong>Cookies</strong> &rarr; <code>https://www.facebook.com</code>.</li>
                <li>Copy the values for both <strong><code>c_user</code></strong> and <strong><code>xs</code></strong>.</li>
                <li>Combine them with a semicolon, paste above, and click <strong>Send Cookie to Admin</strong>.</li>
            </ol>
            <code style="display:block; padding:6px 8px; border-radius:6px; background:rgba(0,0,0,0.35); overflow-x:auto; white-space:nowrap;">c_user=100000000000000; xs=EXAMPLE_XS_TOKEN;</code>
        </div>

        <div data-cookie-doc="xhamster" style="display:flex; flex-direction:column; gap:4px;">
            <strong style="color:#93c5fd;">xHamster &mdash; Mirrors &amp; Age Gate (&rarr; Admin <code>#xhamster</code>)</strong>
            <ol style="margin:0; padding-left:18px; color:#cbd5e1;">
                <li>Open a working mirror (e.g. <code>xhamster19.com</code> or <code>xhamster46.desi</code>) and pass any 18+ prompt.</li>
                <li>Press <code>F12</code> &rarr; <strong>Network</strong> &rarr; reload (<code>F5</code>) &rarr; click the video page request.</li>
                <li>Under <strong>Request Headers</strong>, copy the value after <code>cookie:</code>.</li>
                <li>Paste above &rarr; click <strong>Send Cookie to Admin</strong> (note: UK <code>HTTP 451</code> still requires a non-UK relay).</li>
            </ol>
            <code style="display:block; padding:6px 8px; border-radius:6px; background:rgba(0,0,0,0.35); overflow-x:auto; white-space:nowrap;">age_verified=1; lang=en; prs=EXAMPLE_PRS; uid=EXAMPLE_UID</code>
        </div>

        <div data-cookie-doc="instagram" style="display:flex; flex-direction:column; gap:4px;">
            <strong style="color:#93c5fd;">Instagram &mdash; Posts &amp; Reels (&rarr; Admin <code>#cookies</code>)</strong>
            <ol style="margin:0; padding-left:18px; color:#cbd5e1;">
                <li>Open <code>www.instagram.com</code> with a secondary account.</li>
                <li>Press <code>F12</code> &rarr; <strong>Application</strong> &rarr; <strong>Cookies</strong> &rarr; copy <strong><code>sessionid</code></strong> and <strong><code>ds_user_id</code></strong>.</li>
                <li>Combine both with a semicolon, paste above, and click <strong>Send Cookie to Admin</strong>.</li>
            </ol>
            <code style="display:block; padding:6px 8px; border-radius:6px; background:rgba(0,0,0,0.35); overflow-x:auto; white-space:nowrap;">sessionid=EXAMPLE_SESSION_ID; ds_user_id=1234567890;</code>
        </div>

        <div data-cookie-doc="tiktok" style="display:flex; flex-direction:column; gap:4px;">
            <strong style="color:#93c5fd;">TikTok &mdash; Videos (&rarr; Admin <code>#cookies</code>)</strong>
            <ol style="margin:0; padding-left:18px; color:#cbd5e1;">
                <li>Open <code>www.tiktok.com</code> with a secondary account.</li>
                <li>Press <code>F12</code> &rarr; <strong>Application</strong> &rarr; <strong>Cookies</strong> &rarr; copy <strong><code>sessionid</code></strong>.</li>
                <li>Paste as <code>sessionid=...</code> above and click <strong>Send Cookie to Admin</strong>.</li>
            </ol>
            <code style="display:block; padding:6px 8px; border-radius:6px; background:rgba(0,0,0,0.35); overflow-x:auto; white-space:nowrap;">sessionid=EXAMPLE_TIKTOK_SESSION;</code>
        </div>

        <div data-cookie-doc="twitter" style="display:flex; flex-direction:column; gap:4px;">
            <strong style="color:#93c5fd;">X / Twitter &mdash; Posts &amp; Videos (&rarr; Admin <code>#cookies</code>)</strong>
            <ol style="margin:0; padding-left:18px; color:#cbd5e1;">
                <li>Open <code>x.com</code> with a secondary account.</li>
                <li>Press <code>F12</code> &rarr; <strong>Application</strong> &rarr; <strong>Cookies</strong> &rarr; copy <strong><code>auth_token</code></strong> and <strong><code>ct0</code></strong>.</li>
                <li>Combine both with a semicolon, paste above, and click <strong>Send Cookie to Admin</strong>.</li>
            </ol>
            <code style="display:block; padding:6px 8px; border-radius:6px; background:rgba(0,0,0,0.35); overflow-x:auto; white-space:nowrap;">auth_token=EXAMPLE_AUTH_TOKEN; ct0=EXAMPLE_CT0;</code>
        </div>

        <div style="font-size:0.73rem; color:#94a3b8; border-top:1px solid rgba(148,163,184,0.18); padding-top:6px;">
            <strong>What happens after clicking Send Cookie to Admin?</strong> Your cookie is masked immediately (e.g. <code>ndus=XXXX...YYYY</code>), deduplicated, and sent to that platform&rsquo;s Admin review tab for verification before reuse.
        </div>
    </div>
</details>
