{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
    // ------------------------------------------------------------------------
    // Smart Resolve Notification System (Inline below progress + Floating toast)
    // Classifies real success, partial/limitation, and upstream error outcomes.
    // ------------------------------------------------------------------------
    const resolveNoticeBox = document.getElementById('resolveNoticeBox');
    const hoaToastStack = document.getElementById('hoaToastStack');
    let resolveNoticeTimer = null;
    let resolveNoticePausedAt = 0;
    let resolveNoticeRemaining = 0;

    const NOTICE_ICONS = {
        ok: '✓',
        warn: '!',
        err: '✕',
        info: 'i',
    };

    function createNoticeContent(type, title, message, chips = []) {
        const icon = document.createElement('span');
        icon.className = 'hoa-rn-icon';
        icon.setAttribute('aria-hidden', 'true');
        icon.textContent = NOTICE_ICONS[type] || 'i';

        const body = document.createElement('div');
        body.className = 'hoa-rn-body';

        const titleEl = document.createElement('div');
        titleEl.className = 'hoa-rn-title';
        titleEl.textContent = title;
        body.appendChild(titleEl);

        if (message) {
            const msgEl = document.createElement('div');
            msgEl.className = 'hoa-rn-msg';
            msgEl.textContent = message;
            body.appendChild(msgEl);
        }

        const validChips = (chips || []).filter(Boolean);
        if (validChips.length) {
            const chipsWrap = document.createElement('div');
            chipsWrap.className = 'hoa-rn-chips';
            for (const c of validChips) {
                const chip = document.createElement('span');
                chip.className = 'hoa-rn-chip';
                chip.textContent = String(c);
                chipsWrap.appendChild(chip);
            }
            body.appendChild(chipsWrap);
        }

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'hoa-rn-close';
        closeBtn.setAttribute('aria-label', 'Dismiss notification');
        closeBtn.textContent = '×';

        return { icon, body, closeBtn };
    }

    function hideResolveNotice() {
        if (resolveNoticeTimer) {
            clearTimeout(resolveNoticeTimer);
            resolveNoticeTimer = null;
        }
        if (resolveNoticeBox) {
            resolveNoticeBox.hidden = true;
            resolveNoticeBox.innerHTML = '';
        }
    }

    function showInlineResolveNotice({ type = 'info', title = '', message = '', chips = [], durationMs = 7000 }) {
        if (!resolveNoticeBox) return;
        if (resolveNoticeTimer) {
            clearTimeout(resolveNoticeTimer);
            resolveNoticeTimer = null;
        }
        resolveNoticeBox.className = `hoa-resolve-notice ${type}`;
        resolveNoticeBox.innerHTML = '';

        const { icon, body, closeBtn } = createNoticeContent(type, title, message, chips);
        closeBtn.onclick = hideResolveNotice;
        resolveNoticeBox.append(icon, body, closeBtn);

        if (durationMs > 0) {
            const bar = document.createElement('div');
            bar.className = 'hoa-rn-timer';
            bar.style.animationDuration = `${durationMs}ms`;
            resolveNoticeBox.appendChild(bar);
            resolveNoticeRemaining = durationMs;
            resolveNoticePausedAt = Date.now();
            resolveNoticeTimer = setTimeout(hideResolveNotice, durationMs);
            resolveNoticeBox.onmouseenter = () => {
                if (resolveNoticeTimer) {
                    clearTimeout(resolveNoticeTimer);
                    resolveNoticeTimer = null;
                    resolveNoticeRemaining = Math.max(800, resolveNoticeRemaining - (Date.now() - resolveNoticePausedAt));
                }
            };
            resolveNoticeBox.onmouseleave = () => {
                if (!resolveNoticeBox.hidden && !resolveNoticeTimer && resolveNoticeRemaining > 0) {
                    resolveNoticePausedAt = Date.now();
                    resolveNoticeTimer = setTimeout(hideResolveNotice, resolveNoticeRemaining);
                }
            };
        }
        resolveNoticeBox.hidden = false;
    }

    function pushHoaToast({ type = 'info', title = '', message = '', chips = [], durationMs = 7000 }) {
        if (!hoaToastStack) return;
        while (hoaToastStack.children.length >= 3) {
            hoaToastStack.firstElementChild?.remove();
        }
        const toast = document.createElement('div');
        toast.className = `hoa-toast ${type}`;
        const { icon, body, closeBtn } = createNoticeContent(type, title, message, chips);
        toast.append(icon, body, closeBtn);

        let timer = null;
        let remaining = durationMs;
        let startedAt = Date.now();
        let closed = false;

        const dismiss = () => {
            if (closed) return;
            closed = true;
            if (timer) clearTimeout(timer);
            toast.classList.add('leaving');
            setTimeout(() => toast.remove(), 220);
        };
        closeBtn.onclick = dismiss;

        if (durationMs > 0) {
            const bar = document.createElement('div');
            bar.className = 'hoa-rn-timer';
            bar.style.animationDuration = `${durationMs}ms`;
            toast.appendChild(bar);
            timer = setTimeout(dismiss, durationMs);
            toast.onmouseenter = () => {
                if (timer) {
                    clearTimeout(timer);
                    timer = null;
                    remaining = Math.max(800, remaining - (Date.now() - startedAt));
                }
            };
            toast.onmouseleave = () => {
                if (!closed && !timer && remaining > 0) {
                    startedAt = Date.now();
                    timer = setTimeout(dismiss, remaining);
                }
            };
        }
        hoaToastStack.appendChild(toast);
    }

    function dispatchSmartNotification(payload) {
        showInlineResolveNotice(payload);
        pushHoaToast(payload);
    }

    function classifyResolveOutcome(data, elapsedSec = 0) {
        const platLabel = data.platform_label || String(data.platform || 'Media').toUpperCase();
        const videos = Array.isArray(data.video_qualities) ? data.video_qualities : [];
        const audios = Array.isArray(data.audio_formats) ? data.audio_formats : [];
        const files = Array.isArray(data.files) ? data.files : [];
        const hasDirs = files.some((f) => f && f.is_dir);
        const playableVideos = videos.filter((v) => v && (v.download_url || v.stream_url || v.hls_url));
        const usableAudios = audios.filter((a) => a && (a.download_url || a.source_download_url || a.available));
        const nonHlsMp4 = playableVideos.filter((v) => !isHlsQuality(v) && String(v.format || 'mp4').toLowerCase() === 'mp4');
        const hlsOnlyCount = playableVideos.length > 0 && nonHlsMp4.length === 0 && playableVideos.every((v) => isHlsQuality(v));
        const hasAudioInsideVideo = playableVideos.some((v) => v.has_audio !== false);
        const missingLinks = videos.length - playableVideos.length;
        const speedChip = elapsedSec > 0 ? `${elapsedSec.toFixed(1)}s` : '';

        if (data.platform === 'terabox' && playableVideos.length === 0 && hasDirs) {
            return {
                type: 'info',
                title: 'Folder opened — choose a video inside',
                message: 'This TeraBox share link points to a folder. Open any subfolder in Files & Folders (Col 3) to load playable videos & qualities.',
                chips: [platLabel, `${files.length} item(s)`, speedChip],
                durationMs: 9000,
            };
        }

        if (playableVideos.length === 0 && usableAudios.length === 0) {
            return {
                type: 'err',
                title: 'No downloadable video or audio found',
                message: data.note || `${platLabel} did not expose any playable video or audio URL for this link. The media may be private, removed, or blocked.`,
                chips: [platLabel, '0 streams', speedChip],
                durationMs: 12000,
            };
        }

        if (playableVideos.length === 0 && usableAudios.length > 0) {
            return {
                type: 'warn',
                title: 'Audio only — no video stream found',
                message: `Loaded ${usableAudios.length} audio format(s), but ${platLabel} did not return a playable video track.`,
                chips: [platLabel, 'No Video', `${usableAudios.length} Audio`, speedChip],
                durationMs: 10000,
            };
        }

        const limitations = [];
        if (usableAudios.length === 0 && !hasAudioInsideVideo) limitations.push('No audio track detected');
        if (hlsOnlyCount) limitations.push('No direct MP4 (HLS streams auto-mux to MP4)');
        if (missingLinks > 0) limitations.push(`${missingLinks} quality link(s) unavailable`);
        if (data.note) limitations.push(String(data.note));

        if (limitations.length > 0) {
            const tags = [platLabel, `${playableVideos.length} Video`];
            if (usableAudios.length === 0 && !hasAudioInsideVideo) tags.push('No Audio');
            else if (usableAudios.length > 0) tags.push(`${usableAudios.length} Audio`);
            if (hlsOnlyCount) tags.push('Not Direct MP4');
            if (speedChip) tags.push(speedChip);
            return {
                type: 'warn',
                title: 'Video fetched with limitations',
                message: limitations.join(' • '),
                chips: tags,
                durationMs: 10000,
            };
        }

        return {
            type: 'ok',
            title: 'Video fetched successfully',
            message: `Ready to play and download — ${playableVideos.length} quality option(s) and ${usableAudios.length} audio format(s) loaded from ${platLabel}.`,
            chips: [platLabel, `${playableVideos.length} MP4`, `${usableAudios.length} Audio`, speedChip],
            durationMs: 6500,
        };
    }

    function classifyResolveError(err, elapsedSec = 0) {
        const msg = String(err?.message || 'Unable to resolve URL.');
        const lower = msg.toLowerCase();
        const code = String(err?.errorCode || '').toLowerCase();
        const status = Number(err?.status || 0);
        const speedChip = elapsedSec > 0 ? `${elapsedSec.toFixed(1)}s` : '';
        const statusChip = status > 0 ? `HTTP ${status}` : '';

        if (code === 'human_verification_required' || lower.includes('human verification')) {
            return {
                type: 'warn',
                title: 'Human verification required',
                message: msg,
                chips: ['Verification', statusChip || 'HTTP 403'],
                durationMs: 10000,
            };
        }
        if (status === 401 || code === 'unauthorized' || lower.includes('api key required') || lower.includes('invalid api key')) {
            return {
                type: 'err',
                title: 'API key required or invalid',
                message: msg,
                chips: ['Auth', statusChip || 'HTTP 401'],
                durationMs: 11000,
            };
        }
        if (status === 404 || code === 'not_found' || /not found|deleted|removed|expired|does not exist/.test(lower)) {
            return {
                type: 'err',
                title: 'Video not found or expired',
                message: msg,
                chips: ['Not Found', statusChip, speedChip],
                durationMs: 11000,
            };
        }
        if (status === 451 || code === 'upstream_geo_blocked' || /451|geo[- ]?block|not available in your country|online safety act/.test(lower)) {
            return {
                type: 'err',
                title: 'Blocked by region / server IP (HTTP 451)',
                message: msg,
                chips: ['Geo-Blocked', 'HTTP 451', speedChip],
                durationMs: 13000,
            };
        }
        if (status === 429 || code === 'upstream_blocked' || /captcha|login_required|sign in to confirm|bot|cloudflare|too many requests|rate limit|access denied|blocked|403|410/.test(lower)) {
            return {
                type: 'err',
                title: 'Server blocked by upstream platform',
                message: msg,
                chips: ['Server Blocked', statusChip, speedChip],
                durationMs: 12000,
            };
        }
        if (code.endsWith('_disabled') || (status === 503 && lower.includes('disabled'))) {
            return {
                type: 'warn',
                title: 'Platform disabled by administrator',
                message: msg,
                chips: ['Disabled', 'HTTP 503'],
                durationMs: 10000,
            };
        }
        if (status === 400 || status === 422 || code === 'invalid_url' || code === 'missing_parameter' || /unsupported .* host|invalid .* url/.test(lower)) {
            return {
                type: 'err',
                title: 'Invalid or unsupported link',
                message: msg,
                chips: ['Invalid URL', statusChip],
                durationMs: 9000,
            };
        }
        if (!navigator.onLine || /failed to fetch|networkerror|timeout|could not resolve host|502|503|504|unavailable/.test(lower)) {
            return {
                type: 'err',
                title: !navigator.onLine ? 'No internet connection' : 'Upstream network or timeout error',
                message: !navigator.onLine ? 'Your device appears to be offline. Reconnect and try resolving again.' : msg,
                chips: ['Network', statusChip, speedChip],
                durationMs: 11000,
            };
        }
        return {
            type: 'err',
            title: 'Could not fetch video',
            message: msg,
            chips: [statusChip, speedChip],
            durationMs: 11000,
        };
    }
