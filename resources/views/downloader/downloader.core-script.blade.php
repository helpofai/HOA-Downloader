{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
    const sidebar = document.getElementById('landingSidebar');
    const sbCollapseBtn = document.getElementById('sbCollapseBtn');
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const sbBackdrop = document.getElementById('sbBackdrop');
    const platButtons = document.querySelectorAll('.plat-btn[data-platform]');
    const quickChips = document.querySelectorAll('.q-chip[data-chip-platform]');
    const activePlatformBadge = document.getElementById('activePlatformBadge');

    const form = document.getElementById('resolveForm');
    const urlInput = document.getElementById('urlInput');
    const pasteUrlBtn = document.getElementById('pasteUrlBtn');
    const pwdInput = document.getElementById('pwdInput');
    const apiKeyInput = document.getElementById('apiKeyInput');
    const clearApiKeyBtn = document.getElementById('clearApiKeyBtn');
    const cookieInput = document.getElementById('cookieInput');
    const cookieInputLabel = document.getElementById('cookieInputLabel');
    const cookieAdminTargetHint = document.getElementById('cookieAdminTargetHint');
    const sendCookieAdminBtn = document.getElementById('sendCookieAdminBtn');
    const cookieSubmitNotice = document.getElementById('cookieSubmitNotice');
    const shareCookieAdminToggle = document.getElementById('shareCookieAdminToggle');
    const resolveBtn = document.getElementById('resolveBtn');
    const resolveBtnLabel = document.getElementById('resolveBtnLabel');
    const fetchProgressWrap = document.getElementById('fetchProgressWrap');
    const progressStage = document.getElementById('progressStage');
    const progressPercent = document.getElementById('progressPercent');
    const progressBar = document.getElementById('progressBar');

    const humanGate = document.getElementById('humanGate');
    const humanQuestion = document.getElementById('humanQuestion');
    const humanControls = document.getElementById('humanControls');
    const humanAnswerInput = document.getElementById('humanAnswerInput');
    const humanVerifyBtn = document.getElementById('humanVerifyBtn');
    const humanRefreshBtn = document.getElementById('humanRefreshBtn');

    const optionsToggle = document.getElementById('optionsToggle');
    const optionsGrid = document.getElementById('optionsGrid');
    const alertBox = document.getElementById('alertBox');

    const studioSection = document.getElementById('studioSection');
    const metaThumbWrap = document.getElementById('metaThumbWrap');
    const metaTags = document.getElementById('metaTags');
    const metaTitle = document.getElementById('metaTitle');
    const metaDesc = document.getElementById('metaDesc');
    const metaKv = document.getElementById('metaKv');

    const qualityList = document.getElementById('qualityList');
    const containerList = document.getElementById('containerList');
    const audioList = document.getElementById('audioList');
    const breadcrumbs = document.getElementById('breadcrumbs');
    const fileList = document.getElementById('fileList');

    const playerWrap = document.getElementById('playerWrap');
    const hoaPlayerContainer = document.getElementById('hoaPlayerContainer');
    const playerIdleBanner = document.getElementById('playerIdleBanner');
    const playerIdleImg = document.getElementById('playerIdleImg');
    const playerTitle = document.getElementById('playerTitle');
    const playerDownloadBtn = document.getElementById('playerDownloadBtn');
    const closePlayerBtn = document.getElementById('closePlayerBtn');
    const embedShareBox = document.getElementById('embedShareBox');
    const embedIframePreview = document.getElementById('embedIframePreview');
    const copyEmbedBtn = document.getElementById('copyEmbedBtn');
    const openEmbedLink = document.getElementById('openEmbedLink');
    let proPlayer = null;
    let activeEmbedHtml = '';

    function getProPlayer() {
        if (!proPlayer && hoaPlayerContainer && typeof window.HoaProPlayer === 'function') {
            proPlayer = new window.HoaProPlayer(hoaPlayerContainer, {
                onDownload: (activeItem) => {
                    if (!activeItem) return;
                    const dlTarget = appendCustomParams(activeItem.download_url || activeItem.stream_url || '');
                    const baseName = currentData?.metadata?.title || playerTitle.textContent || 'video';
                    const qLabel = activeItem.quality || 'original';
                    const isXhHls = activeItem.source_type === 'xhamster_hls';
                    const isWasmRemux = isXhHls && !currentData?.ffmpeg_status?.server_ready && Boolean(currentData?.ffmpeg_status?.browser_wasm_ready);
                    if (isWasmRemux) {
                        startManagedTranscodeDownload({
                            sourceUrl: dlTarget,
                            title: baseName,
                            filename: sanitizeDownloadFilename(`${baseName}_${qLabel}`, 'mp4'),
                            quality: qLabel,
                            format: 'mp4',
                            sizeBytes: activeItem.size_bytes || 0,
                            sizeFormatted: activeItem.size_formatted || '',
                            button: playerDownloadBtn,
                        });
                    } else if (dlTarget) {
                        startManagedDownload({
                            url: dlTarget,
                            title: baseName,
                            filename: sanitizeDownloadFilename(`${baseName}_${qLabel}`, activeItem.format || 'mp4'),
                            quality: qLabel,
                            format: activeItem.format || 'mp4',
                            sizeBytes: activeItem.size_bytes || 0,
                            sizeFormatted: activeItem.size_formatted || '',
                            button: playerDownloadBtn,
                        });
                    }
                },
            });
        }
        return proPlayer;
    }

    const platformCardsGrid = document.getElementById('platformCardsGrid');
    const platformDrawer = document.getElementById('platformDrawer');
    const platformDrawerTitle = document.getElementById('platformDrawerTitle');
    const platformDrawerList = document.getElementById('platformDrawerList');
    const closeDrawerBtn = document.getElementById('closeDrawerBtn');
    const recentPlayedList = document.getElementById('recentPlayedList');
    const recentDownloadedList = document.getElementById('recentDownloadedList');

    const downloadManagerModal = document.getElementById('downloadManagerModal');
    const downloadManagerHeader = document.getElementById('downloadManagerHeader');
    const downloadManagerList = document.getElementById('downloadManagerList');
    const dlmSummaryPill = document.getElementById('dlmSummaryPill');
    const dlmFooterText = document.getElementById('dlmFooterText');
    const dlmTotalSpeed = document.getElementById('dlmTotalSpeed');
    const dlmClearBtn = document.getElementById('dlmClearBtn');
    const dlmPauseAllBtn = document.getElementById('dlmPauseAllBtn');
    const dlmMinimizeBtn = document.getElementById('dlmMinimizeBtn');
    const dlmCloseBtn = document.getElementById('dlmCloseBtn');
    const dlmNotifyBtn = document.getElementById('dlmNotifyBtn');
    const dlmBgHint = document.getElementById('dlmBgHint');
    const dlBgPill = document.getElementById('dlBgPill');
    const dlBgDot = document.getElementById('dlBgDot');
    const dlBgPillText = document.getElementById('dlBgPillText');
    const dlBgPillBar = document.getElementById('dlBgPillBar');
    const dlBgPillMeta = document.getElementById('dlBgPillMeta');
    const openDownloadManagerBtn = document.getElementById('openDownloadManagerBtn');
    const topbarDlCount = document.getElementById('topbarDlCount');

    const DOWNLOAD_ICON_SVG = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>';
    const downloadJobs = new Map();
    let downloadJobSeq = 0;
    let playerDownloadMeta = null;

    const apiKeyRequired = {{ $apiKeyRequired ? 'true' : 'false' }};
    const webUiToken = @json($webUiToken ?? '');
    const requireHumanVerify = {{ $requireHumanVerify ? 'true' : 'false' }};
    const ffmpegStatus = @json($ffmpegStatus ?? ['mode' => 'unavailable', 'browser_wasm_ready' => false, 'server_ready' => false]);
    const ffmpegBaseCandidates = Array.from(new Set([
        @json(rtrim(asset('vendor/ffmpeg'), '/')),
        '/vendor/ffmpeg',
        '/public/vendor/ffmpeg',
    ]));
    let browserFfmpegPromise = null;
    let resolvedFfmpegBase = null;
    let dlmNotifyEnabled = localStorage.getItem('hoa_dl_notify') === '1';
    let humanToken = @json($humanChallenge['token'] ?? null);
    let humanPass = sessionStorage.getItem('terabox_human_pass') || null;
    let historyState = @json($activitySummary);
    let activeDrawerPlatform = null;

    let selectedPlatform = 'auto';
    let currentShareUrl = '';
    let currentDir = '/';
    let currentData = null;

    if (localStorage.getItem('terabox_landing_sb_collapsed') === '1') {
        sidebar.classList.add('collapsed');
        sbCollapseBtn.setAttribute('aria-expanded', 'false');
        sbCollapseBtn.setAttribute('title', 'Expand sidebar');
    }
    sbCollapseBtn.addEventListener('click', () => {
        sidebar.classList.toggle('collapsed');
        const c = sidebar.classList.contains('collapsed');
        sbCollapseBtn.setAttribute('aria-expanded', c ? 'false' : 'true');
        sbCollapseBtn.setAttribute('title', c ? 'Expand sidebar' : 'Collapse sidebar');
        localStorage.setItem('terabox_landing_sb_collapsed', c ? '1' : '0');
    });

    function closeMobile() {
        sidebar.classList.remove('mobile-open');
        sbBackdrop.classList.remove('open');
        mobileMenuBtn.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
    }
    mobileMenuBtn.addEventListener('click', () => {
        const isOpen = sidebar.classList.toggle('mobile-open');
        sbBackdrop.classList.toggle('open', isOpen);
        mobileMenuBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        document.body.style.overflow = isOpen ? 'hidden' : '';
    });
    sbBackdrop.addEventListener('click', closeMobile);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && sidebar.classList.contains('mobile-open')) {
            closeMobile();
        }
    });

    if (pasteUrlBtn) {
        pasteUrlBtn.addEventListener('click', async () => {
            try {
                const clip = (await navigator.clipboard.readText()).trim();
                if (clip) {
                    urlInput.value = clip;
                    urlInput.focus();
                    pasteUrlBtn.textContent = 'Pasted ✓';
                    setTimeout(() => { pasteUrlBtn.textContent = 'Paste'; }, 1400);
                    return;
                }
            } catch {
                // Clipboard permission denied on insecure context; focus input for manual paste
            }
            urlInput.focus();
        });
    }

    function setPlatform(key) {
        selectedPlatform = key;
        const targetBtn = document.querySelector(`.plat-btn[data-platform="${key}"]`);
        platButtons.forEach((b) => b.classList.toggle('active', b.dataset.platform === key));
        quickChips.forEach((c) => {
            const isSel = c.dataset.chipPlatform === key;
            c.classList.toggle('active', isSel);
            c.setAttribute('aria-selected', isSel ? 'true' : 'false');
            if (isSel && window.innerWidth <= 640 && typeof c.scrollIntoView === 'function') {
                c.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
            }
        });
        if (targetBtn) {
            urlInput.placeholder = targetBtn.dataset.placeholder || '';
            if (activePlatformBadge) {
                activePlatformBadge.textContent = 'Platform: ' + targetBtn.querySelector('.sb-label').textContent;
            }
        }
        pwdInput.style.display = (key === 'auto' || key === 'terabox') ? '' : 'none';
        updateCookieCardForPlatform(key);
        closeMobile();
    }

    function updateCookieCardForPlatform(key) {
        if (!cookieInput || !cookieInputLabel) return;
        const meta = {
            terabox: { label: 'Custom TeraBox Cookie / ndus (Optional)', ph: 'ndus=... or raw token', hint: '(→ Admin #cookies queue; stored masked, never shown publicly)' },
            facebook: { label: 'Custom Facebook Cookie (Optional)', ph: 'c_user=...; xs=...;', hint: '(→ Admin #facebook queue; stored masked, never shown publicly)' },
            xhamster: { label: 'Custom xHamster Cookie (Optional)', ph: 'age_verified=1; prs=...; uid=...', hint: '(→ Admin #xhamster queue; stored masked, never shown publicly)' },
            youtube: { label: 'Custom YouTube Cookie (Optional)', ph: 'SID=...; SAPISID=...; __Secure-1PSID=...', hint: '(→ Admin #youtube queue; stored masked, never shown publicly)' },
            instagram: { label: 'Custom Instagram Cookie (Optional)', ph: 'sessionid=...; ds_user_id=...', hint: '(→ Admin #instagram queue; stored masked, never shown publicly)' },
            twitter: { label: 'Custom X / Twitter Cookie (Optional)', ph: 'auth_token=...; ct0=...', hint: '(→ Admin #twitter queue; stored masked, never shown publicly)' },
            xnxx: { label: 'Custom XNXX Cookie (Optional)', ph: 'session=...;', hint: '(→ Admin #xnxx queue; stored masked, never shown publicly)' },
        };
        const cfg = meta[key] || meta.terabox;
        cookieInputLabel.textContent = cfg.label;
        cookieInput.placeholder = cfg.ph;
        if (cookieAdminTargetHint) cookieAdminTargetHint.textContent = cfg.hint;

        // Filter the inline cookie guide to the selected platform (show all when Auto Detect)
        const docBlocks = document.querySelectorAll('[data-cookie-doc]');
        const guideSummary = document.getElementById('cookieGuideSummary');
        const labelNames = {
            auto: 'All Platforms',
            terabox: 'TeraBox',
            youtube: 'YouTube',
            facebook: 'Facebook',
            xhamster: 'xHamster',
            xnxx: 'XNXX',
            instagram: 'Instagram',
            twitter: 'X / Twitter',
        };
        if (guideSummary) {
            guideSummary.textContent = `📖 How to get a cookie & safe example (${labelNames[key] || 'All Platforms'})`;
        }
        docBlocks.forEach((el) => {
            el.style.display = (!key || key === 'auto' || el.dataset.cookieDoc === key) ? 'flex' : 'none';
        });
    }

    function showCookieNotice(msg, type) {
        if (!cookieSubmitNotice) return;
        cookieSubmitNotice.style.display = 'block';
        cookieSubmitNotice.textContent = msg;
        if (type === 'ok') {
            cookieSubmitNotice.style.background = 'rgba(16, 185, 129, 0.14)';
            cookieSubmitNotice.style.border = '1px solid rgba(16, 185, 129, 0.45)';
            cookieSubmitNotice.style.color = '#6ee7b7';
        } else {
            cookieSubmitNotice.style.background = 'rgba(239, 68, 68, 0.14)';
            cookieSubmitNotice.style.border = '1px solid rgba(239, 68, 68, 0.45)';
            cookieSubmitNotice.style.color = '#fca5a5';
        }
    }

    if (sendCookieAdminBtn && cookieInput) {
        sendCookieAdminBtn.addEventListener('click', async () => {
            const rawCookie = cookieInput.value.trim();
            if (rawCookie.length < 8) {
                showCookieNotice('Please paste a valid cookie value first (at least 8 characters).', 'err');
                cookieInput.focus();
                return;
            }
            sendCookieAdminBtn.disabled = true;
            const prevLabel = sendCookieAdminBtn.textContent;
            sendCookieAdminBtn.textContent = 'Sending...';
            try {
                const headers = { 'Content-Type': 'application/json', 'Accept': 'application/json' };
                if (webUiToken) headers['X-HOA-Web-Token'] = webUiToken;
                const resp = await fetch('/api/cookies/submit', {
                    method: 'POST',
                    headers,
                    body: JSON.stringify({
                        platform: selectedPlatform || 'auto',
                        cookie: rawCookie,
                        url: urlInput ? urlInput.value.trim() : '',
                    }),
                });
                const json = await resp.json().catch(() => ({}));
                if (resp.ok && json.success) {
                    const msg = json.message || 'Cookie sent to Admin for verification.';
                    showCookieNotice(msg, 'ok');
                    showAlert(msg, 'success');
                } else {
                    const errMsg = json.error || json.message || `Could not submit cookie (HTTP ${resp.status}).`;
                    showCookieNotice(errMsg, 'err');
                    showAlert(errMsg, 'error');
                }
            } catch {
                showCookieNotice('Network error while sending cookie to Admin.', 'err');
            } finally {
                sendCookieAdminBtn.disabled = false;
                sendCookieAdminBtn.textContent = prevLabel;
            }
        });
    }

    platButtons.forEach((btn) => btn.addEventListener('click', () => setPlatform(btn.dataset.platform)));
    quickChips.forEach((chip) => chip.addEventListener('click', () => setPlatform(chip.dataset.chipPlatform)));

    const savedKey = localStorage.getItem('terabox_api_key');
    if (savedKey && apiKeyInput && apiKeyRequired) {
        apiKeyInput.value = savedKey;
    } else if (!apiKeyRequired) {
        localStorage.removeItem('terabox_api_key');
    }
    if (apiKeyInput) {
        apiKeyInput.addEventListener('change', () => {
            const v = apiKeyInput.value.trim();
            if (v) localStorage.setItem('terabox_api_key', v);
            else localStorage.removeItem('terabox_api_key');
        });
    }
    if (clearApiKeyBtn && apiKeyInput) {
        clearApiKeyBtn.addEventListener('click', () => {
            apiKeyInput.value = '';
            localStorage.removeItem('terabox_api_key');
        });
    }

    if (optionsToggle && optionsGrid) {
        optionsToggle.addEventListener('click', () => optionsGrid.classList.toggle('open'));
    }

    closePlayerBtn.addEventListener('click', () => {
        if (proPlayer) proPlayer.stop();
        playerWrap.classList.remove('active');
        if (playerIdleBanner) playerIdleBanner.classList.remove('hidden');
    });

    if (playerIdleBanner) {
        const launchFirstPlayable = () => {
            if (!currentData) return;
            const list = (currentData.video_qualities || []).filter((q) => q && (q.stream_url || q.hls_url));
            if (list.length > 0) {
                const first = list[0];
                playStream(
                    currentData.metadata?.title || 'Video',
                    appendCustomParams(first.hls_url || first.stream_url),
                    appendCustomParams(first.download_url || first.stream_url),
                    currentData.metadata?.thumbnail,
                    first.quality || 'original',
                    first.format || 'mp4',
                    first.size_bytes || 0,
                    first.size_formatted || ''
                );
            }
        };
        playerIdleBanner.addEventListener('click', launchFirstPlayable);
        playerIdleBanner.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                launchFirstPlayable();
            }
        });
    }

    if (copyEmbedBtn) {
        copyEmbedBtn.addEventListener('click', async () => {
            if (!activeEmbedHtml) return;
            try {
                await navigator.clipboard.writeText(activeEmbedHtml);
                copyEmbedBtn.textContent = 'Copied!';
                setTimeout(() => { copyEmbedBtn.textContent = 'Copy Iframe'; }, 1400);
            } catch {}
        });
    }

    closeDrawerBtn.addEventListener('click', () => {
        activeDrawerPlatform = null;
        platformDrawer.classList.remove('active');
        renderHistorySections(historyState);
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        currentShareUrl = urlInput.value.trim();
        currentDir = '/';
        await resolveMedia(currentShareUrl, '/');
    });

    function showAlert(message, type = 'error') {
        alertBox.className = `alert ${type}`;
        alertBox.textContent = message;
    }
    function clearAlert() {
        alertBox.className = 'alert';
        alertBox.textContent = '';
    }

    function appendCustomParams(rawUrl) {
        if (!rawUrl) return '#';
        const url = new URL(rawUrl, window.location.origin);
        const cookieVal = cookieInput ? cookieInput.value.trim() : '';
        if (cookieVal && selectedPlatform === 'terabox') {
            url.searchParams.set('cookie', cookieVal);
        }
        return url.toString();
    }

    async function trackActivity(actionType, overrides = {}) {
        if (!currentData && !overrides.source_url) return;
        const payload = {
            platform: overrides.platform || currentData?.platform || 'terabox',
            platform_label: overrides.platform_label || currentData?.platform_label || 'TeraBox',
            action_type: actionType,
            title: overrides.title || currentData?.metadata?.title || 'Untitled Video',
            source_url: overrides.source_url || currentShareUrl,
            thumbnail: overrides.thumbnail ?? currentData?.metadata?.thumbnail ?? null,
            quality: overrides.quality ?? 'original',
            format: overrides.format ?? 'mp4',
            size_formatted: overrides.size_formatted ?? currentData?.metadata?.size_formatted ?? null,
            duration_formatted: overrides.duration_formatted ?? currentData?.metadata?.duration_formatted ?? null,
        };
        try {
            const res = await fetch('/api/media/activity', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify(payload),
            });
            const json = await res.json();
            if (json.success && json.history) {
                historyState = json.history;
                renderHistorySections(historyState);
            }
        } catch {
            // Non-blocking activity log
        }
    }

    function formatBytes(bytes) {
        const value = Number(bytes);
        if (!Number.isFinite(value) || value <= 0) return '0 B';
        const units = ['B', 'KB', 'MB', 'GB', 'TB'];
        let i = 0;
        let num = value;
        while (num >= 1024 && i < units.length - 1) {
            num /= 1024;
            i += 1;
        }
        return (num >= 100 || i === 0 ? num.toFixed(0) : num.toFixed(2)) + ' ' + units[i];
    }

    function formatSpeed(bytesPerSec) {
        const value = Number(bytesPerSec);
        if (!Number.isFinite(value) || value <= 0) return '0 B/s';
        return formatBytes(value) + '/s';
    }

    function formatEta(seconds) {
        const sec = Math.ceil(Number(seconds));
        if (!Number.isFinite(sec) || sec <= 0) return 'finishing...';
        if (sec < 60) return `~${sec}s left`;
        const mins = Math.floor(sec / 60);
        const rem = sec % 60;
        if (mins < 60) return `~${mins}m ${rem}s left`;
        const hrs = Math.floor(mins / 60);
        return `~${hrs}h ${mins % 60}m left`;
    }

    function sanitizeDownloadFilename(rawName, fallbackExt = 'mp4') {
        const base = String(rawName || 'media_file').replace(/[\\/:*?"<>|\r\n]+/g, '_').trim() || 'media_file';
        if (/\.[a-z0-9]{2,5}$/i.test(base)) {
            return base;
        }
        const cleanExt = String(fallbackExt || 'mp4').replace(/[^a-z0-9]/gi, '').toLowerCase() || 'mp4';
        return `${base}.${cleanExt}`;
    }

    function extractFilenameFromDisposition(disposition) {
        if (!disposition) return null;
        const utfMatch = disposition.match(/filename\*=UTF-8''([^;\r\n]+)/i);
        if (utfMatch && utfMatch[1]) {
            try {
                return decodeURIComponent(utfMatch[1].replace(/['"]/g, '').trim());
            } catch {
                // fallback below
            }
        }
        const plainMatch = disposition.match(/filename="?([^";\r\n]+)"?/i);
        return plainMatch && plainMatch[1] ? plainMatch[1].trim() : null;
    }

    function triggerBrowserBlobDownload(blobUrl, filename) {
        const tempLink = document.createElement('a');
        tempLink.href = blobUrl;
        tempLink.download = filename;
        tempLink.style.display = 'none';
        document.body.appendChild(tempLink);
        tempLink.click();
        tempLink.remove();
    }

    function setDownloadButtonState(btn, state, percent = 0) {
        if (!btn) return;
        const labelEl = btn.querySelector('.dl-btn-label');
        const defaultText = btn.dataset.defaultLabel || 'Download';
        btn.classList.remove('is-downloading', 'is-done');
        if (state === 'downloading') {
            btn.classList.add('is-downloading');
            if (labelEl) {
                labelEl.textContent = percent > 0 ? `${Math.round(percent)}%` : 'Starting...';
            }
        } else if (state === 'done') {
            btn.classList.add('is-done');
            if (labelEl) labelEl.textContent = 'Saved ✓';
            setTimeout(() => {
                if (!btn.classList.contains('is-downloading')) {
                    btn.classList.remove('is-done');
                    if (labelEl) labelEl.textContent = defaultText;
                }
            }, 2200);
        } else {
            if (labelEl) labelEl.textContent = defaultText;
        }
    }

    function createDownloadButton(opts) {
        const btn = document.createElement('a');
        btn.className = 'btn btn-success btn-sm btn-dl';
        btn.href = opts.url || '#';
        btn.rel = 'noopener';
        const label = opts.label || 'Download';
        btn.dataset.defaultLabel = label;
        btn.innerHTML = `${DOWNLOAD_ICON_SVG}<span class="dl-btn-label"></span>`;
        btn.querySelector('.dl-btn-label').textContent = label;
        btn.addEventListener('click', (e) => {
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
                return;
            }
            e.preventDefault();
            startManagedDownload({ ...opts, button: btn });
        });
        return btn;
    }

    function clampDownloadModalPosition() {
        if (!downloadManagerModal.classList.contains('active')) return;
        if (!downloadManagerModal.style.left || !downloadManagerModal.style.top) return;
        const rect = downloadManagerModal.getBoundingClientRect();
        const maxLeft = Math.max(8, window.innerWidth - rect.width - 8);
        const maxTop = Math.max(8, window.innerHeight - rect.height - 8);
        const left = Math.min(Math.max(8, parseFloat(downloadManagerModal.style.left) || 8), maxLeft);
        const top = Math.min(Math.max(8, parseFloat(downloadManagerModal.style.top) || 8), maxTop);
        downloadManagerModal.style.left = `${left}px`;
        downloadManagerModal.style.top = `${top}px`;
    }

    (function enableDownloadModalDrag() {
        let dragging = false;
        let offsetX = 0;
        let offsetY = 0;

        function startDrag(clientX, clientY, target) {
            if (target.closest('button, a, input, select')) return;
            const rect = downloadManagerModal.getBoundingClientRect();
            downloadManagerModal.style.right = 'auto';
            downloadManagerModal.style.bottom = 'auto';
            downloadManagerModal.style.left = `${rect.left}px`;
            downloadManagerModal.style.top = `${rect.top}px`;
            offsetX = clientX - rect.left;
            offsetY = clientY - rect.top;
            dragging = true;
            downloadManagerHeader.classList.add('dragging');
        }

        function moveDrag(clientX, clientY) {
            if (!dragging) return;
            const rect = downloadManagerModal.getBoundingClientRect();
            const maxLeft = Math.max(8, window.innerWidth - rect.width - 8);
            const maxTop = Math.max(8, window.innerHeight - rect.height - 8);
            const nextLeft = Math.min(Math.max(8, clientX - offsetX), maxLeft);
            const nextTop = Math.min(Math.max(8, clientY - offsetY), maxTop);
            downloadManagerModal.style.left = `${nextLeft}px`;
            downloadManagerModal.style.top = `${nextTop}px`;
        }

        function endDrag() {
            if (!dragging) return;
            dragging = false;
            downloadManagerHeader.classList.remove('dragging');
            try {
                if (downloadManagerModal.style.left && downloadManagerModal.style.top) {
                    localStorage.setItem('hoa_dlm_pos', JSON.stringify({
                        left: downloadManagerModal.style.left,
                        top: downloadManagerModal.style.top,
                    }));
                }
            } catch {}
        }

        try {
            const savedPos = JSON.parse(localStorage.getItem('hoa_dlm_pos') || 'null');
            if (savedPos && savedPos.left && savedPos.top) {
                downloadManagerModal.style.right = 'auto';
                downloadManagerModal.style.bottom = 'auto';
                downloadManagerModal.style.left = savedPos.left;
                downloadManagerModal.style.top = savedPos.top;
            }
        } catch {}

        downloadManagerHeader.addEventListener('mousedown', (e) => {
            if (e.button !== 0) return;
            startDrag(e.clientX, e.clientY, e.target);
        });
        document.addEventListener('mousemove', (e) => moveDrag(e.clientX, e.clientY));
        document.addEventListener('mouseup', endDrag);

        downloadManagerHeader.addEventListener('touchstart', (e) => {
            const touch = e.touches[0];
            if (!touch) return;
            startDrag(touch.clientX, touch.clientY, e.target);
        }, { passive: true });
        document.addEventListener('touchmove', (e) => {
            if (!dragging) return;
            const touch = e.touches[0];
            if (touch) moveDrag(touch.clientX, touch.clientY);
        }, { passive: true });
        document.addEventListener('touchend', endDrag);
        window.addEventListener('resize', clampDownloadModalPosition);
    })();

    function updateNotifyBtnUi() {
        if (!dlmNotifyBtn) return;
        const supported = typeof Notification !== 'undefined';
        if (!supported) {
            dlmNotifyBtn.style.display = 'none';
            return;
        }
        const active = dlmNotifyEnabled && Notification.permission === 'granted';
        dlmNotifyBtn.textContent = active ? 'Alerts On' : 'Bell';
        dlmNotifyBtn.style.borderColor = active ? 'rgba(52, 211, 153, 0.5)' : '';
        dlmNotifyBtn.style.color = active ? '#6ee7b7' : '';
    }

    function maybeNotifyBackgroundComplete(title, body) {
        if (!dlmNotifyEnabled || !document.hidden) return;
        if (typeof Notification === 'undefined' || Notification.permission !== 'granted') return;
        try {
            new Notification(title, { body });
        } catch {}
    }

    window.addEventListener('beforeunload', (e) => {
        let hasActiveOrPaused = false;
        for (const job of downloadJobs.values()) {
            if (job.status === 'downloading' || (job.status === 'paused' && (job.receivedBytes || 0) > 0)) {
                hasActiveOrPaused = true;
                break;
            }
        }
        if (hasActiveOrPaused) {
            e.preventDefault();
            e.returnValue = 'Downloads or FFmpeg conversions are still active or paused in the background.';
            return e.returnValue;
        }
    });

    function refreshDownloadManagerSummary() {
        let activeCount = 0;
        let pausedCount = 0;
        let convertingCount = 0;
        let doneCount = 0;
        let errorCount = 0;
        let totalSpeed = 0;
        let pctSum = 0;
        for (const job of downloadJobs.values()) {
            if (job.status === 'downloading') {
                activeCount += 1;
                totalSpeed += job.speedBps || 0;
                pctSum += Math.max(0, Math.min(100, Number(job.progressPct) || 0));
                if (job.stage === 'converting' || job.stage === 'loading_ffmpeg') {
                    convertingCount += 1;
                }
            } else if (job.status === 'paused') {
                pausedCount += 1;
            } else if (job.status === 'done') {
                doneCount += 1;
            } else if (job.status === 'error') {
                errorCount += 1;
            }
        }
        const totalJobs = downloadJobs.size;
        if (totalSpeed > 0 && window.hoaNetMeter) {
            window.hoaNetMeter.reportSpeed(totalSpeed, activeCount > 1 ? `${activeCount} Downloads` : 'Live DL');
        }
        const avgPct = activeCount > 0 ? Math.round(pctSum / activeCount) : (doneCount > 0 ? 100 : 0);

        if (dlmPauseAllBtn) {
            const hasPausable = Array.from(downloadJobs.values()).some((j) => j.status === 'downloading' && j.canPause !== false && typeof j.pause === 'function');
            const hasResumable = Array.from(downloadJobs.values()).some((j) => j.status === 'paused' && typeof j.resume === 'function');
            if (hasPausable) {
                dlmPauseAllBtn.style.display = 'inline-flex';
                dlmPauseAllBtn.textContent = 'Pause All';
            } else if (hasResumable) {
                dlmPauseAllBtn.style.display = 'inline-flex';
                dlmPauseAllBtn.textContent = 'Resume All';
            } else {
                dlmPauseAllBtn.style.display = 'none';
            }
        }

        const pillParts = [];
        if (activeCount > 0) pillParts.push(convertingCount > 0 ? `${activeCount} active (${convertingCount} FFmpeg)` : `${activeCount} active`);
        if (pausedCount > 0) pillParts.push(`${pausedCount} paused`);
        dlmSummaryPill.textContent = pillParts.length > 0 ? pillParts.join(' • ') : `${doneCount} done`;
        dlmTotalSpeed.textContent = activeCount > 0
            ? (totalSpeed > 0 ? formatSpeed(totalSpeed) : (convertingCount > 0 ? 'WASM CPU' : 'Connecting...'))
            : (pausedCount > 0 ? 'Paused' : 'Idle');
        dlmFooterText.textContent = totalJobs > 0
            ? `${totalJobs} ${totalJobs === 1 ? 'task' : 'tasks'} • Multi-download ready`
            : 'Drag header to move window';
        if (dlmBgHint) {
            dlmBgHint.textContent = activeCount > 0 ? `${avgPct}% overall` : (pausedCount > 0 ? `${pausedCount} paused` : 'Idle');
        }

        if (totalJobs > 0) {
            openDownloadManagerBtn.style.display = 'inline-flex';
            topbarDlCount.textContent = activeCount > 0
                ? `${activeCount} active • ${avgPct}%`
                : (pausedCount > 0 ? `${pausedCount} paused` : String(totalJobs));
            const modalHidden = !downloadManagerModal.classList.contains('active');
            dlBgPill.classList.toggle('active', modalHidden);
            dlBgDot.className = 'dl-bg-dot ' + (activeCount > 0 ? 'working' : (pausedCount > 0 ? 'working' : (errorCount > 0 && doneCount === 0 ? 'error' : 'done')));
            dlBgPillText.textContent = activeCount > 0
                ? (convertingCount > 0 ? `Converting ${avgPct}%` : `${activeCount} running • ${avgPct}%`)
                : (pausedCount > 0 ? `${pausedCount} paused` : `${doneCount} done`);
            dlBgPillBar.style.width = `${avgPct}%`;
            dlBgPillMeta.textContent = activeCount > 0
                ? (totalSpeed > 0 ? formatSpeed(totalSpeed) : 'FFmpeg')
                : (pausedCount > 0 ? 'Resume' : 'Open');
        } else {
            openDownloadManagerBtn.style.display = 'none';
            dlBgPill.classList.remove('active');
            downloadManagerModal.classList.remove('active');
        }
    }

    function openDownloadManager(expand = true) {
        downloadManagerModal.classList.add('active');
        dlBgPill.classList.remove('active');
        if (expand) {
            downloadManagerModal.classList.remove('minimized');
            dlmMinimizeBtn.textContent = '_';
        }
        clampDownloadModalPosition();
    }

    updateNotifyBtnUi();
    if (dlmNotifyBtn) {
        dlmNotifyBtn.addEventListener('click', async () => {
            if (typeof Notification === 'undefined') return;
            if (Notification.permission === 'granted') {
                dlmNotifyEnabled = !dlmNotifyEnabled;
                localStorage.setItem('hoa_dl_notify', dlmNotifyEnabled ? '1' : '0');
                updateNotifyBtnUi();
                return;
            }
            const perm = await Notification.requestPermission();
            dlmNotifyEnabled = perm === 'granted';
            localStorage.setItem('hoa_dl_notify', dlmNotifyEnabled ? '1' : '0');
            updateNotifyBtnUi();
        });
    }
    dlBgPill.addEventListener('click', () => openDownloadManager(true));
    openDownloadManagerBtn.addEventListener('click', () => openDownloadManager(true));
    dlmMinimizeBtn.addEventListener('click', () => {
        const min = downloadManagerModal.classList.toggle('minimized');
        dlmMinimizeBtn.textContent = min ? '□' : '_';
        clampDownloadModalPosition();
    });
    dlmCloseBtn.addEventListener('click', () => {
        // Hide popup ONLY — active downloads & FFmpeg conversions continue in the background.
        downloadManagerModal.classList.remove('active');
        refreshDownloadManagerSummary();
    });
    if (dlmPauseAllBtn) {
        dlmPauseAllBtn.addEventListener('click', () => {
            const pausable = Array.from(downloadJobs.values()).filter((j) => j.status === 'downloading' && j.canPause !== false && typeof j.pause === 'function');
            if (pausable.length > 0) {
                pausable.forEach((j) => j.pause());
            } else {
                Array.from(downloadJobs.values())
                    .filter((j) => j.status === 'paused' && typeof j.resume === 'function')
                    .forEach((j) => j.resume());
            }
            refreshDownloadManagerSummary();
        });
    }
    dlmClearBtn.addEventListener('click', () => {
        for (const [id, job] of downloadJobs.entries()) {
            if (job.status !== 'downloading' && job.status !== 'paused') {
                if (job.blobUrl) URL.revokeObjectURL(job.blobUrl);
                job.el.remove();
                downloadJobs.delete(id);
            }
        }
        refreshDownloadManagerSummary();
    });

    // Header user-chip dropdown toggle
    const hoaUserMenu = document.getElementById('hoaUserMenu');
    const hoaUserChipBtn = document.getElementById('hoaUserChipBtn');
    const hoaPagesMenu = document.getElementById('hoaPagesMenu');
    const hoaPagesMenuBtn = document.getElementById('hoaPagesMenuBtn');

    const closeUserMenu = () => {
        if (!hoaUserMenu || !hoaUserChipBtn) return;
        hoaUserMenu.classList.remove('open');
        hoaUserChipBtn.setAttribute('aria-expanded', 'false');
    };
    const closePagesMenu = () => {
        if (!hoaPagesMenu || !hoaPagesMenuBtn) return;
        hoaPagesMenu.classList.remove('open');
        hoaPagesMenuBtn.setAttribute('aria-expanded', 'false');
    };

    if (hoaUserMenu && hoaUserChipBtn) {
        hoaUserChipBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            closePagesMenu();
            const isOpen = hoaUserMenu.classList.toggle('open');
            hoaUserChipBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }
    if (hoaPagesMenu && hoaPagesMenuBtn) {
        hoaPagesMenuBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            closeUserMenu();
            const isOpen = hoaPagesMenu.classList.toggle('open');
            hoaPagesMenuBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }
    document.addEventListener('click', (e) => {
        if (hoaUserMenu && !hoaUserMenu.contains(e.target)) closeUserMenu();
        if (hoaPagesMenu && !hoaPagesMenu.contains(e.target)) closePagesMenu();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeUserMenu();
            closePagesMenu();
        }
    });

    // Collapsible API Key & Custom Cookie Options card
    const apiOptionsCard = document.getElementById('apiOptionsCard');
    const apiOptionsToggle = document.getElementById('apiOptionsToggle');
    if (apiOptionsCard && apiOptionsToggle) {
        const storageKey = 'hoa_api_options_expanded';
        const isRequired = apiOptionsCard.dataset.apiRequired === '1';
        const savedState = (() => {
            try { return localStorage.getItem(storageKey); } catch { return null; }
        })();

        const setApiOptionsExpanded = (expanded) => {
            apiOptionsCard.classList.toggle('is-collapsed', !expanded);
            apiOptionsToggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        };

        // Default: collapsed on mobile (<= 900px) unless required or user explicitly expanded
        const initialExpanded = isRequired
            ? true
            : (savedState !== null ? savedState === '1' : window.innerWidth > 900);
        setApiOptionsExpanded(initialExpanded);

        apiOptionsToggle.addEventListener('click', () => {
            const nextExpanded = apiOptionsCard.classList.contains('is-collapsed');
            setApiOptionsExpanded(nextExpanded);
            try { localStorage.setItem(storageKey, nextExpanded ? '1' : '0'); } catch {}
        });
    }

