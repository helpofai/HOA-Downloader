/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

(() => {
    const HLS_SCRIPT_SRC = '/vendor/hls/hls.min.js';
    let hlsLoadPromise = null;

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
        if (document.getElementById('hoa-player-styles')) return;
        const link = document.createElement('link');
        link.id = 'hoa-player-styles';
        link.rel = 'stylesheet';
        link.href = '/css/hoa-player.css?v=2.0.0';
        document.head.appendChild(link);
    }

    function ensureHlsLoaded() {
        if (window.Hls) return Promise.resolve(window.Hls);
        if (!hlsLoadPromise) {
            hlsLoadPromise = new Promise((resolve, reject) => {
                const s = document.createElement('script');
                s.src = HLS_SCRIPT_SRC;
                s.async = true;
                s.onload = () => (window.Hls ? resolve(window.Hls) : reject(new Error('Hls global missing')));
                s.onerror = () => reject(new Error('Unable to load HLS engine'));
                document.head.appendChild(s);
            }).catch((err) => {
                hlsLoadPromise = null;
                throw err;
            });
        }
        return hlsLoadPromise;
    }

    function fmtTime(sec) {
        const s = Math.max(0, Math.floor(Number(sec) || 0));
        const h = Math.floor(s / 3600);
        const m = Math.floor((s % 3600) / 60);
        const rem = s % 60;
        return h > 0
            ? `${h}:${String(m).padStart(2, '0')}:${String(rem).padStart(2, '0')}`
            : `${m}:${String(rem).padStart(2, '0')}`;
    }

    function isHlsSource(item) {
        const url = String(item?.hls_url || item?.stream_url || '');
        const fmt = String(item?.format || '').toLowerCase();
        const st = String(item?.source_type || '').toLowerCase();
        return fmt === 'm3u8' || st.includes('hls') || /\/api\/(?:xhamster\/)?hls\b|\.m3u8(?:$|\?)/i.test(url);
    }

    function detectSlowNetwork() {
        const conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
        if (!conn) return false;
        if (conn.saveData) return true;
        if (['slow-2g', '2g', '3g'].includes(String(conn.effectiveType || '').toLowerCase())) return true;
        return typeof conn.downlink === 'number' && conn.downlink > 0 && conn.downlink < 2.2;
    }

    function parseQualityHeight(item) {
        if (Number(item?.height) > 0) return Number(item.height);
        const text = `${item?.quality || ''} ${item?.label || ''}`;
        const m = text.match(/(\d{3,4})p/i);
        return m ? Number(m[1]) : 720;
    }

    class HoaProPlayer {
        constructor(containerEl, options = {}) {
            injectStylesOnce();
            this.root = containerEl;
            this.options = options;
            this.hls = null;
            this.qualities = [];
            this.activeIndex = 0;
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
                <div class="hoa-vp-spinner"></div>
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
                            <span class="hoa-vp-qpill" data-vp="qpill" style="display:none;">HD</span>
                            <button type="button" class="hoa-vp-btn" data-vp="settings" title="Quality, Speed & Options" aria-label="Settings">${ICONS.gear}</button>
                            <button type="button" class="hoa-vp-btn" data-vp="fs" title="Fullscreen (F)" aria-label="Fullscreen">${ICONS.fsEnter}</button>
                        </div>
                    </div>
                </div>
            `);

            this.els = {
                title: this.root.querySelector('[data-vp="title"]'),
                buf: this.root.querySelector('[data-vp="buf"]'),
                plat: this.root.querySelector('[data-vp="plat"]'),
                mode: this.root.querySelector('[data-vp="mode"]'),
                hint: this.root.querySelector('[data-vp="hint"]'),
                hintText: this.root.querySelector('[data-vp="hint-text"]'),
                hintBtn: this.root.querySelector('[data-vp="hint-btn"]'),
                resume: this.root.querySelector('[data-vp="resume"]'),
                resumeText: this.root.querySelector('[data-vp="resume-text"]'),
                resumeGo: this.root.querySelector('[data-vp="resume-go"]'),
                resumeX: this.root.querySelector('[data-vp="resume-x"]'),
                qpill: this.root.querySelector('[data-vp="qpill"]'),
                fit: this.root.querySelector('[data-vp="fit"]'),
                sleep: this.root.querySelector('[data-vp="sleep"]'),
                shot: this.root.querySelector('[data-vp="shot"]'),
                centerPlay: this.root.querySelector('[data-vp="center-play"]'),
                rippleLeft: this.root.querySelector('[data-vp="ripple-left"]'),
                rippleRight: this.root.querySelector('[data-vp="ripple-right"]'),
                toast: this.root.querySelector('[data-vp="toast"]'),
                errorBox: this.root.querySelector('[data-vp="error"]'),
                errMsg: this.root.querySelector('[data-vp="err-msg"]'),
                retry: this.root.querySelector('[data-vp="retry"]'),
                menu: this.root.querySelector('[data-vp="menu"]'),
                progress: this.root.querySelector('[data-vp="progress"]'),
                buffered: this.root.querySelector('[data-vp="buffered"]'),
                played: this.root.querySelector('[data-vp="played"]'),
                tip: this.root.querySelector('[data-vp="tip"]'),
                play: this.root.querySelector('[data-vp="play"]'),
                back10: this.root.querySelector('[data-vp="back10"]'),
                fwd10: this.root.querySelector('[data-vp="fwd10"]'),
                mute: this.root.querySelector('[data-vp="mute"]'),
                vol: this.root.querySelector('[data-vp="vol"]'),
                time: this.root.querySelector('[data-vp="time"]'),
                quality: this.root.querySelector('[data-vp="quality"]'),
                speed: this.root.querySelector('[data-vp="speed"]'),
                loop: this.root.querySelector('[data-vp="loop"]'),
                pip: this.root.querySelector('[data-vp="pip"]'),
                pipM: this.root.querySelector('[data-vp="pip-m"]'),
                dl: this.root.querySelector('[data-vp="dl"]'),
                dlM: this.root.querySelector('[data-vp="dl-m"]'),
                settings: this.root.querySelector('[data-vp="settings"]'),
                fs: this.root.querySelector('[data-vp="fs"]'),
            };
        }

        _bind() {
            const v = this.video;
            const hideDelay = () => (this.isTouchDevice ? 2200 : 2600);
            const scheduleHide = () => {
                clearTimeout(this.idleTimer);
                if (!v.paused && !this.els.menu.classList.contains('open')) {
                    this.idleTimer = setTimeout(() => this.root.classList.add('is-idle'), hideDelay());
                }
            };
            const wake = () => {
                this.root.classList.remove('is-idle');
                scheduleHide();
            };
            const closeMenu = () => {
                this.els.menu.classList.remove('open');
                this.els.settings.classList.remove('active');
            };
            const togglePlay = () => (v.paused ? v.play().catch(() => {}) : v.pause());

            this.root.addEventListener('mousemove', () => {
                if (!this.isTouchDevice) wake();
            });

            // Mobile/Touch: 1st tap shows/hides controls (never covers video persistently!), double-tap left/right skips ±10s
            v.addEventListener('click', (e) => {
                if (this.els.menu.classList.contains('open')) {
                    closeMenu();
                    return;
                }
                if (!this.isTouchDevice) {
                    togglePlay();
                    return;
                }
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

                if (v.paused) {
                    togglePlay();
                } else if (this.root.classList.contains('is-idle')) {
                    wake();
                } else {
                    clearTimeout(this.idleTimer);
                    this.root.classList.add('is-idle');
                }
            });

            v.addEventListener('dblclick', (e) => {
                if (this.isTouchDevice) return;
                e.preventDefault();
                this.toggleFullscreen();
            });

            this.els.play.addEventListener('click', () => { togglePlay(); wake(); });
            this.els.centerPlay.addEventListener('click', () => { togglePlay(); wake(); });

            v.addEventListener('play', () => {
                v.preload = 'auto';
                this.root.classList.add('is-playing');
                this.els.play.innerHTML = ICONS.pause;
                this.els.centerPlay.innerHTML = ICONS.centerPause;
                // Auto-hide quickly on mobile when playback starts so video is unobstructed
                clearTimeout(this.idleTimer);
                this.idleTimer = setTimeout(() => {
                    if (!v.paused && !this.els.menu.classList.contains('open')) {
                        this.root.classList.add('is-idle');
                    }
                }, this.isTouchDevice ? 900 : 2200);
            });
            v.addEventListener('pause', () => {
                this.root.classList.remove('is-playing', 'is-idle');
                this.els.play.innerHTML = ICONS.play;
                this.els.centerPlay.innerHTML = ICONS.centerPlay;
                clearTimeout(this.idleTimer);
            });
            v.addEventListener('waiting', () => {
                this.root.classList.add('is-buffering');
                this._handleNetworkStall();
            });
            v.addEventListener('playing', () => this.root.classList.remove('is-buffering'));
            v.addEventListener('canplay', () => this.root.classList.remove('is-buffering'));
            v.addEventListener('ended', () => {
                this.root.classList.remove('is-playing', 'is-idle');
                this.els.play.innerHTML = ICONS.play;
                this.els.centerPlay.innerHTML = ICONS.centerPlay;
            });
            v.addEventListener('error', () => {
                this.root.classList.remove('is-buffering');
                this.els.errMsg.textContent = 'Playback failed or signed token expired. Try another quality or retry.';
                this.els.errorBox.classList.add('show');
            });

            v.addEventListener('timeupdate', () => {
                const dur = Number.isFinite(v.duration) && v.duration > 0 ? v.duration : 0;
                const pct = dur > 0 ? Math.min(100, (v.currentTime / dur) * 100) : 0;
                this.els.played.style.width = `${pct.toFixed(2)}%`;
                this.els.time.textContent = this.showRemaining && dur > 0
                    ? `-${fmtTime(dur - v.currentTime)} / ${fmtTime(dur)}`
                    : `${fmtTime(v.currentTime)} / ${fmtTime(dur)}`;
                if (v.buffered.length > 0 && dur > 0) {
                    const end = v.buffered.end(v.buffered.length - 1);
                    this.els.buffered.style.width = `${Math.min(100, (end / dur) * 100).toFixed(2)}%`;
                    const ahead = Math.max(0, Math.floor(end - v.currentTime));
                    if (this.els.buf) {
                        this.els.buf.style.display = '';
                        this.els.buf.textContent = `BUF ${ahead}s`;
                        this.els.buf.dataset.health = ahead >= 8 ? 'ok' : (ahead >= 3 ? 'warn' : 'low');
                    }
                }
                if (this.resumeKey && dur > 45 && v.currentTime > 12 && Date.now() - this.lastResumeSaveAt > 4000) {
                    this.lastResumeSaveAt = Date.now();
                    try {
                        if (v.currentTime / dur < 0.94) {
                            localStorage.setItem(this.resumeKey, String(Math.floor(v.currentTime)));
                        } else {
                            localStorage.removeItem(this.resumeKey);
                        }
                    } catch {}
                }
            });
            this.els.time.title = 'Click to toggle elapsed / remaining time';
            this.els.time.style.cursor = 'pointer';
            this.els.time.addEventListener('click', (e) => {
                e.stopPropagation();
                this.showRemaining = !this.showRemaining;
                const dur = Number.isFinite(v.duration) && v.duration > 0 ? v.duration : 0;
                this.els.time.textContent = this.showRemaining && dur > 0
                    ? `-${fmtTime(dur - v.currentTime)} / ${fmtTime(dur)}`
                    : `${fmtTime(v.currentTime)} / ${fmtTime(dur)}`;
            });

            // Unified mouse + touch scrubbing
            const updateTip = (clientX) => {
                const rect = this.els.progress.getBoundingClientRect();
                const ratio = Math.max(0, Math.min(1, (clientX - rect.left) / Math.max(1, rect.width)));
                this.els.tip.style.left = `${(ratio * 100).toFixed(1)}%`;
                this.els.tip.textContent = Number.isFinite(v.duration) && v.duration > 0 ? fmtTime(ratio * v.duration) : '0:00';
                return ratio;
            };
            const scrubAt = (clientX) => {
                const ratio = updateTip(clientX);
                if (Number.isFinite(v.duration) && v.duration > 0) {
                    v.currentTime = ratio * v.duration;
                }
            };
            let scrubbing = false;
            const startScrub = (clientX) => {
                scrubbing = true;
                this.els.progress.classList.add('is-scrubbing');
                wake();
                scrubAt(clientX);
            };
            const stopScrub = () => {
                if (!scrubbing) return;
                scrubbing = false;
                this.els.progress.classList.remove('is-scrubbing');
                scheduleHide();
            };

            this.els.progress.addEventListener('mousedown', (e) => startScrub(e.clientX));
            window.addEventListener('mousemove', (e) => { if (scrubbing) scrubAt(e.clientX); });
            window.addEventListener('mouseup', stopScrub);
            this.els.progress.addEventListener('mousemove', (e) => updateTip(e.clientX));

            this.els.progress.addEventListener('touchstart', (e) => {
                if (e.touches[0]) startScrub(e.touches[0].clientX);
            }, { passive: true });
            this.els.progress.addEventListener('touchmove', (e) => {
                if (scrubbing && e.touches[0]) {
                    e.preventDefault();
                    scrubAt(e.touches[0].clientX);
                }
            }, { passive: false });
            window.addEventListener('touchend', stopScrub);

            // Settings popover toggle
            this.els.settings.addEventListener('click', (e) => {
                e.stopPropagation();
                const open = this.els.menu.classList.toggle('open');
                this.els.settings.classList.toggle('active', open);
                if (open) {
                    clearTimeout(this.idleTimer);
                    this.root.classList.remove('is-idle');
                } else {
                    scheduleHide();
                }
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
                    this.sleepTimer = setTimeout(() => {
                        v.pause();
                        this.showToast('Sleep timer paused video');
                        this.els.sleep.value = '0';
                    }, mins * 60000);
                    this.showToast(`Sleep timer: ${mins}m`);
                } else {
                    this.showToast('Sleep timer off');
                }
                closeMenu();
            });
            this.els.shot.addEventListener('click', () => {
                try {
                    if (!v.videoWidth || !v.videoHeight) throw new Error('No frame');
                    const c = document.createElement('canvas');
                    c.width = v.videoWidth;
                    c.height = v.videoHeight;
                    c.getContext('2d').drawImage(v, 0, 0, c.width, c.height);
                    const a = document.createElement('a');
                    a.href = c.toDataURL('image/png');
                    a.download = `hoa-frame-${Math.floor(v.currentTime || 0)}s.png`;
                    a.click();
                    this.showToast('Screenshot saved');
                } catch {
                    this.showToast('Screenshot blocked by source CORS');
                }
                closeMenu();
            });
            this.els.resumeGo.addEventListener('click', (e) => {
                e.stopPropagation();
                if (this.resumeTimePending > 0) {
                    try { v.currentTime = this.resumeTimePending; } catch {}
                    v.play().catch(() => {});
                    this.showToast(`Resumed at ${fmtTime(this.resumeTimePending)}`);
                }
                this.els.resume.classList.remove('show');
            });
            this.els.resumeX.addEventListener('click', (e) => {
                e.stopPropagation();
                this.els.resume.classList.remove('show');
            });
            this.els.loop.addEventListener('click', () => {
                v.loop = !v.loop;
                this.els.loop.textContent = v.loop ? 'On' : 'Off';
                this.els.loop.classList.toggle('active', v.loop);
                this.showToast(v.loop ? 'Loop On' : 'Loop Off');
            });
            this.els.quality.addEventListener('change', () => {
                const val = this.els.quality.value;
                if (val.startsWith('hls:') && this.hls) {
                    const level = Number(val.slice(4));
                    this.hls.currentLevel = level;
                    this.showToast(level === -1 ? 'Auto Quality (ABR)' : 'Switched HLS Quality');
                } else {
                    const idx = Number(val);
                    if (Number.isInteger(idx) && this.qualities[idx]) {
                        this.switchQuality(idx);
                    }
                }
                closeMenu();
            });

            const togglePip = async () => {
                try {
                    if (document.pictureInPictureElement === v) {
                        await document.exitPictureInPicture();
                    } else if (document.pictureInPictureEnabled) {
                        await v.requestPictureInPicture();
                    }
                } catch {}
                closeMenu();
            };
            this.els.pip.addEventListener('click', togglePip);
            this.els.pipM.addEventListener('click', togglePip);

            const triggerDownload = () => {
                const active = this.qualities[this.activeIndex];
                if (typeof this.options.onDownload === 'function' && active) {
                    this.options.onDownload(active);
                } else if (active?.download_url) {
                    window.open(active.download_url, '_blank', 'noopener');
                }
                closeMenu();
            };
            this.els.dl.addEventListener('click', triggerDownload);
            this.els.dlM.addEventListener('click', triggerDownload);

            this.els.fs.addEventListener('click', () => this.toggleFullscreen());
            document.addEventListener('fullscreenchange', () => {
                const isFs = Boolean(document.fullscreenElement);
                this.els.fs.innerHTML = isFs ? ICONS.fsExit : ICONS.fsEnter;
                if (!isFs && screen.orientation?.unlock) {
                    try { screen.orientation.unlock(); } catch {}
                }
            });

            this.els.retry.addEventListener('click', () => this.switchQuality(this.activeIndex, v.currentTime || 0, true));
            this.els.hintBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                const lowerIdx = this._findLowerQualityIndex();
                this.els.hint.classList.remove('show');
                if (lowerIdx !== null) {
                    this.switchQuality(lowerIdx, v.currentTime || 0, true);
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
                else if (e.key === '>') {
                    const next = Math.min(2, (Math.round((v.playbackRate + 0.25) * 4) / 4));
                    v.playbackRate = next;
                    this.els.speed.value = String(next);
                    this._updateQualityPill();
                    this.showToast(`Speed ${next}x`);
                } else if (e.key === '<') {
                    const next = Math.max(0.5, (Math.round((v.playbackRate - 0.25) * 4) / 4));
                    v.playbackRate = next;
                    this.els.speed.value = String(next);
                    this._updateQualityPill();
                    this.showToast(`Speed ${next}x`);
                } else if (/^[0-9]$/.test(e.key) && Number.isFinite(v.duration) && v.duration > 0) {
                    e.preventDefault();
                    v.currentTime = (Number(e.key) / 10) * v.duration;
                    this.showToast(`Jump ${Number(e.key) * 10}%`);
                }
                else if (e.key === 'Escape') { closeMenu(); }
            });
            this.root.addEventListener('wheel', (e) => {
                if (this.isTouchDevice || this.els.menu.contains(e.target)) return;
                if (!document.fullscreenElement && !this.options.embed) return;
                e.preventDefault();
                const nextVol = Math.max(0, Math.min(1, Math.round((v.volume + (e.deltaY < 0 ? 0.05 : -0.05)) * 20) / 20));
                v.volume = nextVol;
                v.muted = nextVol === 0;
                this.els.vol.value = String(nextVol);
                this.els.mute.innerHTML = v.muted ? ICONS.volOff : ICONS.volOn;
                this.showToast(`Volume ${Math.round(nextVol * 100)}%`);
            }, { passive: false });
        }

        skip(delta, showRipple = false) {
            const dur = Number.isFinite(this.video.duration) ? this.video.duration : Infinity;
            this.video.currentTime = Math.max(0, Math.min(dur, (this.video.currentTime || 0) + delta));
            if (showRipple) {
                const el = delta < 0 ? this.els.rippleLeft : this.els.rippleRight;
                el.textContent = `${delta > 0 ? '+' : ''}${delta}s`;
                el.classList.add('show');
                clearTimeout(this.rippleTimer);
                this.rippleTimer = setTimeout(() => {
                    this.els.rippleLeft.classList.remove('show');
                    this.els.rippleRight.classList.remove('show');
                }, 480);
            } else {
                this.showToast(`${delta > 0 ? '+' : ''}${delta}s`);
            }
        }

        showToast(msg) {
            this.els.toast.textContent = msg;
            this.els.toast.classList.add('show');
            clearTimeout(this.toastTimer);
            this.toastTimer = setTimeout(() => this.els.toast.classList.remove('show'), 950);
        }

        toggleFullscreen() {
            if (document.fullscreenElement) {
                document.exitFullscreen().catch(() => {});
                if (screen.orientation?.unlock) {
                    try { screen.orientation.unlock(); } catch {}
                }
            } else if (this.root.requestFullscreen) {
                this.root.requestFullscreen().then(() => {
                    if (this.isTouchDevice && screen.orientation?.lock) {
                        screen.orientation.lock('landscape').catch(() => {});
                    }
                }).catch(() => {});
            } else if (this.video.webkitEnterFullscreen) {
                this.video.webkitEnterFullscreen();
            }
        }

        _findLowerQualityIndex() {
            if (this.qualities.length <= 1) return null;
            const currentHeight = parseQualityHeight(this.qualities[this.activeIndex]);
            let bestIdx = null;
            let bestHeight = -1;
            this.qualities.forEach((q, idx) => {
                if (idx === this.activeIndex) return;
                const h = parseQualityHeight(q);
                if (h < currentHeight && h > bestHeight) {
                    bestHeight = h;
                    bestIdx = idx;
                }
            });
            return bestIdx;
        }

        _pickSmartStartIndex(preferredIndex) {
            if (!detectSlowNetwork() || this.options.respectPreferredQuality) {
                return Math.max(0, Math.min(this.qualities.length - 1, preferredIndex));
            }
            // On slow networks prefer adaptive HLS, else 360p/480p instead of choking on 1080p
            const hlsIdx = this.qualities.findIndex((q) => isHlsSource(q));
            if (hlsIdx !== -1) return hlsIdx;

            let bestIdx = preferredIndex;
            let bestDiff = Infinity;
            this.qualities.forEach((q, idx) => {
                const h = parseQualityHeight(q);
                if (h <= 480) {
                    const diff = Math.abs(480 - h);
                    if (diff < bestDiff) {
                        bestDiff = diff;
                        bestIdx = idx;
                    }
                }
            });
            return Math.max(0, Math.min(this.qualities.length - 1, bestIdx));
        }

        _bufferedAheadSeconds() {
            const v = this.video;
            for (let i = 0; i < v.buffered.length; i++) {
                if (v.buffered.start(i) <= v.currentTime && v.buffered.end(i) >= v.currentTime) {
                    return Math.max(0, v.buffered.end(i) - v.currentTime);
                }
            }
            return 0;
        }

        _handleNetworkStall() {
            const now = Date.now();
            this.stallTimestamps = this.stallTimestamps.filter((t) => now - t < 15000);
            this.stallTimestamps.push(now);

            const lowerIdx = this._findLowerQualityIndex();
            if (lowerIdx !== null && this.stallTimestamps.length >= 2) {
                const qLabel = this.qualities[lowerIdx].label || String(this.qualities[lowerIdx].quality || 'lower').toUpperCase();
                this.els.hintText.textContent = 'Slow network?';
                this.els.hintBtn.textContent = `Switch to ${qLabel}`;
                this.els.hint.classList.add('show');
                clearTimeout(this.hintTimer);
                this.hintTimer = setTimeout(() => this.els.hint.classList.remove('show'), 9500);
            }

            // Prebuffer cushion guard: prevent 1s play / buffer flicker on repeated stalls
            if (this.stallTimestamps.length >= 3 && !this.video.paused && !this.prebufferHoldTimer) {
                const v = this.video;
                v.pause();
                this.showToast('Buffering cushion for smooth play...');
                const holdStart = Date.now();
                this.prebufferHoldTimer = setInterval(() => {
                    const ahead = this._bufferedAheadSeconds();
                    const waited = Date.now() - holdStart;
                    if (ahead >= 6 || waited >= 5500 || v.ended) {
                        clearInterval(this.prebufferHoldTimer);
                        this.prebufferHoldTimer = null;
                        this.stallTimestamps = [];
                        v.play().catch(() => {});
                    }
                }, 400);
            }
        }

        destroyHls() {
            if (this.hlsRetryTimer) {
                clearTimeout(this.hlsRetryTimer);
                this.hlsRetryTimer = null;
            }
            if (this.prebufferHoldTimer) {
                clearInterval(this.prebufferHoldTimer);
                this.prebufferHoldTimer = null;
            }
            if (this.hls) {
                try { this.hls.destroy(); } catch {}
                this.hls = null;
            }
        }

        _updateQualityPill() {
            if (!this.els.qpill) return;
            const item = this.qualities[this.activeIndex];
            if (!item) { this.els.qpill.style.display = 'none'; return; }
            const q = String(item.quality || (isHlsSource(item) ? 'AUTO' : 'HD')).toUpperCase().slice(0, 6);
            const spd = this.video.playbackRate !== 1 ? ` ${this.video.playbackRate}x` : '';
            this.els.qpill.textContent = `${q}${spd}`;
            this.els.qpill.style.display = '';
        }

        stop() {
            this.destroyHls();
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

        load({ title, platform, poster, qualities = [], preferredIndex = 0, autoplay = true, showDownload = true }) {
            this.qualities = Array.isArray(qualities) ? qualities.filter((q) => q && (q.stream_url || q.hls_url)) : [];
            if (this.qualities.length === 0) return;

            this.els.title.textContent = title || 'Video Player';
            if (platform) {
                this.els.plat.textContent = platform;
                this.els.plat.style.display = '';
            } else {
                this.els.plat.style.display = 'none';
            }
            if (poster) this.video.poster = poster;
            const hasDl = showDownload && this.qualities.some((q) => q.download_url);
            this.els.dl.style.display = hasDl ? '' : 'none';
            this.els.dlM.style.display = hasDl ? '' : 'none';

            this._renderQualityOptions();
            this.stallTimestamps = [];
            const smartIdx = this._pickSmartStartIndex(preferredIndex);
            if (smartIdx !== preferredIndex && this.qualities[smartIdx]) {
                this.showToast(`Smooth mode: ${this.qualities[smartIdx].quality || 'Auto'}`);
            }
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
            this.switchQuality(smartIdx, 0, autoplay);
        }

        _renderQualityOptions() {
            this.els.quality.innerHTML = '';
            this.qualities.forEach((q, idx) => {
                const opt = document.createElement('option');
                opt.value = String(idx);
                opt.textContent = q.label || String(q.quality || `Stream ${idx + 1}`).toUpperCase();
                this.els.quality.appendChild(opt);
            });
            this.els.quality.style.display = this.qualities.length > 0 ? '' : 'none';
        }

        async switchQuality(index, resumeTime = null, shouldPlay = null) {
            const item = this.qualities[index];
            if (!item) return;
            const prevTime = resumeTime !== null ? resumeTime : (this.video.currentTime || 0);
            const wasPlaying = shouldPlay !== null ? shouldPlay : !this.video.paused;

            this.activeIndex = index;
            this.els.quality.value = String(index);
            this.els.errorBox.classList.remove('show');
            this.root.classList.add('is-buffering');
            this.destroyHls();

            const srcUrl = item.hls_url && isHlsSource(item) ? item.hls_url : (item.stream_url || item.hls_url);
            const useHls = isHlsSource(item);
            this.els.mode.textContent = useHls ? 'HLS' : String(item.format || 'MP4').toUpperCase();
            this._updateQualityPill();

            const finalizeSeekPlay = () => {
                if (prevTime > 0.5 && Number.isFinite(this.video.duration) && prevTime < this.video.duration) {
                    try { this.video.currentTime = prevTime; } catch {}
                }
                if (wasPlaying) this.video.play().catch(() => {});
                this.root.classList.remove('is-buffering');
            };

            if (useHls && !this.video.canPlayType('application/vnd.apple.mpegurl')) {
                try {
                    const HlsLib = await ensureHlsLoaded();
                    if (HlsLib && HlsLib.isSupported()) {
                        const slow = detectSlowNetwork();
                        this.hlsRetryCount = 0;
                        this.hls = new HlsLib({
                            enableWorker: true,
                            lowLatencyMode: false,
                            startLevel: -1,
                            abrEwmaDefaultEstimate: slow ? 350000 : 800000,
                            abrBandWidthFactor: 0.75,
                            abrBandWidthUpFactor: 0.5,
                            maxBufferLength: 60,
                            maxMaxBufferLength: 120,
                            maxBufferSize: 60 * 1000 * 1000,
                            backBufferLength: 30,
                            manifestLoadingMaxRetry: 4,
                            fragLoadingTimeOut: 25000,
                            fragLoadingMaxRetry: 6,
                            fragLoadingRetryDelay: 800,
                        });
                        this.hls.loadSource(srcUrl);
                        this.hls.attachMedia(this.video);
                        this.hls.on(HlsLib.Events.MANIFEST_PARSED, (_e, data) => {
                            if (data?.levels?.length > 1 && this.qualities.length <= 1) {
                                this.els.quality.innerHTML = '<option value="hls:-1">Auto (ABR)</option>';
                                data.levels.forEach((lvl, li) => {
                                    const o = document.createElement('option');
                                    o.value = `hls:${li}`;
                                    o.textContent = lvl.height ? `${lvl.height}p HLS` : `Level ${li + 1}`;
                                    this.els.quality.appendChild(o);
                                });
                            }
                            finalizeSeekPlay();
                        });
                        this.hls.on(HlsLib.Events.ERROR, (_e, data) => {
                            if (data?.fatal) {
                                if (data.type === HlsLib.ErrorTypes.NETWORK_ERROR && this.hlsRetryCount < 3) {
                                    this.hlsRetryCount++;
                                    const delay = this.hlsRetryCount * 800;
                                    this.showToast(`Reconnecting (${this.hlsRetryCount}/3)...`);
                                    clearTimeout(this.hlsRetryTimer);
                                    this.hlsRetryTimer = setTimeout(() => this.hls?.startLoad(), delay);
                                    return;
                                }
                                if (data.type === HlsLib.ErrorTypes.MEDIA_ERROR && this.hlsRetryCount < 2) {
                                    this.hlsRetryCount++;
                                    this.hls.recoverMediaError();
                                    return;
                                }
                                this.root.classList.remove('is-buffering');
                                this.els.errMsg.textContent = 'HLS stream interrupted. Click Retry or choose another quality.';
                                this.els.errorBox.classList.add('show');
                            }
                        });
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
