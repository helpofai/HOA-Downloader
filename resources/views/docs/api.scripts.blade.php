{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
(() => {
    const sidebar = document.getElementById('docsSidebar');
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const sbBackdrop = document.getElementById('sbBackdrop');

    function closeMobile() {
        sidebar.classList.remove('open');
        sbBackdrop.classList.remove('open');
        document.body.style.overflow = '';
    }
    mobileMenuBtn.addEventListener('click', () => {
        const open = sidebar.classList.toggle('open');
        sbBackdrop.classList.toggle('open', open);
        document.body.style.overflow = open ? 'hidden' : '';
    });
    sbBackdrop.addEventListener('click', closeMobile);
    document.querySelectorAll('.toc-link').forEach((link) => {
        link.addEventListener('click', () => {
            if (window.innerWidth <= 960) closeMobile();
        });
    });

    // Copy buttons
    document.querySelectorAll('[data-copy-target]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const target = document.getElementById(btn.dataset.copyTarget);
            if (!target) return;
            try {
                await navigator.clipboard.writeText(target.textContent);
                const orig = btn.textContent;
                btn.textContent = 'Copied!';
                setTimeout(() => { btn.textContent = orig; }, 1400);
            } catch {}
        });
    });

    // Multi-language SDK tabs
    const tabBtns = document.querySelectorAll('#sdkTabs [data-tab]');
    const tabPanels = document.querySelectorAll('[data-tab-panel]');
    tabBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const name = btn.dataset.tab;
            tabBtns.forEach((b) => b.classList.toggle('active', b === btn));
            tabPanels.forEach((p) => p.classList.toggle('active', p.dataset.tabPanel === name));
        });
    });

    // Interactive Live API Playground
    const pgEndpoint = document.getElementById('pgEndpoint');
    const pgApiKey = document.getElementById('pgApiKey');
    const pgUrlWrap = document.getElementById('pgUrlWrap');
    const pgPwdWrap = document.getElementById('pgPwdWrap');
    const pgUrl = document.getElementById('pgUrl');
    const pgPwd = document.getElementById('pgPwd');
    const pgCurlOut = document.getElementById('pgCurlOut');
    const pgJsonOut = document.getElementById('pgJsonOut');
    const pgStatusText = document.getElementById('pgStatusText');
    const pgRunBtn = document.getElementById('pgRunBtn');
    const pgForm = document.getElementById('apiPlaygroundForm');
    const apiBase = @json(url('/api'));
    const defaultTbUrl = 'https://dm.terabox.app/sharing/link?surl=pjwm2_R5LwNUledx0xsgKA';
    const defaultFbUrl = 'https://www.facebook.com/reel/987654321098765';
    const defaultXhUrl = 'https://xhamster.com/videos/sample-clip-xh12345';
    const defaultYtUrl = 'https://www.youtube.com/watch?v=dQw4w9WgXcQ';

    function buildPlaygroundConfig() {
        const mode = pgEndpoint.value;
        const key = pgApiKey.value.trim();
        let urlVal = pgUrl.value.trim();
        if (mode === 'fb_resolve' && (urlVal === '' || urlVal === defaultTbUrl || urlVal === defaultXhUrl || urlVal === defaultYtUrl)) {
            pgUrl.value = defaultFbUrl;
            urlVal = defaultFbUrl;
        } else if (mode === 'xh_resolve' && (urlVal === '' || urlVal === defaultTbUrl || urlVal === defaultFbUrl || urlVal === defaultYtUrl)) {
            pgUrl.value = defaultXhUrl;
            urlVal = defaultXhUrl;
        } else if (mode === 'yt_resolve' && (urlVal === '' || urlVal === defaultTbUrl || urlVal === defaultFbUrl || urlVal === defaultXhUrl)) {
            pgUrl.value = defaultYtUrl;
            urlVal = defaultYtUrl;
        } else if ((mode === 'media_resolve' || mode === 'tb_resolve') && (urlVal === '' || urlVal === defaultFbUrl || urlVal === defaultXhUrl || urlVal === defaultYtUrl)) {
            pgUrl.value = defaultTbUrl;
            urlVal = defaultTbUrl;
        }
        const pwdVal = pgPwd.value.trim();
        const isResolve = mode === 'media_resolve' || mode === 'fb_resolve' || mode === 'xh_resolve' || mode === 'yt_resolve' || mode === 'tb_resolve';

        pgUrlWrap.style.display = isResolve ? '' : 'none';
        pgPwdWrap.style.display = (mode === 'media_resolve' || mode === 'tb_resolve') ? '' : 'none';

        let endpointUrl = `${apiBase}/health`;
        let method = 'GET';
        let body = null;

        if (mode === 'cookies_status') {
            endpointUrl = `${apiBase}/cookies/status`;
        } else if (mode === 'media_resolve') {
            endpointUrl = `${apiBase}/media/resolve`;
            method = 'POST';
            body = { url: urlVal, platform: 'auto', ...(pwdVal ? { pwd: pwdVal } : {}) };
        } else if (mode === 'fb_resolve') {
            endpointUrl = `${apiBase}/facebook/resolve`;
            method = 'POST';
            body = { url: urlVal };
        } else if (mode === 'xh_resolve') {
            endpointUrl = `${apiBase}/xhamster/resolve`;
            method = 'POST';
            body = { url: urlVal };
        } else if (mode === 'yt_resolve') {
            endpointUrl = `${apiBase}/youtube/resolve`;
            method = 'POST';
            body = { url: urlVal };
        } else if (mode === 'tb_resolve') {
            endpointUrl = `${apiBase}/resolve`;
            method = 'POST';
            body = { url: urlVal, ...(pwdVal ? { pwd: pwdVal } : {}) };
        }

        const curlParts = [method === 'POST' ? `curl -X POST "${endpointUrl}"` : `curl "${endpointUrl}"`];
        if (key) curlParts.push(`  -H "X-API-Key: ${key}"`);
        if (body) {
            curlParts.push('  -H "Content-Type: application/json"');
            curlParts.push(`  -d '${JSON.stringify(body)}'`);
        }
        pgCurlOut.textContent = curlParts.join(' \\\n');

        return { endpointUrl, method, key, body };
    }

    pgEndpoint.addEventListener('change', buildPlaygroundConfig);
    pgApiKey.addEventListener('input', buildPlaygroundConfig);
    pgUrl.addEventListener('input', buildPlaygroundConfig);
    pgPwd.addEventListener('input', buildPlaygroundConfig);
    buildPlaygroundConfig();

    pgForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const cfg = buildPlaygroundConfig();
        pgRunBtn.disabled = true;
        pgStatusText.textContent = 'Sending request...';
        const started = performance.now();

        try {
            const headers = { Accept: 'application/json' };
            if (cfg.key) headers['X-API-Key'] = cfg.key;
            if (cfg.body) headers['Content-Type'] = 'application/json';

            const res = await fetch(cfg.endpointUrl, {
                method: cfg.method,
                headers,
                body: cfg.body ? JSON.stringify(cfg.body) : undefined,
            });
            const elapsed = Math.round(performance.now() - started);
            const text = await res.text();
            try {
                pgJsonOut.textContent = JSON.stringify(JSON.parse(text), null, 2);
            } catch {
                pgJsonOut.textContent = text;
            }
            pgStatusText.textContent = `HTTP ${res.status} in ${elapsed} ms`;
        } catch (err) {
            pgStatusText.textContent = 'Request failed';
            pgJsonOut.textContent = JSON.stringify({ error: err?.message || 'Network error' }, null, 2);
        } finally {
            pgRunBtn.disabled = false;
        }
    });
})();
