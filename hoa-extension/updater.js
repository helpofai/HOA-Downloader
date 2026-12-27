/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

/**
 * ============================================================================
 * HOA Downloader Extension — Website-Only Live Update Helper (updater.js)
 * ============================================================================
 * Checks the user's configured HOA server (`GET /api/extension/version`) every
 * 6 hours (zero GitHub calls), caches the result, and provides sanitized
 * 1-click PowerShell / Bash in-place update commands matching the server URL.
 * ============================================================================
 */

const UPDATE_CHECK_INTERVAL_MS = 6 * 60 * 60 * 1000;
export const UPDATE_STORAGE_KEY = 'hoa_update_state';

function storageGet(area, keys) {
    return new Promise((resolve) => {
        try {
            const ret = area.get(keys, (res) => resolve(res || {}));
            if (ret && typeof ret.then === 'function') ret.then((r) => resolve(r || {})).catch(() => resolve({}));
        } catch {
            resolve({});
        }
    });
}

function storageSet(area, obj) {
    return new Promise((resolve) => {
        try {
            const ret = area.set(obj, () => resolve(true));
            if (ret && typeof ret.then === 'function') ret.then(() => resolve(true)).catch(() => resolve(false));
        } catch {
            resolve(false);
        }
    });
}

export function getLocalVersion(ext) {
    return String(ext.runtime?.getManifest?.()?.version || '2.0.0');
}

export function compareVersions(a, b) {
    const pa = String(a || '0').replace(/[^0-9.]/g, '').split('.').map((n) => parseInt(n, 10) || 0);
    const pb = String(b || '0').replace(/[^0-9.]/g, '').split('.').map((n) => parseInt(n, 10) || 0);
    const len = Math.max(pa.length, pb.length, 3);
    for (let i = 0; i < len; i++) {
        const diff = (pa[i] || 0) - (pb[i] || 0);
        if (diff !== 0) return diff;
    }
    return 0;
}

function isFirefoxRuntime() {
    return /firefox/i.test(globalThis.navigator?.userAgent || '');
}

export function buildFallbackUpdateCommands(serverUrl) {
    const clean = String(serverUrl || 'https://downloader.helpofai.com')
        .replace(/[^A-Za-z0-9:/._~-]/g, '')
        .replace(/\/+$/, '');
    const safeUrl = /^https?:\/\//i.test(clean) ? clean : 'https://downloader.helpofai.com';
    return {
        windows: `if (!(Test-Path manifest.json)) { throw 'cd into your hoa-extension folder first' }; $z="$env:TEMP\\hoa-ext.zip"; $d="$env:TEMP\\hoa-ext-upd"; Invoke-WebRequest '${safeUrl}/extension/download' -OutFile $z -UseBasicParsing; Expand-Archive -LiteralPath $z -DestinationPath $d -Force; if (!(Test-Path "$d\\hoa-extension\\manifest.json")) { throw 'Invalid archive' }; Copy-Item "$d\\hoa-extension\\*" . -Recurse -Force; Remove-Item $z,$d -Recurse -Force -ErrorAction SilentlyContinue; Write-Host 'Updated! Click Reload in chrome://extensions' -ForegroundColor Green`,
        unix: `test -f manifest.json && t="$(mktemp -d)" && curl -fsSL '${safeUrl}/extension/download' -o "$t/ext.zip" && unzip -q -o "$t/ext.zip" -d "$t/u" && test -f "$t/u/hoa-extension/manifest.json" && cp -R "$t/u/hoa-extension"/. . && rm -rf "$t" && echo "Updated! Click Reload in your extensions page."`,
    };
}

export async function checkForExtensionUpdate(ext, getSettings, force = false) {
    const localVersion = getLocalVersion(ext);
    const localStore = ext.storage?.local;
    const saved = localStore ? (await storageGet(localStore, [UPDATE_STORAGE_KEY]))[UPDATE_STORAGE_KEY] : null;
    const now = Date.now();
    const settings = await getSettings();
    const fallbackCmds = buildFallbackUpdateCommands(settings.serverUrl);

    if (!force && saved && saved.checkedAt && (now - saved.checkedAt) < UPDATE_CHECK_INTERVAL_MS) {
        return {
            ...saved,
            localVersion,
            updateAvailable: compareVersions(saved.latestVersion, localVersion) > 0,
            updateCommands: saved.updateCommands || fallbackCmds,
        };
    }

    const resp = await fetch(`${settings.serverUrl}/api/extension/version`, { method: 'GET', cache: 'no-store' });
    const json = await resp.json().catch(() => ({}));
    if (!resp.ok || !json.version) {
        throw new Error(`Could not check updates (HTTP ${resp.status}).`);
    }

    const latestVersion = String(json.version);
    const dismissedVersion = saved?.dismissedVersion || null;
    const downloadUrl = isFirefoxRuntime()
        ? (json.firefox_url || `${settings.serverUrl}/extension/download?browser=firefox`)
        : (json.chromium_url || `${settings.serverUrl}/extension/download`);

    const state = {
        localVersion,
        latestVersion,
        updateAvailable: compareVersions(latestVersion, localVersion) > 0,
        downloadUrl,
        chromiumUrl: json.chromium_url || `${settings.serverUrl}/extension/download`,
        firefoxUrl: json.firefox_url || `${settings.serverUrl}/extension/download?browser=firefox`,
        firefoxUpdatesUrl: json.firefox_updates_url || `${settings.serverUrl}/api/extension/firefox-updates.json`,
        pageUrl: json.page_url || `${settings.serverUrl}/extension`,
        notes: String(json.notes || ''),
        updaterScripts: json.updater_scripts || { windows: 'update-hoa.bat', unix: 'update-hoa.sh' },
        updateCommands: json.update_commands || fallbackCmds,
        supportedHosts: json.supported_hosts || null,
        dismissedVersion: dismissedVersion === latestVersion ? dismissedVersion : null,
        checkedAt: now,
    };

    if (localStore) {
        await storageSet(localStore, { [UPDATE_STORAGE_KEY]: state });
    }
    return state;
}

export async function dismissUpdateVersion(ext, version) {
    const localStore = ext.storage?.local;
    if (!localStore) return null;
    const saved = (await storageGet(localStore, [UPDATE_STORAGE_KEY]))[UPDATE_STORAGE_KEY] || {};
    const next = { ...saved, dismissedVersion: String(version || '') };
    await storageSet(localStore, { [UPDATE_STORAGE_KEY]: next });
    return next;
}
