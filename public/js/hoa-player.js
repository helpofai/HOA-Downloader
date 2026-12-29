/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

/**
 * ============================================================================
 * HOA Pro Player v2.1.0 — Adaptive Multi-Platform HTML5 / HLS Video Player
 * ============================================================================
 * Features:
 *   - Real numeric loading % ring (HLS fragment progress + buffer/readyState)
 *   - Default Auto ABR quality (starts at 240p on slow net; scales up/down live)
 *   - Fast startup (eager hls.min.js prefetch, startFragPrefetch, tuned buffers)
 *   - Precision Pointer-Events timeline (smooth drag preview, commit on release,
 *     multi-range buffered segments, hover preview bar, pending seek safety)
 *   - Mobile-first auto-hiding controls, Resume memory, Sleep timer, Fit, Snap
 *
 * Related Files:
 *   - public/js/hoa-player-abr.js
 *   - public/css/hoa-player.css
 * ============================================================================
 */
(() => {
    const PLAYER_VER = '2.1.1';
    const HLS_SCRIPT_SRC = '/vendor/hls/hls.min.js';
    const ABR_SCRIPT_SRC = `/js/hoa-player-abr.js?v=${PLAYER_VER}`;
    const RING_CIRCUMFERENCE = 201.06; // 2 * PI * 32
    let hlsLoadPromise = null;
    let abrLoadPromise = null;

    const ICONS = {
        play: '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="6 4 20 12 6 20 6 4"/></svg>',
        pause: '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="4" width="4" height="16" rx="1"/><rect x="14" y="4" width="4" height="16" rx="1"/></svg>',
        centerPlay: '<svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="6 4 20 12 6 20 6 4"/></svg>',
        centerPause: '<svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="4" width="4" height="16" rx="1"/><rect x="14" y="4" width="4" height="16" rx="1"/></svg>',
        volOn: '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/></svg>',
        volOff: '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><line x1="23" y1="9" x2="17" y2="15"/><line x1="17" y1="9" x2="23" y2="15"/></svg>',
        back10: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>',
        fwd10: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/></svg>',
        gear: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.01a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h.01a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.01a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>',
        pip: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="15" rx="2"/><rect x="12" y="11" width="8" height="6" rx="1" fill="currentColor"/></svg>',
        dl: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>',
        camera: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>',
        fsEnter: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"/></svg>',
        fsExit: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3v3a2 2 0 0 1-2 2H3m18 0h-3a2 2 0 0 1-2-2V3m0 18v-3a2 2 0 0 1 2-2h3M3 16h3a2 2 0 0 1 2 2v3"/></svg>',
    };

    function injectStylesOnce() {
        const existing = document.getElementById('hoa-player-styles');
        if (existing) return;
        const link = document.createElement('link');
        link.id = 'hoa-player-styles';
        link.rel = 'stylesheet';
        link.href = `/css/hoa-player.css?v=${PLAYER_VER}`;
        document.head.appendChild(link);
    }

    function loadScript(src, checkGlobal) {
        return new Promise((resolve, reject) => {
            if (checkGlobal()) return resolve(checkGlobal());
            const s = document.createElement('script');
            s.src = src;
            s.async = true;
            s.onload = () => (checkGlobal() ? resolve(checkGlobal()) : reject(new Error(`Missing global after ${src}`)));
            s.onerror = () => reject(new Error(`Failed loading ${src}`));
            document.head.appendChild(s);
        });
    }

    function ensureHlsLoaded() {
        if (window.Hls) return Promise.resolve(window.Hls);
        if (!hlsLoadPromise) {
            hlsLoadPromise = loadScript(HLS_SCRIPT_SRC, () => window.Hls).catch((e) => { hlsLoadPromise = null; throw e; });
        }
        return hlsLoadPromise;
    }

    function ensureAbrLoaded() {
        if (window.HoaPlayerAbr) return Promise.resolve(window.HoaPlayerAbr);
        if (!abrLoadPromise) {
            abrLoadPromise = loadScript(ABR_SCRIPT_SRC, () => window.HoaPlayerAbr).catch(() => { abrLoadPromise = null; return null; });
        }
        return abrLoadPromise;
    }

    function fmtTime(sec) {
        const s = Math.max(0, Math.floor(Number(sec) || 0));
        const h = Math.floor(s / 3600);
        const m = Math.floor((s % 3600) / 60);
        const rem = s % 60;
        return h > 0 ? `${h}:${String(m).padStart(2, '0')}:${String(rem).padStart(2, '0')}` : `${m}:${String(rem).padStart(2, '0')}`;
    }

    function isHlsSource(item) {
        const url = String(item?.hls_url || item?.stream_url || '');
        const fmt = String(item?.format || '').toLowerCase();
        const st = String(item?.source_type || '').toLowerCase();
        return fmt === 'm3u8' || st.includes('hls') || /\/api\/(?:xhamster\/|xnxx\/)?hls\b|\.m3u8(?:$|\?)/i.test(url);
    }

    function getAbr() {
        if (window.HoaPlayerAbr) return window.HoaPlayerAbr;
        return {
            parseQualityHeight: (it) => { const m = `${it?.quality || ''} ${it?.label || ''}`.match(/(\d{3,4})p/i); return m ? Number(m[1]) : 720; },
            estimateQualityBps: () => 1500000,
            saveLastBps: () => {},
            formatSpeedBps: (bps) => (bps > 0 ? `${(bps / 1e6).toFixed(1)} Mbps` : ''),
            detectNetworkProfile: () => ({ tier: 'unknown', bps: 0, saveData: false, isSlow: false }),
            pickAutoIndex: () => 0,
            findHlsStartLevel: () => -1,
            evaluateSwitch: () => null,
            computeLoadProgress: (v) => (v && v.readyState >= 3 ? 90 : (v && v.readyState >= 1 ? 35 : 10)),
        };
    }

    class HoaProPlayer {
        constructor(containerEl, options = {}) {
            injectStylesOnce();
            ensureAbrLoaded();
            // Eagerly warm hls.min.js during idle so HLS playback starts instantaneously
            const prefetch = () => { ensureHlsLoaded().catch(() => {}); };
            if (typeof requestIdleCallback === 'function') requestIdleCallback(prefetch, { timeout: 1500 });
            else setTimeout(prefetch, 600);

            this.root = containerEl;
            this.options = options;
            this.hls = null;
            this.qualities = [];
            this._hlsLevels = [];
            this.activeIndex = 0;
            this.autoMode = true;
            this.hlsActiveHeight = null;
            this.measuredBps = 0;
            this.lastSwitchAt = 0;
            this.lastBufSample = null;
            this.fragRatio = -1;
            this.loadLabel = 'Loading';
            this.loadPct = 0;
            this.loaderTimer = null;
            this.abrTimer = null;
            this.pendingSeekTime = null;
            this.scrubbing = false;
            this.scrubRatio = 0;
            this.idleTimer = null;
            this.toastTimer = null;
            this.rippleTimer = null;
            this.lastTapTime = 0;
            this.lastTapSide = null;
            this.stallTimestamps = [];
            this.prebufferHoldTimer = null;
            this.hintTimer = null;
            this.hlsRetryCount = 0;
            this.hlsRetryTimer = null;
            this.sleepTimer = null;
            this.showRemaining = false;
            this.resumeKey = null;
            this.resumeTimePending = 0;
            this.lastResumeSaveAt = 0;
            this.fitMode = 'contain';
            this.isTouchDevice = ('ontouchstart' in window) || navigator.maxTouchPoints > 0;
            this._build();
            this._bind();
        }

        _build() {
            this.root.classList.add('hoa-vp');
            if (this.options.embed) this.root.classList.add('is-embed');

            const existingVideo = this.root.querySelector('video');
            this.video = existingVideo || document.createElement('video');
            this.video.controls = false;
            this.video.playsInline = true;
            this.video.setAttribute('playsinline', '');
            this.video.setAttribute('webkit-playsinline', '');
            this.video.preload = 'metadata';

            this.root.innerHTML = '';
            this.root.appendChild(this.video);

            this.root.insertAdjacentHTML('beforeend', `
                <div class="hoa-vp-top">
                    <div class="hoa-vp-title" data-vp="title">Video Player</div>
                    <div class="hoa-vp-badges">
                        <span class="hoa-vp-badge" data-vp="buf" style="display:none;background:rgba(15,23,42,0.75);border-color:rgba(148,163,184,0.35);color:#cbd5e1;">BUF 0s</span>
                        <span class="hoa-vp-badge" data-vp="plat" style="display:none;"></span>
                        <span class="hoa-vp-badge hls" data-vp="mode">MP4</span>
                    </div>
                </div>
                <div class="hoa-vp-hint" data-vp="hint">
                    <span data-vp="hint-text">Slow network detected</span>
                    <button type="button" data-vp="hint-btn">Lower Quality</button>
                </div>
                <div class="hoa-vp-resume" data-vp="resume">
                    <span data-vp="resume-text">Resume?</span>
                    <button type="button" class="hoa-vp-resume-go" data-vp="resume-go">Resume</button>
                    <button type="button" class="hoa-vp-resume-x" data-vp="resume-x" aria-label="Dismiss">&times;</button>
                </div>
                <button type="button" class="hoa-vp-center-btn" data-vp="center-play" aria-label="Play or Pause Video">${ICONS.centerPlay}</button>
                <div class="hoa-vp-loader" data-vp="loader" role="status" aria-live="polite">
                    <svg class="hoa-vp-ring" viewBox="0 0 72 72" aria-hidden="true">
                        <circle class="hoa-vp-ring-bg" cx="36" cy="36" r="32"/>
                        <circle class="hoa-vp-ring-fg" data-vp="ring-fg" cx="36" cy="36" r="32"/>
                    </svg>
                    <span class="hoa-vp-load-pct" data-vp="load-pct">0%</span>
                    <span class="hoa-vp-load-sub" data-vp="load-sub">Loading</span>
                </div>
                <div class="hoa-vp-skip-ripple left" data-vp="ripple-left">-10s</div>
                <div class="hoa-vp-skip-ripple right" data-vp="ripple-right">+10s</div>
                <div class="hoa-vp-toast" data-vp="toast"></div>
                <div class="hoa-vp-error" data-vp="error">
                    <div data-vp="err-msg">Unable to load stream.</div>
                    <button type="button" class="hoa-vp-btn" data-vp="retry" style="background:rgba(59,130,246,0.35);border-color:rgba(96,165,250,0.6);">Retry Stream</button>
                </div>
                <div class="hoa-vp-menu" data-vp="menu" role="dialog" aria-label="Player Settings">
                    <div class="hoa-vp-menu-row">
                        <span>Quality</span>
                        <select class="hoa-vp-select" data-vp="quality" aria-label="Quality"></select>
                    </div>
                    <div class="hoa-vp-menu-row">
                        <span>Speed</span>
                        <select class="hoa-vp-select" data-vp="speed" aria-label="Playback Speed">
                            <option value="0.5">0.5x</option>
                            <option value="0.75">0.75x</option>
                            <option value="1" selected>Normal</option>
                            <option value="1.25">1.25x</option>
                            <option value="1.5">1.5x</option>
                            <option value="2">2x</option>
                        </select>
                    </div>
                    <div class="hoa-vp-menu-row">
                        <span>Loop</span>
                        <button type="button" class="hoa-vp-btn" data-vp="loop" style="height:26px;border-color:rgba(148,163,184,0.3);">Off</button>
                    </div>
                    <div class="hoa-vp-menu-row">
                        <span>Video Fit</span>
                        <select class="hoa-vp-select" data-vp="fit" aria-label="Video Fit">
                            <option value="contain" selected>Fit (Default)</option>
                            <option value="cover">Fill / Crop</option>
                            <option value="fill">Stretch</option>
                        </select>
                    </div>
                    <div class="hoa-vp-menu-row">
                        <span>Sleep Timer</span>
                        <select class="hoa-vp-select" data-vp="sleep" aria-label="Sleep Timer">
                            <option value="0" selected>Off</option>
                            <option value="15">15 min</option>
                            <option value="30">30 min</option>
                            <option value="60">60 min</option>
                        </select>
                    </div>
                    <div class="hoa-vp-menu-actions">
                        <button type="button" class="hoa-vp-btn" data-vp="shot" title="Save Screenshot">${ICONS.camera} Snap</button>
                        <button type="button" class="hoa-vp-btn" data-vp="pip-m" title="Picture in Picture">${ICONS.pip} PiP</button>
                        <button type="button" class="hoa-vp-btn" data-vp="dl-m" title="Download" style="display:none;">${ICONS.dl} Save</button>
                    </div>
                </div>
                <div class="hoa-vp-controls" data-vp="controls">
                    <div class="hoa-vp-progress" data-vp="progress">
                        <div class="hoa-vp-track">
                            <div class="hoa-vp-buffered" data-vp="buffered"></div>
                            <div class="hoa-vp-hover" data-vp="hover"></div>
                            <div class="hoa-vp-played" data-vp="played"></div>
                        </div>
                        <div class="hoa-vp-tip" data-vp="tip">0:00</div>
                    </div>
                    <div class="hoa-vp-bar">
                        <div class="hoa-vp-left">
                            <button type="button" class="hoa-vp-btn" data-vp="play" title="Play/Pause (Space)" aria-label="Play/Pause">${ICONS.play}</button>
                            <button type="button" class="hoa-vp-btn hoa-vp-skip-btn" data-vp="back10" title="Back 10s (J)" aria-label="Back 10s">${ICONS.back10}</button>
                            <button type="button" class="hoa-vp-btn hoa-vp-skip-btn" data-vp="fwd10" title="Forward 10s (L)" aria-label="Forward 10s">${ICONS.fwd10}</button>
                            <button type="button" class="hoa-vp-btn" data-vp="mute" title="Mute (M)" aria-label="Mute">${ICONS.volOn}</button>
                            <input type="range" class="hoa-vp-vol" data-vp="vol" min="0" max="1" step="0.05" value="1" aria-label="Volume">
                            <span class="hoa-vp-time" data-vp="time">0:00 / 0:00</span>
                        </div>
                        <div class="hoa-vp-right">
                            <button type="button" class="hoa-vp-btn hoa-vp-desktop-only" data-vp="pip" title="Picture in Picture" aria-label="Picture in Picture">${ICONS.pip}</button>
                            <button type="button" class="hoa-vp-btn hoa-vp-desktop-only" data-vp="dl" title="Download" aria-label="Download" style="display:none;">${ICONS.dl}</button>
                            <button type="button" class="hoa-vp-qpill" data-vp="qpill" title="Select Video Quality" aria-label="Select Video Quality" style="display:none;">AUTO</button>
                            <button type="button" class="hoa-vp-btn" data-vp="settings" title="Quality, Speed & Options" aria-label="Settings">${ICONS.gear}</button>
                            <button type="button" class="hoa-vp-btn" data-vp="fs" title="Fullscreen (F)" aria-label="Fullscreen">${ICONS.fsEnter}</button>
                        </div>
                    </div>
                </div>
                <div class="hoa-vp-qmenu" data-vp="qmenu" role="menu" aria-label="Video Quality"></div>
            `);

            const q = (k) => this.root.querySelector(`[data-vp="${k}"]`);
            this.els = {
                title: q('title'), buf: q('buf'), plat: q('plat'), mode: q('mode'),
                hint: q('hint'), hintText: q('hint-text'), hintBtn: q('hint-btn'),
                resume: q('resume'), resumeText: q('resume-text'), resumeGo: q('resume-go'), resumeX: q('resume-x'),
                qpill: q('qpill'), qmenu: q('qmenu'), fit: q('fit'), sleep: q('sleep'), shot: q('shot'),
                centerPlay: q('center-play'), loader: q('loader'), ringFg: q('ring-fg'), loadPct: q('load-pct'), loadSub: q('load-sub'),
                rippleLeft: q('ripple-left'), rippleRight: q('ripple-right'), toast: q('toast'),
                errorBox: q('error'), errMsg: q('err-msg'), retry: q('retry'), menu: q('menu'),
                progress: q('progress'), buffered: q('buffered'), hover: q('hover'), played: q('played'), tip: q('tip'),
                play: q('play'), back10: q('back10'), fwd10: q('fwd10'), mute: q('mute'), vol: q('vol'), time: q('time'),
                quality: q('quality'), speed: q('speed'), loop: q('loop'),
                pip: q('pip'), pipM: q('pip-m'), dl: q('dl'), dlM: q('dl-m'), settings: q('settings'), fs: q('fs'),
            };
        }

        _setLoading(active, label = 'Loading', explicitPct = null) {
            if (label) this.loadLabel = label;
            if (!active) {
                this._renderLoadRing(100, 'Ready');
                this.root.classList.remove('is-buffering');
                if (this.loaderTimer) { clearInterval(this.loaderTimer); this.loaderTimer = null; }
                this.loadPct = 0;
                return;
            }
            this.root.classList.add('is-buffering');
            if (explicitPct !== null) {
                this._renderLoadRing(explicitPct, this.loadLabel);
            } else {
                this._refreshLoadProgress();
            }
            if (!this.loaderTimer) {
                this.loaderTimer = setInterval(() => this._refreshLoadProgress(), 140);
            }
        }

        _renderLoadRing(pct, label) {
            const p = Math.max(0, Math.min(100, Math.round(pct)));
            if (p < this.loadPct && label === this.loadLabel && p !== 0 && p < 100) return;
            this.loadPct = p;
            if (this.els.loadPct) this.els.loadPct.textContent = `${p}%`;
            if (this.els.loadSub) {
                const spd = this.measuredBps > 50000 ? getAbr().formatSpeedBps(this.measuredBps) : '';
                this.els.loadSub.textContent = spd || label || 'Loading';
            }
            if (this.els.ringFg) {
                const offset = RING_CIRCUMFERENCE * (1 - p / 100);
                this.els.ringFg.style.strokeDashoffset = offset.toFixed(2);
            }
        }

        _refreshLoadProgress() {
            const pct = getAbr().computeLoadProgress(this.video, this.fragRatio, this.loadLabel === 'Seeking' ? 2.5 : 4);
            this._renderLoadRing(pct, this.loadLabel);
        }

        _recordThroughput(bps) {
            if (!Number.isFinite(bps) || bps < 40000 || bps > 500000000) return;
            this.measuredBps = this.measuredBps > 0 ? (this.measuredBps * 0.65 + bps * 0.35) : bps;
            getAbr().saveLastBps(this.measuredBps);
        }

        _fmtTime(sec) { return fmtTime(sec); }

        _renderBufferedRanges() {
            const abr = getAbr();
            if (typeof abr.renderBufferedRanges === 'function') {
                abr.renderBufferedRanges(this.video, this.els.buffered);
            }
        }

        _updateTimelineUi(previewRatio = null) {
            const v = this.video;
            const dur = Number.isFinite(v.duration) && v.duration > 0 ? v.duration : 0;
            const activeTime = previewRatio !== null && dur > 0 ? previewRatio * dur : v.currentTime;
            const pct = dur > 0 ? Math.min(100, (activeTime / dur) * 100) : 0;
            this.els.played.style.width = `${pct.toFixed(2)}%`;
            this.els.time.textContent = this.showRemaining && dur > 0
                ? `-${fmtTime(dur - activeTime)} / ${fmtTime(dur)}`
                : `${fmtTime(activeTime)} / ${fmtTime(dur)}`;
            this._renderBufferedRanges();
            if (dur > 0) {
                const ahead = Math.floor(this._bufferedAheadSeconds());
                if (this.els.buf) {
                    this.els.buf.style.display = '';
                    this.els.buf.textContent = `BUF ${ahead}s`;
                    this.els.buf.dataset.health = ahead >= 8 ? 'ok' : (ahead >= 3 ? 'warn' : 'low');
                }
            }
        }

        seekTo(targetTime, autoResume = null) {
            const v = this.video;
            const dur = Number.isFinite(v.duration) && v.duration > 0 ? v.duration : 0;
            const clamped = dur > 0 ? Math.max(0, Math.min(dur - 0.1, Number(targetTime) || 0)) : Math.max(0, Number(targetTime) || 0);
            if (v.readyState < 1 || dur <= 0) {
                this.pendingSeekTime = clamped;
                this.loadPct = 0;
                this._setLoading(true, 'Seeking', 8);
                return;
            }
            this.pendingSeekTime = null;
            this.loadPct = 0;
            this.fragRatio = -1;
            this._setLoading(true, 'Seeking', 10);
            try {
                v.currentTime = clamped;
            } catch {}
            if (this.hls) {
                try { this.hls.startLoad(clamped); } catch {}
            }
            this._updateTimelineUi(null);
            if (autoResume === true || (autoResume === null && !v.paused)) {
                v.play().catch(() => {});
            }
        }

        _startAbrMonitor() {
            const abr = getAbr();
            if (typeof abr.startAbrMonitor === 'function') abr.startAbrMonitor(this);
        }

        _stopAbrMonitor() {
            if (this.abrTimer) { clearInterval(this.abrTimer); this.abrTimer = null; }
            this.lastBufSample = null;
        }

        _bind() {
            const v = this.video;
            const hideDelay = () => (this.isTouchDevice ? 2200 : 2600);
            const scheduleHide = () => {
                clearTimeout(this.idleTimer);
                if (!v.paused && !this.scrubbing && !this.els.menu.classList.contains('open')) {
                    this.idleTimer = setTimeout(() => this.root.classList.add('is-idle'), hideDelay());
                }
            };
            const wake = () => { this.root.classList.remove('is-idle'); scheduleHide(); };
            const closeMenu = () => { this.els.menu.classList.remove('open'); this.els.settings.classList.remove('active'); this.els.qmenu?.classList.remove('open'); };
            const togglePlay = () => (v.paused ? v.play().catch(() => {}) : v.pause());

            this.root.addEventListener('mousemove', () => { if (!this.isTouchDevice) wake(); });

            v.addEventListener('click', (e) => {
                if (this.els.menu.classList.contains('open') || this.els.qmenu?.classList.contains('open')) { closeMenu(); return; }
                if (!this.isTouchDevice) { togglePlay(); return; }
                const now = Date.now();
                const rect = v.getBoundingClientRect();
                const side = (e.clientX - rect.left) < rect.width * 0.45 ? 'left' : ((e.clientX - rect.left) > rect.width * 0.55 ? 'right' : 'center');
                if (now - this.lastTapTime < 280 && side !== 'center' && side === this.lastTapSide) {
                    this.skip(side === 'left' ? -10 : 10, true);
                    this.lastTapTime = 0;
                    return;
                }
                this.lastTapTime = now;
                this.lastTapSide = side;
                if (v.paused) togglePlay();
                else if (this.root.classList.contains('is-idle')) wake();
                else { clearTimeout(this.idleTimer); this.root.classList.add('is-idle'); }
            });

            v.addEventListener('dblclick', (e) => {
                if (this.isTouchDevice) return;
                e.preventDefault();
                this.toggleFullscreen();
            });

            this.els.play.addEventListener('click', () => { togglePlay(); wake(); });
            this.els.centerPlay.addEventListener('click', () => { togglePlay(); wake(); });

            v.addEventListener('loadstart', () => { this.loadPct = 0; this._setLoading(true, 'Loading', 5); });
            v.addEventListener('loadedmetadata', () => {
                if (this.pendingSeekTime !== null && Number.isFinite(v.duration) && v.duration > 0) {
                    const target = Math.min(v.duration - 0.1, this.pendingSeekTime);
                    this.pendingSeekTime = null;
                    try { v.currentTime = target; } catch {}
                }
                this._refreshLoadProgress();
                this._updateTimelineUi();
            });
            v.addEventListener('progress', () => {
                this._renderBufferedRanges();
                if (this.root.classList.contains('is-buffering')) this._refreshLoadProgress();
            });
            v.addEventListener('seeking', () => { this.loadPct = 0; this._setLoading(true, 'Seeking', 12); });
            v.addEventListener('seeked', () => {
                if (v.readyState >= 2) this._setLoading(false);
                this._updateTimelineUi();
            });
            v.addEventListener('play', () => {
                v.preload = 'auto';
                this.root.classList.add('is-playing');
                this.els.play.innerHTML = ICONS.pause;
                this.els.centerPlay.innerHTML = ICONS.centerPause;
                this._startAbrMonitor();
                clearTimeout(this.idleTimer);
                this.idleTimer = setTimeout(() => {
                    if (!v.paused && !this.scrubbing && !this.els.menu.classList.contains('open')) this.root.classList.add('is-idle');
                }, this.isTouchDevice ? 900 : 2200);
            });
            v.addEventListener('pause', () => {
                this.root.classList.remove('is-playing', 'is-idle');
                this.els.play.innerHTML = ICONS.play;
                this.els.centerPlay.innerHTML = ICONS.centerPlay;
                clearTimeout(this.idleTimer);
            });
            v.addEventListener('waiting', () => {
                this._setLoading(true, 'Buffering');
                this._handleNetworkStall();
            });
            v.addEventListener('loadeddata', () => { if (v.readyState >= 3) this._setLoading(false); });
            v.addEventListener('canplay', () => this._setLoading(false));
            v.addEventListener('playing', () => this._setLoading(false));
            v.addEventListener('ended', () => {
                this._setLoading(false);
                this.root.classList.remove('is-playing', 'is-idle');
                this.els.play.innerHTML = ICONS.play;
                this.els.centerPlay.innerHTML = ICONS.centerPlay;
            });
            v.addEventListener('error', () => {
                this._setLoading(false);
                this.els.errMsg.textContent = 'Playback failed or signed token expired. Try another quality or retry.';
                this.els.errorBox.classList.add('show');
            });

            v.addEventListener('timeupdate', () => {
                if (!this.scrubbing) this._updateTimelineUi(null);
                const dur = Number.isFinite(v.duration) && v.duration > 0 ? v.duration : 0;
                if (this.resumeKey && dur > 45 && v.currentTime > 12 && Date.now() - this.lastResumeSaveAt > 4000) {
                    this.lastResumeSaveAt = Date.now();
                    try {
                        if (v.currentTime / dur < 0.94) localStorage.setItem(this.resumeKey, String(Math.floor(v.currentTime)));
                        else localStorage.removeItem(this.resumeKey);
                    } catch {}
                }
            });

            this.els.time.title = 'Click to toggle elapsed / remaining time';
            this.els.time.style.cursor = 'pointer';
            this.els.time.addEventListener('click', (e) => {
                e.stopPropagation();
                this.showRemaining = !this.showRemaining;
                this._updateTimelineUi(this.scrubbing ? this.scrubRatio : null);
            });

            // Unified Pointer-Events scrubbing: smooth 60fps preview, single commit seek on release!
            ensureAbrLoaded().then((abr) => {
                if (abr && typeof abr.bindTimelineScrubber === 'function') {
                    abr.bindTimelineScrubber(this, wake, scheduleHide);
                }
            });

            this.els.settings.addEventListener('click', (e) => {
                e.stopPropagation();
                this.els.qmenu?.classList.remove('open');
                const open = this.els.menu.classList.toggle('open');
                this.els.settings.classList.toggle('active', open);
                if (open) { clearTimeout(this.idleTimer); this.root.classList.remove('is-idle'); }
                else scheduleHide();
            });
            this.els.qpill.addEventListener('click', (e) => {
                e.stopPropagation();
                this.els.menu.classList.remove('open');
                this.els.settings.classList.remove('active');
                this._renderQuickQualityMenu();
                const open = this.els.qmenu.classList.toggle('open');
                if (open) { clearTimeout(this.idleTimer); this.root.classList.remove('is-idle'); }
                else scheduleHide();
            });

            this.els.back10.addEventListener('click', () => { this.skip(-10); wake(); });
            this.els.fwd10.addEventListener('click', () => { this.skip(10); wake(); });
            this.els.mute.addEventListener('click', () => {
                v.muted = !v.muted;
                this.els.mute.innerHTML = v.muted || v.volume === 0 ? ICONS.volOff : ICONS.volOn;
                this.showToast(v.muted ? 'Muted' : 'Unmuted');
                wake();
            });
            this.els.vol.addEventListener('input', () => {
                v.volume = Number(this.els.vol.value);
                v.muted = v.volume === 0;
                this.els.mute.innerHTML = v.muted ? ICONS.volOff : ICONS.volOn;
            });
            this.els.speed.addEventListener('change', () => {
                v.playbackRate = Number(this.els.speed.value) || 1;
                this._updateQualityPill();
                this.showToast(`Speed ${v.playbackRate}x`);
                closeMenu();
                scheduleHide();
            });
            this.els.fit.addEventListener('change', () => {
                this.fitMode = this.els.fit.value || 'contain';
                v.style.objectFit = this.fitMode;
                this.showToast(`Fit: ${this.fitMode}`);
                closeMenu();
            });
            this.els.sleep.addEventListener('change', () => {
                clearTimeout(this.sleepTimer);
                const mins = Number(this.els.sleep.value) || 0;
                if (mins > 0) {
                    this.sleepTimer = setTimeout(() => { v.pause(); this.showToast('Sleep timer paused video'); this.els.sleep.value = '0'; }, mins * 60000);
                    this.showToast(`Sleep timer: ${mins}m`);
                } else this.showToast('Sleep timer off');
                closeMenu();
            });
            this.els.shot.addEventListener('click', () => {
                try {
                    if (!v.videoWidth || !v.videoHeight) throw new Error('No frame');
                    const c = document.createElement('canvas');
                    c.width = v.videoWidth; c.height = v.videoHeight;
                    c.getContext('2d').drawImage(v, 0, 0, c.width, c.height);
                    const a = document.createElement('a');
                    a.href = c.toDataURL('image/png');
                    a.download = `hoa-frame-${Math.floor(v.currentTime || 0)}s.png`;
                    a.click();
                    this.showToast('Screenshot saved');
                } catch { this.showToast('Screenshot blocked by source CORS'); }
                closeMenu();
            });
            this.els.resumeGo.addEventListener('click', (e) => {
                e.stopPropagation();
                if (this.resumeTimePending > 0) {
                    this.seekTo(this.resumeTimePending, true);
                    this.showToast(`Resumed at ${fmtTime(this.resumeTimePending)}`);
                }
                this.els.resume.classList.remove('show');
            });
            this.els.resumeX.addEventListener('click', (e) => { e.stopPropagation(); this.els.resume.classList.remove('show'); });
            this.els.loop.addEventListener('click', () => {
                v.loop = !v.loop;
                this.els.loop.textContent = v.loop ? 'On' : 'Off';
                this.els.loop.classList.toggle('active', v.loop);
                this.showToast(v.loop ? 'Loop On' : 'Loop Off');
            });
            this.els.quality.addEventListener('change', () => { this._applyQualityValue(this.els.quality.value); closeMenu(); });

            const togglePip = async () => {
                try {
                    if (document.pictureInPictureElement === v) await document.exitPictureInPicture();
                    else if (document.pictureInPictureEnabled) await v.requestPictureInPicture();
                } catch {}
                closeMenu();
            };
            this.els.pip.addEventListener('click', togglePip);
            this.els.pipM.addEventListener('click', togglePip);

            const triggerDownload = () => {
                const active = this.qualities[this.activeIndex];
                if (typeof this.options.onDownload === 'function' && active) this.options.onDownload(active);
                else if (active?.download_url) window.open(active.download_url, '_blank', 'noopener');
                closeMenu();
            };
            this.els.dl.addEventListener('click', triggerDownload);
            this.els.dlM.addEventListener('click', triggerDownload);

            this.els.fs.addEventListener('click', () => this.toggleFullscreen());
            document.addEventListener('fullscreenchange', () => {
                const isFs = Boolean(document.fullscreenElement);
                this.els.fs.innerHTML = isFs ? ICONS.fsExit : ICONS.fsEnter;
                if (!isFs && screen.orientation?.unlock) { try { screen.orientation.unlock(); } catch {} }
            });
            this.els.retry.addEventListener('click', () => this.switchQuality(this.activeIndex, v.currentTime || 0, true, this.autoMode));
            this.els.hintBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                const lowerIdx = this._findLowerQualityIndex();
                this.els.hint.classList.remove('show');
                if (lowerIdx !== null) {
                    this.autoMode = false;
                    this.switchQuality(lowerIdx, v.currentTime || 0, true, false);
                    this.showToast(`Switched to ${this.qualities[lowerIdx].quality || 'lower quality'}`);
                }
            });

            this.root.tabIndex = 0;
            this.root.addEventListener('keydown', (e) => {
                if (['INPUT', 'SELECT', 'TEXTAREA'].includes(document.activeElement?.tagName)) return;
                if (e.key === ' ' || e.key.toLowerCase() === 'k') { e.preventDefault(); togglePlay(); }
                else if (e.key.toLowerCase() === 'm') { e.preventDefault(); this.els.mute.click(); }
                else if (e.key.toLowerCase() === 'f') { e.preventDefault(); this.toggleFullscreen(); }
                else if (e.key.toLowerCase() === 'j') { e.preventDefault(); this.skip(-10); }
                else if (e.key.toLowerCase() === 'l') { e.preventDefault(); this.skip(10); }
                else if (e.key === 'ArrowLeft') { e.preventDefault(); this.skip(-5); }
                else if (e.key === 'ArrowRight') { e.preventDefault(); this.skip(5); }
                else if (e.key === '>' || e.key === '<') {
                    const step = e.key === '>' ? 0.25 : -0.25;
                    const next = Math.max(0.5, Math.min(2, Math.round((v.playbackRate + step) * 4) / 4));
                    v.playbackRate = next; this.els.speed.value = String(next);
                    this._updateQualityPill(); this.showToast(`Speed ${next}x`);
                } else if (/^[0-9]$/.test(e.key) && Number.isFinite(v.duration) && v.duration > 0) {
                    e.preventDefault();
                    this.seekTo((Number(e.key) / 10) * v.duration, true);
                    this.showToast(`Jump ${Number(e.key) * 10}%`);
                } else if (e.key === 'Escape') closeMenu();
            });
            this.root.addEventListener('wheel', (e) => {
                if (this.isTouchDevice || this.els.menu.contains(e.target)) return;
                if (!document.fullscreenElement && !this.options.embed) return;
                e.preventDefault();
                const nextVol = Math.max(0, Math.min(1, Math.round((v.volume + (e.deltaY < 0 ? 0.05 : -0.05)) * 20) / 20));
                v.volume = nextVol; v.muted = nextVol === 0;
                this.els.vol.value = String(nextVol);
                this.els.mute.innerHTML = v.muted ? ICONS.volOff : ICONS.volOn;
                this.showToast(`Volume ${Math.round(nextVol * 100)}%`);
            }, { passive: false });
        }

        skip(delta, showRipple = false) {
            this.seekTo((this.video.currentTime || 0) + delta, null);
            if (showRipple) {
                const el = delta < 0 ? this.els.rippleLeft : this.els.rippleRight;
                el.textContent = `${delta > 0 ? '+' : ''}${delta}s`;
                el.classList.add('show');
                clearTimeout(this.rippleTimer);
                this.rippleTimer = setTimeout(() => { this.els.rippleLeft.classList.remove('show'); this.els.rippleRight.classList.remove('show'); }, 480);
            } else this.showToast(`${delta > 0 ? '+' : ''}${delta}s`);
        }

        showToast(msg) {
            this.els.toast.textContent = msg;
            this.els.toast.classList.add('show');
            clearTimeout(this.toastTimer);
            this.toastTimer = setTimeout(() => this.els.toast.classList.remove('show'), 1200);
        }

        toggleFullscreen() {
            if (document.fullscreenElement) {
                document.exitFullscreen().catch(() => {});
                if (screen.orientation?.unlock) { try { screen.orientation.unlock(); } catch {} }
            } else if (this.root.requestFullscreen) {
                this.root.requestFullscreen().then(() => {
                    if (this.isTouchDevice && screen.orientation?.lock) screen.orientation.lock('landscape').catch(() => {});
                }).catch(() => {});
            } else if (this.video.webkitEnterFullscreen) this.video.webkitEnterFullscreen();
        }

        _findLowerQualityIndex() {
            if (this.qualities.length <= 1) return null;
            const abr = getAbr();
            const currentHeight = abr.parseQualityHeight(this.qualities[this.activeIndex]);
            let bestIdx = null; let bestHeight = -1;
            this.qualities.forEach((q, idx) => {
                if (idx === this.activeIndex) return;
                const h = abr.parseQualityHeight(q);
                if (h < currentHeight && h > bestHeight) { bestHeight = h; bestIdx = idx; }
            });
            return bestIdx;
        }

        _bufferedAheadSeconds() {
            const v = this.video;
            const t = Number(v.currentTime || 0);
            for (let i = 0; i < v.buffered.length; i++) {
                if (v.buffered.start(i) <= t + 0.35 && v.buffered.end(i) >= t) return Math.max(0, v.buffered.end(i) - t);
            }
            return 0;
        }

        _handleNetworkStall() {
            const now = Date.now();
            this.stallTimestamps = this.stallTimestamps.filter((t) => now - t < 15000);
            this.stallTimestamps.push(now);

            const lowerIdx = this._findLowerQualityIndex();
            // Auto mode drops down automatically on repeated stalls (e.g. 720p -> 480p -> 360p -> 240p)
            if (this.autoMode && !this.hls && lowerIdx !== null && this.stallTimestamps.length >= 2 && now - this.lastSwitchAt >= 5000) {
                this.stallTimestamps = [];
                this.showToast(`Auto ↓ ${this.qualities[lowerIdx].quality || 'lower'} (slow network)`);
                this.switchQuality(lowerIdx, this.video.currentTime || 0, true, true);
                return;
            }
            if (lowerIdx !== null && this.stallTimestamps.length >= 2) {
                const qLabel = this.qualities[lowerIdx].label || String(this.qualities[lowerIdx].quality || 'lower').toUpperCase();
                this.els.hintText.textContent = 'Slow network?';
                this.els.hintBtn.textContent = `Switch to ${qLabel}`;
                this.els.hint.classList.add('show');
                clearTimeout(this.hintTimer);
                this.hintTimer = setTimeout(() => this.els.hint.classList.remove('show'), 9500);
            }
            if (this.stallTimestamps.length >= 3 && !this.video.paused && !this.prebufferHoldTimer) {
                const v = this.video;
                v.pause();
                this.showToast('Buffering cushion for smooth play...');
                const holdStart = Date.now();
                this.prebufferHoldTimer = setInterval(() => {
                    if (this._bufferedAheadSeconds() >= 5 || Date.now() - holdStart >= 5000 || v.ended) {
                        clearInterval(this.prebufferHoldTimer);
                        this.prebufferHoldTimer = null;
                        this.stallTimestamps = [];
                        v.play().catch(() => {});
                    }
                }, 350);
            }
        }

        destroyHls() {
            if (this.hlsRetryTimer) { clearTimeout(this.hlsRetryTimer); this.hlsRetryTimer = null; }
            if (this.prebufferHoldTimer) { clearInterval(this.prebufferHoldTimer); this.prebufferHoldTimer = null; }
            if (this.hls) { try { this.hls.destroy(); } catch {} this.hls = null; }
        }

        _updateQualityPill() {
            if (!this.els.qpill) return;
            const item = this.qualities[this.activeIndex];
            if (!item) { this.els.qpill.style.display = 'none'; return; }
            const q = this.hls && this.hlsActiveHeight
                ? `${this.hlsActiveHeight}P`
                : String(item.quality || (isHlsSource(item) ? 'ABR' : 'HD')).toUpperCase().slice(0, 6);
            const spd = this.video.playbackRate !== 1 ? ` ${this.video.playbackRate}x` : '';
            this.els.qpill.textContent = this.autoMode ? `AUTO • ${q}${spd}` : `${q}${spd}`;
            this.els.qpill.classList.toggle('is-auto', this.autoMode);
            this.els.qpill.style.display = '';
        }

        stop() {
            this.destroyHls();
            this._stopAbrMonitor();
            this._setLoading(false);
            clearTimeout(this.sleepTimer);
            this.els.resume?.classList.remove('show');
            this.video.pause();
            this.video.removeAttribute('src');
            this.video.load();
            this.els.errorBox.classList.remove('show');
            this.els.menu.classList.remove('open');
            this.els.settings.classList.remove('active');
            this.root.classList.remove('is-playing', 'is-buffering', 'is-idle');
        }

        load({ title, platform, poster, qualities = [], preferredIndex = null, autoplay = true, showDownload = true, autoMode = true }) {
            this.qualities = Array.isArray(qualities) ? qualities.filter((q) => q && (q.stream_url || q.hls_url)) : [];
            if (this.qualities.length === 0) return;

            this.els.title.textContent = title || 'Video Player';
            if (platform) { this.els.plat.textContent = platform; this.els.plat.style.display = ''; }
            else this.els.plat.style.display = 'none';
            if (poster) this.video.poster = poster;
            this.video.preload = autoplay ? 'auto' : 'metadata';
            const hasDl = showDownload && this.qualities.some((q) => q.download_url);
            this.els.dl.style.display = hasDl ? '' : 'none';
            this.els.dlM.style.display = hasDl ? '' : 'none';

            this.stallTimestamps = [];
            this.hlsActiveHeight = null;
            this._hlsLevels = [];
            this.pendingSeekTime = null;
            this.autoMode = autoMode !== false && (this.qualities.length > 1 || this.qualities.some((q) => isHlsSource(q)));
            this._renderQualityOptions();

            const abr = getAbr();
            const profile = abr.detectNetworkProfile(this.measuredBps);
            let startIdx = preferredIndex !== null && Number.isInteger(preferredIndex) ? preferredIndex : 0;
            if (this.autoMode) {
                startIdx = abr.pickAutoIndex(this.qualities, profile, true);
                if (profile.isSlow && this.qualities[startIdx]) {
                    this.showToast(`Slow net → Auto ${this.qualities[startIdx].quality || '240p'}`);
                }
            }
            startIdx = Math.max(0, Math.min(this.qualities.length - 1, startIdx));

            this.resumeKey = title ? `hoa_vp_resume_${title.slice(0, 60).replace(/[^a-z0-9]+/gi, '_')}` : null;
            this.resumeTimePending = 0;
            this.els.resume?.classList.remove('show');
            if (this.resumeKey) {
                try {
                    const saved = Number(localStorage.getItem(this.resumeKey) || 0);
                    if (saved >= 15) {
                        this.resumeTimePending = saved;
                        this.els.resumeText.textContent = `Resume at ${fmtTime(saved)}?`;
                        this.els.resume.classList.add('show');
                        setTimeout(() => this.els.resume?.classList.remove('show'), 9000);
                    }
                } catch {}
            }
            this.switchQuality(startIdx, 0, autoplay, this.autoMode);
        }

        _applyQualityValue(val) {
            const v = this.video;
            if (val === 'auto') {
                this.autoMode = true;
                if (this.hls) {
                    this.hls.currentLevel = -1;
                    this._renderQualityOptions();
                    this._updateQualityPill();
                    this.showToast('Auto Quality (ABR)');
                } else {
                    const idx = getAbr().pickAutoIndex(this.qualities, getAbr().detectNetworkProfile(this.measuredBps));
                    this.showToast(`Auto Quality (${this.qualities[idx]?.quality || 'Smart'})`);
                    if (idx !== this.activeIndex) this.switchQuality(idx, v.currentTime || 0, !v.paused, true);
                    else { this._renderQualityOptions(); this._updateQualityPill(); }
                }
            } else if (val.startsWith('hls:') && this.hls) {
                const lvl = Number(val.slice(4));
                this.autoMode = lvl === -1;
                this.hls.currentLevel = lvl;
                if (lvl >= 0 && this._hlsLevels[lvl]?.height) this.hlsActiveHeight = this._hlsLevels[lvl].height;
                this._renderQualityOptions(); this._updateQualityPill();
                this.showToast(lvl === -1 ? 'Auto Quality (ABR)' : `Quality ${this.hlsActiveHeight || ''}p`);
            } else {
                const idx = Number(val);
                if (Number.isInteger(idx) && this.qualities[idx]) { this.autoMode = false; this.switchQuality(idx, null, null, false); }
            }
        }

        _currentQualityValue() {
            if (this.autoMode && (this.qualities.length > 1 || this._hlsLevels.length > 1)) return 'auto';
            if (this.hls && this._hlsLevels.length > 1 && this.hls.currentLevel >= 0) return `hls:${this.hls.currentLevel}`;
            return String(this.activeIndex);
        }

        _qualityChoices() {
            const list = [];
            const activeTag = this.hls && this.hlsActiveHeight ? `${this.hlsActiveHeight}p` : String(this.qualities[this.activeIndex]?.quality || '').toUpperCase();
            if (this.qualities.length > 1 || this._hlsLevels.length > 1) list.push({ value: 'auto', label: activeTag ? `Auto (${activeTag})` : 'Auto (Smart)' });
            if (this.hls && this._hlsLevels.length > 1) this._hlsLevels.forEach((l, li) => list.push({ value: `hls:${li}`, label: l.height ? `${l.height}p HLS` : `Level ${li + 1}` }));
            this.qualities.forEach((q, idx) => list.push({ value: String(idx), label: q.label || String(q.quality || `Stream ${idx + 1}`).toUpperCase() }));
            return list;
        }

        _renderQualityOptions() {
            this.els.quality.innerHTML = '';
            const choices = this._qualityChoices();
            choices.forEach((c) => { const o = document.createElement('option'); o.value = c.value; o.textContent = c.label; this.els.quality.appendChild(o); });
            this.els.quality.value = this._currentQualityValue();
            this.els.quality.style.display = choices.length > 0 ? '' : 'none';
            if (this.els.qmenu?.classList.contains('open')) this._renderQuickQualityMenu();
        }

        _renderQuickQualityMenu() {
            if (!this.els.qmenu) return;
            const cur = this._currentQualityValue();
            this.els.qmenu.innerHTML = '';
            this._qualityChoices().forEach((c) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'hoa-vp-qitem' + (c.value === cur ? ' active' : '');
                btn.innerHTML = `<span>${c.label}</span><span class="hoa-vp-qcheck">${c.value === cur ? '✓' : ''}</span>`;
                btn.addEventListener('click', (e) => { e.stopPropagation(); this._applyQualityValue(c.value); this.els.qmenu.classList.remove('open'); });
                this.els.qmenu.appendChild(btn);
            });
        }

        async switchQuality(index, resumeTime = null, shouldPlay = null, keepAuto = false) {
            const item = this.qualities[index];
            if (!item) return;
            const prevTime = resumeTime !== null ? resumeTime : (this.video.currentTime || 0);
            const wasPlaying = shouldPlay !== null ? shouldPlay : !this.video.paused;

            this.activeIndex = index;
            this.autoMode = keepAuto;
            this.lastSwitchAt = Date.now();
            this.fragRatio = -1;
            this.loadPct = 0;
            this.els.quality.value = this.autoMode && (this.qualities.length > 1 || this._hlsLevels.length > 1) ? 'auto' : String(index);
            this._renderQualityOptions();
            this.els.errorBox.classList.remove('show');
            this._setLoading(true, prevTime > 0.5 ? 'Switching' : 'Loading', 8);
            this.destroyHls();

            const srcUrl = item.hls_url && isHlsSource(item) ? item.hls_url : (item.stream_url || item.hls_url);
            const useHls = isHlsSource(item);
            this.els.mode.textContent = useHls ? 'HLS' : String(item.format || 'MP4').toUpperCase();
            this._updateQualityPill();

            const finalizeSeekPlay = () => {
                if (prevTime > 0.5 && Number.isFinite(this.video.duration) && prevTime < this.video.duration) {
                    try { this.video.currentTime = prevTime; } catch {}
                } else if (prevTime > 0.5) {
                    this.pendingSeekTime = prevTime;
                }
                if (wasPlaying) this.video.play().catch(() => {});
                if (this.video.readyState >= 2) this._setLoading(false);
            };

            if (useHls && !this.video.canPlayType('application/vnd.apple.mpegurl')) {
                try {
                    const [HlsLib, abrLib] = await Promise.all([ensureHlsLoaded(), ensureAbrLoaded()]);
                    if (HlsLib && HlsLib.isSupported() && abrLib && typeof abrLib.attachHls === 'function') {
                        abrLib.attachHls(this, HlsLib, srcUrl, prevTime, finalizeSeekPlay);
                        return;
                    }
                } catch {}
            }

            this.video.src = srcUrl;
            this.video.addEventListener('loadedmetadata', finalizeSeekPlay, { once: true });
        }
    }

    window.HoaProPlayer = HoaProPlayer;
})();
