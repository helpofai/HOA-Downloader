/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

(() => {
    const ext = globalThis.browser ?? globalThis.chrome;
    const form = document.getElementById('optForm');
    const serverUrlEl = document.getElementById('serverUrl');
    const apiKeyEl = document.getElementById('apiKey');
    const toggleKeyBtn = document.getElementById('toggleKeyBtn');
    const preferredFormatEl = document.getElementById('preferredFormat');
    const showFabEl = document.getElementById('showFloatingButton');
    const snifferEl = document.getElementById('enableNetworkSniffer');
    const autoOpenWasmEl = document.getElementById('autoOpenWasm');
    const forwardCookieEl = document.getElementById('forwardCookieOnServerResolve');
    const testBtn = document.getElementById('testServerBtn');
    const checkUpdateBtn = document.getElementById('checkUpdateBtn');
    const clearCacheBtn = document.getElementById('clearCacheBtn');
    const resetDefaultsBtn = document.getElementById('resetDefaultsBtn');
    const installedVerEl = document.getElementById('installedVer');
    const latestVerEl = document.getElementById('latestVer');
    const heroVerText = document.getElementById('heroVerText');
    const heroServerPill = document.getElementById('heroServerPill');
    const heroServerText = document.getElementById('heroServerText');
    const updateStatusEl = document.getElementById('updateStatusText');
    const updateNotesEl = document.getElementById('updateNotesText');
    const copyWinCmdBtn = document.getElementById('copyWinCmdBtn');
    const copyUnixCmdBtn = document.getElementById('copyUnixCmdBtn');
    const downloadUpdateLink = document.getElementById('downloadUpdateLink');
    let latestUpdateInfo = null;
    const noticeEl = document.getElementById('optNotice');
    const healthStatusEl = document.getElementById('healthStatus');
    const healthLatencyEl = document.getElementById('healthLatency');
    const healthCookiesEl = document.getElementById('healthCookies');
    const healthHostEl = document.getElementById('healthHost');

    function sendBg(payload) {
        return new Promise((resolve) => {
            try {
                const ret = ext.runtime.sendMessage(payload, (r) => resolve(r || { ok: false }));
                if (ret && typeof ret.then === 'function') ret.then((r) => resolve(r || { ok: false })).catch(() => resolve({ ok: false }));
            } catch {
                resolve({ ok: false });
            }
        });
    }

    function showNotice(msg, type = 'ok') {
        noticeEl.textContent = msg;
        noticeEl.className = `opt-notice ${type}`;
    }

    function applySettingsToForm(s) {
        serverUrlEl.value = s.serverUrl || 'https://downloader.helpofai.com';
        apiKeyEl.value = s.apiKey || '';
        preferredFormatEl.value = s.preferredFormat || 'ALL';
        showFabEl.checked = s.showFloatingButton !== false;
        snifferEl.checked = s.enableNetworkSniffer !== false;
        autoOpenWasmEl.checked = s.autoOpenWasm !== false;
        forwardCookieEl.checked = !!s.forwardCookieOnServerResolve;
        try {
            healthHostEl.textContent = new URL(serverUrlEl.value).host;
        } catch {
            healthHostEl.textContent = serverUrlEl.value;
        }
    }

    function renderUpdateInfo(u) {
        if (!u) return;
        latestUpdateInfo = u;
        const lv = `v${u.localVersion || '2.1.0'}`;
        installedVerEl.textContent = lv;
        heroVerText.textContent = lv;
        latestVerEl.textContent = u.latestVersion ? `v${u.latestVersion}` : '—';
        if (u.notes) {
            updateNotesEl.textContent = `What's new: ${u.notes}`;
            updateNotesEl.classList.remove('hidden');
        } else {
            updateNotesEl.classList.add('hidden');
        }
        if (u.updateAvailable) {
            updateStatusEl.textContent = `Update v${u.latestVersion} is ready! Run update-hoa.bat / update-hoa.sh (or click Copy Cmd below), then click Reload once.`;
            downloadUpdateLink.href = u.downloadUrl || u.pageUrl || '#';
            downloadUpdateLink.classList.remove('hidden');
        } else {
            const when = u.checkedAt ? new Date(u.checkedAt).toLocaleString() : 'just now';
            updateStatusEl.textContent = `Up to date (latest: v${u.latestVersion || u.localVersion}, checked ${when}).`;
            downloadUpdateLink.classList.add('hidden');
        }
    }

    function buildLocalCmd(isWindows) {
        const fromServer = latestUpdateInfo?.updateCommands?.[isWindows ? 'windows' : 'unix'];
        if (fromServer) return fromServer;
        const raw = (serverUrlEl.value.trim() || 'https://downloader.helpofai.com').replace(/[^A-Za-z0-9:/._~-]/g, '').replace(/\/+$/, '');
        const safeUrl = /^https?:\/\//i.test(raw) ? raw : 'https://downloader.helpofai.com';
        return isWindows
            ? `if (!(Test-Path manifest.json)) { throw 'cd into your hoa-extension folder first' }; $z="$env:TEMP\\hoa-ext.zip"; $d="$env:TEMP\\hoa-ext-upd"; Invoke-WebRequest '${safeUrl}/extension/download' -OutFile $z -UseBasicParsing; Expand-Archive -LiteralPath $z -DestinationPath $d -Force; if (!(Test-Path "$d\\hoa-extension\\manifest.json")) { throw 'Invalid archive' }; Copy-Item "$d\\hoa-extension\\*" . -Recurse -Force; Remove-Item $z,$d -Recurse -Force -ErrorAction SilentlyContinue; Write-Host 'Updated! Click Reload in chrome://extensions' -ForegroundColor Green`
            : `test -f manifest.json && t="$(mktemp -d)" && curl -fsSL '${safeUrl}/extension/download' -o "$t/ext.zip" && unzip -q -o "$t/ext.zip" -d "$t/u" && test -f "$t/u/hoa-extension/manifest.json" && cp -R "$t/u/hoa-extension"/. . && rm -rf "$t" && echo "Updated! Click Reload in your extensions page."`;
    }

    async function copyText(text, label) {
        try {
            await navigator.clipboard.writeText(text);
            showNotice(`${label} copied! Run it inside your hoa-extension folder, then click Reload once.`, 'ok');
        } catch {
            showNotice('Clipboard permission denied. Please copy manually or download the ZIP.', 'err');
        }
    }

    async function runServerHealthTest() {
        const target = serverUrlEl.value.trim();
        testBtn.disabled = true;
        testBtn.textContent = 'Testing...';
        const started = performance.now();
        const res = await sendBg({ type: 'HOA_TEST_SERVER', serverUrl: target });
        const ms = Math.round(performance.now() - started);
        testBtn.disabled = false;
        testBtn.textContent = 'Test Server Connection';

        if (res.ok) {
            const cookies = res.health?.cookies_configured ?? 0;
            healthStatusEl.textContent = 'Online';
            healthLatencyEl.textContent = `${ms} ms`;
            healthCookiesEl.textContent = String(cookies);
            try { healthHostEl.textContent = new URL(res.serverUrl).host; } catch { healthHostEl.textContent = res.serverUrl; }
            heroServerPill.className = 'pill ok';
            heroServerText.textContent = `Connected (${ms} ms)`;
            showNotice(`Connected to ${res.serverUrl} — API OK (${ms} ms, cookies configured: ${cookies}).`, 'ok');
        } else {
            healthStatusEl.textContent = 'Offline';
            healthLatencyEl.textContent = `${ms} ms`;
            healthCookiesEl.textContent = '—';
            heroServerPill.className = 'pill err';
            heroServerText.textContent = 'Unreachable';
            showNotice(res.error || 'Server connection failed.', 'err');
        }
    }

    async function load() {
        const localVer = `v${ext.runtime?.getManifest?.()?.version || '2.1.0'}`;
        installedVerEl.textContent = localVer;
        heroVerText.textContent = localVer;

        const res = await sendBg({ type: 'HOA_GET_SETTINGS' });
        if (res.ok && res.settings) applySettingsToForm(res.settings);

        const uRes = await sendBg({ type: 'HOA_CHECK_UPDATE', force: false });
        if (uRes.ok && uRes.update) renderUpdateInfo(uRes.update);
    }

    document.querySelectorAll('[data-preset]').forEach((btn) => {
        btn.addEventListener('click', () => {
            serverUrlEl.value = btn.dataset.preset || 'https://downloader.helpofai.com';
            showNotice(`Preset selected: ${serverUrlEl.value} — click Save Settings to apply.`, 'ok');
        });
    });

    toggleKeyBtn.addEventListener('click', () => {
        const hidden = apiKeyEl.type === 'password';
        apiKeyEl.type = hidden ? 'text' : 'password';
        toggleKeyBtn.textContent = hidden ? 'Hide' : 'Show';
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const res = await sendBg({
            type: 'HOA_SAVE_SETTINGS',
            settings: {
                serverUrl: serverUrlEl.value.trim(),
                apiKey: apiKeyEl.value.trim(),
                preferredFormat: preferredFormatEl.value || 'ALL',
                showFloatingButton: showFabEl.checked,
                enableNetworkSniffer: snifferEl.checked,
                autoOpenWasm: autoOpenWasmEl.checked,
                forwardCookieOnServerResolve: forwardCookieEl.checked,
            },
        });
        if (res.ok && res.settings) {
            applySettingsToForm(res.settings);
            showNotice('Settings saved successfully. Refresh open video tabs to apply immediately.', 'ok');
        } else {
            showNotice(res.error || 'Could not save settings.', 'err');
        }
    });

    testBtn.addEventListener('click', runServerHealthTest);

    copyWinCmdBtn.addEventListener('click', () => copyText(buildLocalCmd(true), 'Windows PowerShell 1-click update command'));
    copyUnixCmdBtn.addEventListener('click', () => copyText(buildLocalCmd(false), 'macOS/Linux 1-click update command'));

    checkUpdateBtn.addEventListener('click', async () => {
        checkUpdateBtn.disabled = true;
        checkUpdateBtn.textContent = 'Checking...';
        const res = await sendBg({ type: 'HOA_CHECK_UPDATE', force: true });
        checkUpdateBtn.disabled = false;
        checkUpdateBtn.textContent = 'Check for Updates';
        if (res.ok && res.update) {
            renderUpdateInfo(res.update);
            showNotice(
                res.update.updateAvailable
                    ? `New version v${res.update.latestVersion} is ready on your website!`
                    : `You are on the latest version (v${res.update.localVersion}).`,
                'ok',
            );
        } else {
            showNotice(res.error || 'Could not check for updates.', 'err');
        }
    });

    clearCacheBtn.addEventListener('click', async () => {
        const res = await sendBg({ type: 'HOA_CLEAR_ALL_CACHE' });
        showNotice(res.ok ? 'Cleared sniffed tab cache, update cache, and saved popup positions.' : 'Failed to clear cache.', res.ok ? 'ok' : 'err');
    });

    resetDefaultsBtn.addEventListener('click', async () => {
        const res = await sendBg({ type: 'HOA_RESET_SETTINGS' });
        if (res.ok && res.settings) {
            applySettingsToForm(res.settings);
            showNotice('Restored default extension settings.', 'ok');
        } else {
            showNotice('Failed to reset settings.', 'err');
        }
    });

    load();
})();
