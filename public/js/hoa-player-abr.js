/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

/**
 * ============================================================================
 * HOA Pro Player — Smart Adaptive Bitrate (ABR) & Real Loading Progress Engine
 * ============================================================================
 * Purpose:
 *   - Classifies initial network quality (slow -> 240p, fair -> 360p, good -> 480p/720p, fast -> 720p/1080p)
 *   - Tracks real throughput (EMA) from HLS fragment timings, Net Speed Meter, & buffer growth
 *   - Upgrades/downgrades quality smoothly with hysteresis & cooldown when Auto mode is active
 *   - Computes real numeric loading percentage (0%-100%) for buffering/seeking overlays
 *
 * Related Files:
 *   - public/js/hoa-player.js
 *   - public/css/hoa-player.css
 * ============================================================================
 */
(() => {
    const LAST_BPS_KEY = 'hoa_vp_last_bps';

    // Estimated minimum sustained bitrate thresholds (bits/sec) per height tier
    const HEIGHT_BPS_DEFAULTS = [
        [240, 350000],
        [360, 750000],
        [480, 1300000],
        [720, 2600000],
        [1080, 5000000],
        [1440, 9000000],
        [2160, 16000000],
    ];

    function parseQualityHeight(item) {
        if (Number(item?.height) > 0) return Number(item.height);
        const text = `${item?.quality || ''} ${item?.label || ''}`;
        if (/\b8k\b/i.test(text)) return 4320;
        if (/\b4k\b/i.test(text)) return 2160;
        if (/\b2k\b/i.test(text)) return 1440;
        const m = text.match(/(\d{3,4})p/i);
        if (m) return Number(m[1]);
        if (/\blow\b/i.test(text)) return 360;
        if (/\bhigh\b|\bhd\b/i.test(text)) return 720;
        if (/\boriginal\b/i.test(text)) return 1080;
        return 720;
    }

    function estimateQualityBps(item) {
        const bw = Number(item?.bandwidth || 0);
        if (bw > 50000) return bw;
        const kbps = Number(item?.bitrate_kbps || 0);
        if (kbps > 50) return kbps * 1000;
        const h = parseQualityHeight(item);
        for (const [tier, bps] of HEIGHT_BPS_DEFAULTS) {
            if (h <= tier) return bps;
        }
        return 8000000;
    }

    function readSavedBps() {
        try {
            const raw = Number(localStorage.getItem(LAST_BPS_KEY) || 0);
            if (Number.isFinite(raw) && raw > 50000 && raw < 500000000) {
                return raw;
            }
        } catch {}
        return 0;
    }

    function saveLastBps(bps) {
        if (!Number.isFinite(bps) || bps < 50000) return;
        try {
            localStorage.setItem(LAST_BPS_KEY, String(Math.round(bps)));
        } catch {}
    }

    function classifyBps(bps) {
        if (bps <= 0) return 'unknown';
        if (bps < 800000) return 'slow';
        if (bps < 1800000) return 'fair';
        if (bps < 4200000) return 'good';
        return 'fast';
    }

    function formatSpeedBps(bps) {
        if (!Number.isFinite(bps) || bps <= 0) return '';
        const mbps = bps / 1000000;
        if (mbps >= 1) return `${mbps.toFixed(mbps >= 10 ? 0 : 1)} Mbps`;
        return `${Math.round(bps / 1000)} Kbps`;
    }

    /**
     * Inspect Network Information API, optional built-in Net Speed Meter, and last EMA speed.
     *
     * @returns {{ tier: 'slow'|'fair'|'good'|'fast'|'unknown', bps: number, saveData: boolean, isSlow: boolean }}
     */
    function detectNetworkProfile(measuredBps = 0) {
        const conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
        const saveData = Boolean(conn?.saveData);
        const eff = String(conn?.effectiveType || '').toLowerCase();

        let bps = measuredBps > 50000 ? measuredBps : 0;

        // Borrow live reading from built-in Net Speed Meter if available (bytes/sec -> bits/sec)
        if (bps <= 0 && window.hoaNetMeter && typeof window.hoaNetMeter.getLatestBps === 'function') {
            const meterBytesPerSec = Number(window.hoaNetMeter.getLatestBps() || 0);
            if (meterBytesPerSec > 10000) {
                bps = meterBytesPerSec * 8;
            }
        }

        if (bps <= 0) {
            bps = readSavedBps();
        }

        if (bps <= 0 && typeof conn?.downlink === 'number' && conn.downlink > 0) {
            bps = conn.downlink * 1000000;
        }

        const isConnSlow = saveData || eff === 'slow-2g' || eff === '2g' || eff === '3g';
        let tier = classifyBps(bps);
        if (isConnSlow && (tier === 'unknown' || tier === 'good' || tier === 'fast')) {
            tier = 'slow';
            if (bps <= 0 || bps > 750000) bps = 450000;
        }

        return {
            tier,
            bps,
            saveData,
            isSlow: saveData || tier === 'slow' || isConnSlow,
        };
    }

    /**
     * Choose the best Auto starting quality index from discrete quality options.
     * Slow/low network -> strictly picks 240p (or lowest available).
     * Good/fast network -> scales up to 480p / 720p / 1080p based on measured speed.
     */
    function pickAutoIndex(qualities, profile, prefersHls = true) {
        if (!Array.isArray(qualities) || qualities.length === 0) return 0;

        // Prefer adaptive HLS playlist when available — hls.js handles seamless segment-level ABR
        if (prefersHls) {
            const hlsIdx = qualities.findIndex((q) => {
                const u = String(q?.hls_url || q?.stream_url || '');
                const fmt = String(q?.format || '').toLowerCase();
                const st = String(q?.source_type || '').toLowerCase();
                return fmt === 'm3u8' || st.includes('hls') || /\/api\/(?:xhamster\/|xnxx\/)?hls\b|\.m3u8(?:$|\?)/i.test(u);
            });
            if (hlsIdx !== -1 && (profile.isSlow || profile.tier === 'fair')) {
                return hlsIdx;
            }
        }

        const ranked = qualities
            .map((item, idx) => ({ idx, height: parseQualityHeight(item), bps: estimateQualityBps(item) }))
            .sort((a, b) => a.height - b.height);

        if (profile.isSlow || profile.tier === 'slow') {
            // Target 240p strictly when present; else lowest available height
            const exact240 = ranked.find((r) => r.height <= 260);
            return exact240 ? exact240.idx : ranked[0].idx;
        }

        let targetHeight = 480;
        if (profile.tier === 'fair') targetHeight = 360;
        else if (profile.tier === 'good') targetHeight = 720;
        else if (profile.tier === 'fast') targetHeight = 1080;
        else targetHeight = 360; // Unknown speed: start conservatively for fast first frame, then auto-upgrade

        let chosen = ranked[0];
        for (const r of ranked) {
            if (r.height <= targetHeight) chosen = r;
        }
        return chosen.idx;
    }

    /**
     * Pick initial hls.js startLevel index: 240p / lowest on slow networks, balanced on others.
     */
    function findHlsStartLevel(levels, profile) {
        if (!Array.isArray(levels) || levels.length === 0) return -1;
        const ranked = levels
            .map((lvl, idx) => ({ idx, height: Number(lvl?.height || 0) || 480, bps: Number(lvl?.bitrate || 0) || 500000 }))
            .sort((a, b) => a.height - b.height);

        if (profile.isSlow || profile.tier === 'slow') {
            const p240 = ranked.find((r) => r.height <= 260);
            return p240 ? p240.idx : ranked[0].idx;
        }
        if (profile.tier === 'fair' || profile.tier === 'unknown') {
            const p360 = ranked.find((r) => r.height >= 320 && r.height <= 420);
            return p360 ? p360.idx : ranked[0].idx;
        }
        if (profile.tier === 'good') {
            let best = ranked[0];
            for (const r of ranked) {
                if (r.height <= 720) best = r;
            }
            return best.idx;
        }
        let best = ranked[0];
        for (const r of ranked) {
            if (r.height <= 1080) best = r;
        }
        return best.idx;
    }

    /**
     * Evaluate whether Auto mode should upgrade or downgrade discrete stream quality.
     * Uses hysteresis + cooldown to prevent rapid quality flickering.
     */
    function evaluateSwitch({
        qualities,
        activeIndex,
        measuredBps,
        bufferedAhead,
        recentStalls,
        elapsedSinceSwitchMs,
    }) {
        if (!Array.isArray(qualities) || qualities.length <= 1) return null;
        if (!Number.isFinite(measuredBps) || measuredBps <= 0) return null;

        const current = qualities[activeIndex];
        if (!current) return null;
        const currentH = parseQualityHeight(current);

        // Sort distinct heights ascending
        const sorted = qualities
            .map((item, idx) => ({ idx, height: parseQualityHeight(item), bps: estimateQualityBps(item) }))
            .sort((a, b) => a.height - b.height);

        // Immediate downgrade on stalls or starved buffer + weak throughput
        if (elapsedSinceSwitchMs >= 6000 && (recentStalls >= 2 || (bufferedAhead < 2.2 && measuredBps < estimateQualityBps(current) * 0.9))) {
            let lower = null;
            for (const r of sorted) {
                if (r.height < currentH) lower = r;
            }
            if (lower && lower.idx !== activeIndex) {
                return { direction: 'down', index: lower.idx, height: lower.height };
            }
        }

        // Smooth upgrade when buffer is healthy, zero stalls, and speed has 1.45x headroom
        if (elapsedSinceSwitchMs >= 13000 && recentStalls === 0 && bufferedAhead >= 7) {
            const nextHigher = sorted.find((r) => r.height > currentH);
            if (nextHigher && measuredBps >= nextHigher.bps * 1.45) {
                return { direction: 'up', index: nextHigher.idx, height: nextHigher.height };
            }
        }

        return null;
    }

    /**
     * Compute real numeric loading percentage (0..100) from active buffer range,
     * HTMLMediaElement readyState, and optional active HLS fragment download ratio.
     */
    function computeLoadProgress(video, fragRatio = -1, targetCushionSec = 4) {
        if (!video) return 0;
        const t = Number(video.currentTime || 0);
        let aheadSec = 0;
        for (let i = 0; i < video.buffered.length; i++) {
            const s = video.buffered.start(i);
            const e = video.buffered.end(i);
            if (s <= t + 0.35 && e >= t) {
                aheadSec = Math.max(0, e - t);
                break;
            }
        }

        const bufPct = Math.min(1, aheadSec / Math.max(1.5, targetCushionSec));
        const rsPct = video.readyState >= 4 ? 1 : (video.readyState === 3 ? 0.88 : (video.readyState === 2 ? 0.62 : (video.readyState === 1 ? 0.28 : 0.08)));

        let combined = Math.max(bufPct * 0.92, rsPct * 0.85);
        if (fragRatio >= 0 && fragRatio <= 1) {
            combined = Math.max(combined, 0.14 + fragRatio * 0.82);
        }
        return Math.max(1, Math.min(99, Math.round(combined * 100)));
    }

    /**
     * Build, configure, and attach an hls.js instance tuned for fast startup,
     * slow-network 240p auto-start, dynamic speed-based upgrading, real % progress,
     * and exponential-backoff error recovery.
     */
    function attachHls(player, HlsLib, srcUrl, prevTime, finalizeSeekPlay) {
        const profile = detectNetworkProfile(player.measuredBps);
        const initEst = profile.isSlow ? 220000 : (profile.tier === 'fair' ? 500000 : (profile.tier === 'good' ? 1800000 : 800000));
        player.hlsRetryCount = 0;

        const hls = new HlsLib({
            enableWorker: true,
            autoStartLoad: false,
            lowLatencyMode: false,
            startLevel: -1,
            startFragPrefetch: true,
            abrEwmaDefaultEstimate: initEst,
            abrEwmaFastVoD: 2.0,
            abrEwmaSlowVoD: 5.0,
            abrBandWidthFactor: 0.72,
            abrBandWidthUpFactor: 0.65,
            maxBufferLength: 30,
            maxMaxBufferLength: 90,
            maxBufferSize: 60 * 1000 * 1000,
            backBufferLength: 30,
            maxBufferHole: 0.5,
            manifestLoadingMaxRetry: 4,
            fragLoadingTimeOut: 25000,
            fragLoadingMaxRetry: 6,
            fragLoadingRetryDelay: 700,
        });

        player.hls = hls;
        hls.loadSource(srcUrl);
        hls.attachMedia(player.video);

        hls.on(HlsLib.Events.MANIFEST_PARSED, (_e, data) => {
            player._setLoading(true, 'Loading', 18);
            const levels = data?.levels || [];
            if (levels.length > 0 && player.autoMode) {
                const startLvl = findHlsStartLevel(levels, profile);
                if (startLvl >= 0) {
                    hls.startLevel = startLvl;
                    hls.loadLevel = startLvl;
                    player.hlsActiveHeight = levels[startLvl]?.height || null;
                }
            }
            if (levels.length > 1) {
                player._hlsLevels = levels;
                player._renderQualityOptions();
            } else {
                player._hlsLevels = [];
            }
            player._updateQualityPill();
            hls.startLoad(prevTime > 0.5 ? prevTime : -1);
            finalizeSeekPlay();
        });

        hls.on(HlsLib.Events.FRAG_LOAD_PROGRESS, (_e, data) => {
            const loaded = Number(data?.stats?.loaded || 0);
            const total = Number(data?.stats?.total || 0);
            if (total > 0 && player.root.classList.contains('is-buffering')) {
                player.fragRatio = Math.max(0, Math.min(1, loaded / total));
                player._refreshLoadProgress();
            }
        });

        hls.on(HlsLib.Events.FRAG_LOADED, (_e, data) => {
            const stats = data?.stats;
            const loaded = Number(stats?.loaded || 0);
            const ms = Number((stats?.loading?.end || 0) - (stats?.loading?.start || 0));
            if (loaded > 8000 && ms > 30) {
                player._recordThroughput((loaded * 8) / (ms / 1000));
            }
            player.fragRatio = -1;
        });

        hls.on(HlsLib.Events.LEVEL_SWITCHED, (_e, data) => {
            const lvl = hls.levels?.[data?.level];
            if (lvl?.height) {
                player.hlsActiveHeight = lvl.height;
                player._renderQualityOptions();
                player._updateQualityPill();
            }
        });

        hls.on(HlsLib.Events.ERROR, (_e, data) => {
            if (!data?.fatal) return;
            if (data.type === HlsLib.ErrorTypes.NETWORK_ERROR && player.hlsRetryCount < 3) {
                player.hlsRetryCount++;
                player.showToast(`Reconnecting (${player.hlsRetryCount}/3)...`);
                clearTimeout(player.hlsRetryTimer);
                player.hlsRetryTimer = setTimeout(() => player.hls?.startLoad(), player.hlsRetryCount * 700);
                return;
            }
            if (data.type === HlsLib.ErrorTypes.MEDIA_ERROR && player.hlsRetryCount < 2) {
                player.hlsRetryCount++;
                hls.recoverMediaError();
                return;
            }
            player._setLoading(false);
            player.els.errMsg.textContent = 'HLS stream interrupted. Click Retry or choose another quality.';
            player.els.errorBox.classList.add('show');
        });
    }

    /**
     * Render accurate multi-segment buffered bar spans for every cached TimeRange.
     */
    function renderBufferedRanges(video, container) {
        const dur = Number.isFinite(video?.duration) && video.duration > 0 ? video.duration : 0;
        if (!container || dur <= 0) return;
        let html = '';
        for (let i = 0; i < video.buffered.length; i++) {
            const left = Math.max(0, (video.buffered.start(i) / dur) * 100);
            const width = Math.max(0.4, Math.min(100 - left, ((video.buffered.end(i) - video.buffered.start(i)) / dur) * 100));
            html += `<span class="hoa-vp-buf-seg" style="left:${left.toFixed(2)}%;width:${width.toFixed(2)}%"></span>`;
        }
        container.innerHTML = html;
    }

    /**
     * Bind unified Pointer-Events timeline scrubbing (60fps preview while dragging,
     * single clean seek commit on release to avoid HTTP Range / segment thrashing).
     */
    function bindTimelineScrubber(player, wake, scheduleHide) {
        const bar = player.els.progress;
        const v = player.video;
        const ratioFromX = (clientX) => {
            const rect = bar.getBoundingClientRect();
            return Math.max(0, Math.min(1, (clientX - rect.left) / Math.max(1, rect.width)));
        };
        const showTipAt = (ratio) => {
            const dur = Number.isFinite(v.duration) && v.duration > 0 ? v.duration : 0;
            player.els.tip.style.left = `${(ratio * 100).toFixed(1)}%`;
            player.els.tip.textContent = dur > 0 ? player._fmtTime(ratio * dur) : '0:00';
            if (player.els.hover) player.els.hover.style.width = `${(ratio * 100).toFixed(2)}%`;
        };
        const finishScrub = (e) => {
            if (!player.scrubbing) return;
            player.scrubbing = false;
            bar.classList.remove('is-scrubbing');
            try { if (e?.pointerId !== undefined) bar.releasePointerCapture(e.pointerId); } catch {}
            const dur = Number.isFinite(v.duration) && v.duration > 0 ? v.duration : 0;
            if (dur > 0) {
                const target = player.scrubRatio * dur;
                player.seekTo(target, true);
                player.showToast(`Jumped to ${player._fmtTime(target)}`);
            }
            scheduleHide();
        };

        bar.addEventListener('pointerdown', (e) => {
            if (e.button !== 0 && e.pointerType === 'mouse') return;
            e.preventDefault();
            player.scrubbing = true;
            player.scrubRatio = ratioFromX(e.clientX);
            bar.classList.add('is-scrubbing');
            try { bar.setPointerCapture(e.pointerId); } catch {}
            wake();
            showTipAt(player.scrubRatio);
            player._updateTimelineUi(player.scrubRatio);
        });
        bar.addEventListener('pointermove', (e) => {
            const ratio = ratioFromX(e.clientX);
            showTipAt(ratio);
            if (player.scrubbing) {
                player.scrubRatio = ratio;
                player._updateTimelineUi(ratio);
            }
        });
        bar.addEventListener('pointerup', finishScrub);
        bar.addEventListener('pointercancel', finishScrub);
    }

    /**
     * Start lightweight periodic ABR throughput monitor for progressive multi-MP4 streams.
     */
    function startAbrMonitor(player) {
        if (player.abrTimer) { clearInterval(player.abrTimer); player.abrTimer = null; }
        player.lastBufSample = null;
        player.abrTimer = setInterval(() => {
            if (!player.autoMode || player.qualities.length <= 1 || player.video.paused || player.hls) return;
            const ahead = player._bufferedAheadSeconds();
            const now = Date.now();
            if (player.lastBufSample && now - player.lastBufSample.t >= 2000) {
                const dtSec = (now - player.lastBufSample.t) / 1000;
                const deltaBuf = (player.video.currentTime + ahead) - player.lastBufSample.end;
                if (deltaBuf > 0.4) {
                    const estBps = estimateQualityBps(player.qualities[player.activeIndex]);
                    player._recordThroughput((deltaBuf / dtSec) * estBps);
                }
            }
            player.lastBufSample = { t: now, end: player.video.currentTime + ahead };
            const recentStalls = player.stallTimestamps.filter((t) => now - t < 15000).length;
            const decision = evaluateSwitch({
                qualities: player.qualities,
                activeIndex: player.activeIndex,
                measuredBps: player.measuredBps || detectNetworkProfile().bps,
                bufferedAhead: ahead,
                recentStalls,
                elapsedSinceSwitchMs: now - player.lastSwitchAt,
            });
            if (decision && decision.index !== player.activeIndex) {
                const arrow = decision.direction === 'up' ? '↑' : '↓';
                const spd = formatSpeedBps(player.measuredBps);
                player.showToast(`Auto ${arrow} ${decision.height}p${spd ? ` (${spd})` : ''}`);
                player.switchQuality(decision.index, player.video.currentTime || 0, true, true);
            }
        }, 3500);
    }

    window.HoaPlayerAbr = {
        parseQualityHeight,
        estimateQualityBps,
        saveLastBps,
        classifyBps,
        formatSpeedBps,
        detectNetworkProfile,
        pickAutoIndex,
        findHlsStartLevel,
        evaluateSwitch,
        computeLoadProgress,
        attachHls,
        renderBufferedRanges,
        bindTimelineScrubber,
        startAbrMonitor,
    };
})();
