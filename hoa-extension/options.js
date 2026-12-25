(() => {
    const ext = globalThis.browser ?? globalThis.chrome;
    const form = document.getElementById('optForm');
    const serverUrlEl = document.getElementById('serverUrl');
    const apiKeyEl = document.getElementById('apiKey');
    const showFabEl = document.getElementById('showFloatingButton');
    const snifferEl = document.getElementById('enableNetworkSniffer');
    const forwardCookieEl = document.getElementById('forwardCookieOnServerResolve');
    const testBtn = document.getElementById('testServerBtn');
    const checkUpdateBtn = document.getElementById('checkUpdateBtn');
    const installedVerEl = document.getElementById('installedVer');
    const updateStatusEl = document.getElementById('updateStatusText');
    const downloadUpdateLink = document.getElementById('downloadUpdateLink');
    const noticeEl = document.getElementById('optNotice');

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
        noticeEl.className = `notice ${type}`;
    }

    function renderUpdateInfo(u) {
        if (!u) return;
        installedVerEl.textContent = `v${u.localVersion || '2.0.0'}`;
        if (u.updateAvailable) {
            updateStatusEl.textContent = `Update v${u.latestVersion} available! Unzip over the same folder and click Reload in extensions.`;
            downloadUpdateLink.href = u.downloadUrl || u.pageUrl || '#';
            downloadUpdateLink.classList.remove('hidden');
        } else {
            const when = u.checkedAt ? new Date(u.checkedAt).toLocaleString() : 'just now';
            updateStatusEl.textContent = `Up to date (latest: v${u.latestVersion || u.localVersion}, checked ${when}).`;
            downloadUpdateLink.classList.add('hidden');
        }
    }

    async function load() {
        installedVerEl.textContent = `v${ext.runtime?.getManifest?.()?.version || '2.0.0'}`;
        const res = await sendBg({ type: 'HOA_GET_SETTINGS' });
        if (!res.ok || !res.settings) return;
        serverUrlEl.value = res.settings.serverUrl || 'https://downloader.helpofai.com';
        apiKeyEl.value = res.settings.apiKey || '';
        showFabEl.checked = res.settings.showFloatingButton !== false;
        snifferEl.checked = res.settings.enableNetworkSniffer !== false;
        forwardCookieEl.checked = !!res.settings.forwardCookieOnServerResolve;

        const uRes = await sendBg({ type: 'HOA_CHECK_UPDATE', force: false });
        if (uRes.ok && uRes.update) renderUpdateInfo(uRes.update);
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const res = await sendBg({
            type: 'HOA_SAVE_SETTINGS',
            settings: {
                serverUrl: serverUrlEl.value.trim(),
                apiKey: apiKeyEl.value.trim(),
                showFloatingButton: showFabEl.checked,
                enableNetworkSniffer: snifferEl.checked,
                forwardCookieOnServerResolve: forwardCookieEl.checked,
            },
        });
        if (res.ok) {
            serverUrlEl.value = res.settings.serverUrl;
            showNotice('Settings saved successfully.', 'ok');
        } else {
            showNotice(res.error || 'Could not save settings.', 'err');
        }
    });

    testBtn.addEventListener('click', async () => {
        testBtn.disabled = true;
        testBtn.textContent = 'Testing...';
        const res = await sendBg({ type: 'HOA_TEST_SERVER', serverUrl: serverUrlEl.value.trim() });
        testBtn.disabled = false;
        testBtn.textContent = 'Test Server Connection';
        if (res.ok) {
            const cookies = res.health?.cookies_configured ?? 0;
            showNotice(`Connected to ${res.serverUrl} — API OK (cookies configured: ${cookies}).`, 'ok');
        } else {
            showNotice(res.error || 'Server connection failed.', 'err');
        }
    });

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

    load();
})();
