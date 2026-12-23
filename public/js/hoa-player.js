(() => {
    const HLS_SCRIPT_SRC = '/vendor/hls/hls.min.js';
    let hlsLoadPromise = null;

    function injectStylesOnce() {
        if (document.getElementById('hoa-player-styles')) return;
        const style = document.createElement('style');
        style.id = 'hoa-player-styles';
        style.textContent = `
            .hoa-vp {
                position: relative;
                width: 100%;
                aspect-ratio: 16 / 9;
                max-height: 460px;
                background: #030712;
                border-radius: 14px;
                overflow: hidden;
                border: 1px solid rgba(148, 163, 184, 0.22);
                box-shadow: 0 18px 45px rgba(0, 0, 0, 0.55);
                user-select: none;
                font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            }
            .hoa-vp.is-embed {
                aspect-ratio: auto;
                max-height: none;
                height: 100%;
                border-radius: 0;
                border: none;
            }
            .hoa-vp:fullscreen, .hoa-vp:-webkit-full-screen {
                width: 100vw;
                height: 100vh;
                max-height: none;
                border-radius: 0;
            }
            .hoa-vp video {
                width: 100%;
                height: 100%;
                max-height: none !important;
                display: block !important;
                object-fit: contain;
                background: #000;
                border: none !important;
                border-radius: 0 !important;
            }
            .hoa-vp-top {
                position: absolute;
                top: 0; left: 0; right: 0;
                padding: 10px 14px 26px;
                background: linear-gradient(180deg, rgba(2, 6, 23, 0.85), transparent);
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
                z-index: 6;
                pointer-events: none;
                transition: opacity 0.22s ease;
            }
            .hoa-vp-title {
                color: #f8fafc;
                font-size: 0.84rem;
                font-weight: 700;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                text-shadow: 0 1px 4px rgba(0,0,0,0.8);
            }
            .hoa-vp-badges {
                display: flex;
                align-items: center;
                gap: 6px;
                flex-shrink: 0;
            }
            .hoa-vp-badge {
                font-size: 0.68rem;
                font-weight: 800;
                padding: 2px 7px;
                border-radius: 999px;
                background: rgba(59, 130, 246, 0.28);
                border: 1px solid rgba(96, 165, 250, 0.45);
                color: #bfdbfe;
                text-transform: uppercase;
                letter-spacing: 0.04em;
            }
            .hoa-vp-badge.hls {
                background: rgba(16, 185, 129, 0.24);
                border-color: rgba(52, 211, 153, 0.45);
                color: #6ee7b7;
            }
            .hoa-vp-center-btn {
                position: absolute;
                top: 50%; left: 50%;
                transform: translate(-50%, -50%);
                width: 64px; height: 64px;
                border-radius: 999px;
                border: 1px solid rgba(255, 255, 255, 0.25);
                background: rgba(15, 23, 42, 0.78);
                backdrop-filter: blur(8px);
                color: #fff;
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                z-index: 6;
                transition: transform 0.16s ease, opacity 0.2s ease, background 0.16s ease;
                padding: 0;
            }
            .hoa-vp-center-btn:hover {
                background: rgba(59, 130, 246, 0.9);
                transform: translate(-50%, -50%) scale(1.06);
            }
            .hoa-vp.is-playing .hoa-vp-center-btn {
                opacity: 0;
                pointer-events: none;
            }
            .hoa-vp-spinner {
                position: absolute;
                top: 50%; left: 50%;
                transform: translate(-50%, -50%);
                width: 44px; height: 44px;
                border: 3px solid rgba(255, 255, 255, 0.2);
                border-top-color: #3b82f6;
                border-radius: 999px;
                z-index: 7;
                display: none;
                animation: hoaVpSpin 0.8s linear infinite;
                pointer-events: none;
            }
            .hoa-vp.is-buffering .hoa-vp-spinner { display: block; }
            .hoa-vp.is-buffering .hoa-vp-center-btn { opacity: 0; }
            @keyframes hoaVpSpin { to { transform: translate(-50%, -50%) rotate(360deg); } }

            .hoa-vp-toast {
                position: absolute;
                top: 50%; left: 50%;
                transform: translate(-50%, -50%);
                padding: 7px 14px;
                border-radius: 999px;
                background: rgba(2, 6, 23, 0.82);
                border: 1px solid rgba(148, 163, 184, 0.25);
                color: #fff;
                font-size: 0.82rem;
                font-weight: 700;
                z-index: 8;
                opacity: 0;
                pointer-events: none;
                transition: opacity 0.18s ease;
            }
            .hoa-vp-toast.show { opacity: 1; }

            .hoa-vp-error {
                position: absolute;
                inset: 0;
                background: rgba(2, 6, 23, 0.9);
                display: none;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                gap: 10px;
                padding: 20px;
                text-align: center;
                z-index: 9;
                color: #fecaca;
                font-size: 0.88rem;
            }
            .hoa-vp-error.show { display: flex; }

            .hoa-vp-controls {
                position: absolute;
                left: 0; right: 0; bottom: 0;
                padding: 26px 12px 10px;
                background: linear-gradient(0deg, rgba(2, 6, 23, 0.94) 30%, rgba(2, 6, 23, 0.55) 75%, transparent);
                display: flex;
                flex-direction: column;
                gap: 7px;
                z-index: 7;
                transition: opacity 0.22s ease, transform 0.22s ease;
            }
            .hoa-vp.is-playing.is-idle .hoa-vp-controls,
            .hoa-vp.is-playing.is-idle .hoa-vp-top {
                opacity: 0;
                pointer-events: none;
            }

            .hoa-vp-progress {
                position: relative;
                width: 100%;
                height: 14px;
                display: flex;
                align-items: center;
                cursor: pointer;
                touch-action: none;
            }
            .hoa-vp-track {
                position: relative;
                width: 100%;
                height: 5px;
                border-radius: 999px;
                background: rgba(255, 255, 255, 0.22);
                overflow: hidden;
                transition: height 0.14s ease;
            }
            .hoa-vp-progress:hover .hoa-vp-track { height: 7px; }
            .hoa-vp-buffered {
                position: absolute; left: 0; top: 0; bottom: 0; width: 0%;
                background: rgba(255, 255, 255, 0.35);
            }
            .hoa-vp-played {
                position: absolute; left: 0; top: 0; bottom: 0; width: 0%;
                background: linear-gradient(90deg, #3b82f6, #10b981);
            }
            .hoa-vp-tip {
                position: absolute;
                bottom: 18px;
                transform: translateX(-50%);
                padding: 2px 7px;
                border-radius: 5px;
                background: #0f172a;
                border: 1px solid rgba(148, 163, 184, 0.35);
                color: #f8fafc;
                font-size: 0.72rem;
                font-weight: 700;
                pointer-events: none;
                display: none;
                white-space: nowrap;
            }
            .hoa-vp-progress:hover .hoa-vp-tip { display: block; }

            .hoa-vp-bar {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                flex-wrap: wrap;
            }
            .hoa-vp-left, .hoa-vp-right {
                display: flex;
                align-items: center;
                gap: 5px;
                min-width: 0;
            }
            .hoa-vp-btn {
                background: rgba(255, 255, 255, 0.08);
                border: 1px solid rgba(255, 255, 255, 0.14);
                color: #f1f5f9;
                border-radius: 7px;
                height: 30px;
                min-width: 30px;
                padding: 0 7px;
                font-size: 0.75rem;
                font-weight: 700;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 4px;
                cursor: pointer;
                transition: background 0.14s ease;
            }
            .hoa-vp-btn:hover { background: rgba(59, 130, 246, 0.45); border-color: rgba(96, 165, 250, 0.6); }
            .hoa-vp-time {
                color: #e2e8f0;
                font-size: 0.75rem;
                font-variant-numeric: tabular-nums;
                padding: 0 4px;
                white-space: nowrap;
            }
            .hoa-vp-vol {
                width: 64px;
                accent-color: #3b82f6;
                cursor: pointer;
            }
            .hoa-vp-select {
                background: rgba(15, 23, 42, 0.92);
                border: 1px solid rgba(148, 163, 184, 0.3);
                color: #f1f5f9;
                border-radius: 7px;
                height: 30px;
                padding: 0 7px;
                font-size: 0.74rem;
                font-weight: 600;
                outline: none;
                cursor: pointer;
            }
            @media (max-width: 560px) {
                .hoa-vp-vol, .hoa-vp-skip-btn { display: none; }
            }
        `;
        document.head.appendChild(style);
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
            this.video.preload = 'metadata';

            this.root.innerHTML = '';
            this.root.appendChild(this.video);

            this.root.insertAdjacentHTML('beforeend', `
                <div class="hoa-vp-top">
                    <div class="hoa-vp-title" data-vp="title">Video Player</div>
                    <div class="hoa-vp-badges">
                        <span class="hoa-vp-badge" data-vp="plat" style="display:none;"></span>
                        <span class="hoa-vp-badge hls" data-vp="mode">MP4</span>
                    </div>
                </div>
                <button type="button" class="hoa-vp-center-btn" data-vp="center-play" aria-label="Play Video">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4"/></svg>
                </button>
                <div class="hoa-vp-spinner"></div>
                <div class="hoa-vp-toast" data-vp="toast"></div>
                <div class="hoa-vp-error" data-vp="error">
                    <div data-vp="err-msg">Unable to load stream.</div>
                    <button type="button" class="hoa-vp-btn" data-vp="retry">Retry Stream</button>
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
                            <button type="button" class="hoa-vp-btn" data-vp="play" title="Play/Pause (Space)">▶</button>
                            <button type="button" class="hoa-vp-btn hoa-vp-skip-btn" data-vp="back10" title="Back 10s (J)">-10s</button>
                            <button type="button" class="hoa-vp-btn hoa-vp-skip-btn" data-vp="fwd10" title="Forward 10s (L)">+10s</button>
                            <button type="button" class="hoa-vp-btn" data-vp="mute" title="Mute (M)">🔊</button>
                            <input type="range" class="hoa-vp-vol" data-vp="vol" min="0" max="1" step="0.05" value="1" aria-label="Volume">
                            <span class="hoa-vp-time" data-vp="time">0:00 / 0:00</span>
                        </div>
                        <div class="hoa-vp-right">
                            <select class="hoa-vp-select" data-vp="quality" aria-label="Quality"></select>
                            <select class="hoa-vp-select" data-vp="speed" aria-label="Playback Speed">
                                <option value="0.5">0.5x</option>
                                <option value="0.75">0.75x</option>
                                <option value="1" selected>1x</option>
                                <option value="1.25">1.25x</option>
                                <option value="1.5">1.5x</option>
                                <option value="2">2x</option>
                            </select>
                            <button type="button" class="hoa-vp-btn" data-vp="pip" title="Picture in Picture">PiP</button>
                            <button type="button" class="hoa-vp-btn" data-vp="dl" title="Download" style="display:none;">⬇</button>
                            <button type="button" class="hoa-vp-btn" data-vp="fs" title="Fullscreen (F)">⛶</button>
                        </div>
                    </div>
                </div>
            `);

            this.els = {
                title: this.root.querySelector('[data-vp="title"]'),
                plat: this.root.querySelector('[data-vp="plat"]'),
                mode: this.root.querySelector('[data-vp="mode"]'),
                centerPlay: this.root.querySelector('[data-vp="center-play"]'),
                toast: this.root.querySelector('[data-vp="toast"]'),
                errorBox: this.root.querySelector('[data-vp="error"]'),
                errMsg: this.root.querySelector('[data-vp="err-msg"]'),
                retry: this.root.querySelector('[data-vp="retry"]'),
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
                pip: this.root.querySelector('[data-vp="pip"]'),
                dl: this.root.querySelector('[data-vp="dl"]'),
                fs: this.root.querySelector('[data-vp="fs"]'),
            };
        }

        _bind() {
            const v = this.video;
            const wake = () => {
                this.root.classList.remove('is-idle');
                clearTimeout(this.idleTimer);
                if (!v.paused) {
                    this.idleTimer = setTimeout(() => this.root.classList.add('is-idle'), 2600);
                }
            };
            this.root.addEventListener('mousemove', wake);
            this.root.addEventListener('touchstart', wake, { passive: true });

            const togglePlay = () => (v.paused ? v.play().catch(() => {}) : v.pause());
            this.els.play.addEventListener('click', togglePlay);
            this.els.centerPlay.addEventListener('click', togglePlay);
            v.addEventListener('click', togglePlay);
            v.addEventListener('dblclick', () => this.toggleFullscreen());

            v.addEventListener('play', () => {
                this.root.classList.add('is-playing');
                this.els.play.textContent = '⏸';
                wake();
            });
            v.addEventListener('pause', () => {
                this.root.classList.remove('is-playing', 'is-idle');
                this.els.play.textContent = '▶';
            });
            v.addEventListener('waiting', () => this.root.classList.add('is-buffering'));
            v.addEventListener('playing', () => this.root.classList.remove('is-buffering'));
            v.addEventListener('canplay', () => this.root.classList.remove('is-buffering'));
            v.addEventListener('ended', () => {
                this.root.classList.remove('is-playing', 'is-idle');
                this.els.play.textContent = '▶';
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
                this.els.time.textContent = `${fmtTime(v.currentTime)} / ${fmtTime(dur)}`;
                if (v.buffered.length > 0 && dur > 0) {
                    const end = v.buffered.end(v.buffered.length - 1);
                    this.els.buffered.style.width = `${Math.min(100, (end / dur) * 100).toFixed(2)}%`;
                }
            });

            const scrubAt = (clientX) => {
                const rect = this.els.progress.getBoundingClientRect();
                const ratio = Math.max(0, Math.min(1, (clientX - rect.left) / Math.max(1, rect.width)));
                if (Number.isFinite(v.duration) && v.duration > 0) {
                    v.currentTime = ratio * v.duration;
                }
            };
            let scrubbing = false;
            this.els.progress.addEventListener('mousedown', (e) => { scrubbing = true; scrubAt(e.clientX); });
            window.addEventListener('mousemove', (e) => { if (scrubbing) scrubAt(e.clientX); });
            window.addEventListener('mouseup', () => { scrubbing = false; });
            this.els.progress.addEventListener('mousemove', (e) => {
                const rect = this.els.progress.getBoundingClientRect();
                const ratio = Math.max(0, Math.min(1, (e.clientX - rect.left) / Math.max(1, rect.width)));
                this.els.tip.style.left = `${(ratio * 100).toFixed(1)}%`;
                this.els.tip.textContent = Number.isFinite(v.duration) && v.duration > 0 ? fmtTime(ratio * v.duration) : '0:00';
            });

            this.els.back10.addEventListener('click', () => this.skip(-10));
            this.els.fwd10.addEventListener('click', () => this.skip(10));
            this.els.mute.addEventListener('click', () => {
                v.muted = !v.muted;
                this.els.mute.textContent = v.muted || v.volume === 0 ? '🔇' : '🔊';
                this.showToast(v.muted ? 'Muted' : 'Unmuted');
            });
            this.els.vol.addEventListener('input', () => {
                v.volume = Number(this.els.vol.value);
                v.muted = v.volume === 0;
                this.els.mute.textContent = v.muted ? '🔇' : '🔊';
            });
            this.els.speed.addEventListener('change', () => {
                v.playbackRate = Number(this.els.speed.value) || 1;
                this.showToast(`Speed ${v.playbackRate}x`);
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
            });
            this.els.pip.addEventListener('click', async () => {
                try {
                    if (document.pictureInPictureElement === v) {
                        await document.exitPictureInPicture();
                    } else if (document.pictureInPictureEnabled) {
                        await v.requestPictureInPicture();
                    }
                } catch {}
            });
            this.els.fs.addEventListener('click', () => this.toggleFullscreen());
            this.els.retry.addEventListener('click', () => this.switchQuality(this.activeIndex, v.currentTime || 0, true));
            this.els.dl.addEventListener('click', () => {
                const active = this.qualities[this.activeIndex];
                if (typeof this.options.onDownload === 'function' && active) {
                    this.options.onDownload(active);
                } else if (active?.download_url) {
                    window.open(active.download_url, '_blank', 'noopener');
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
            });
        }

        skip(delta) {
            const dur = Number.isFinite(this.video.duration) ? this.video.duration : Infinity;
            this.video.currentTime = Math.max(0, Math.min(dur, (this.video.currentTime || 0) + delta));
            this.showToast((delta > 0 ? '+' : '') + delta + 's');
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
            } else if (this.root.requestFullscreen) {
                this.root.requestFullscreen().catch(() => {});
            } else if (this.video.webkitEnterFullscreen) {
                this.video.webkitEnterFullscreen();
            }
        }

        destroyHls() {
            if (this.hls) {
                try { this.hls.destroy(); } catch {}
                this.hls = null;
            }
        }

        stop() {
            this.destroyHls();
            this.video.pause();
            this.video.removeAttribute('src');
            this.video.load();
            this.els.errorBox.classList.remove('show');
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
            this.els.dl.style.display = showDownload && this.qualities.some((q) => q.download_url) ? '' : 'none';

            this._renderQualityOptions();
            const safeIdx = Math.max(0, Math.min(this.qualities.length - 1, preferredIndex));
            this.switchQuality(safeIdx, 0, autoplay);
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
                        this.hls = new HlsLib({ enableWorker: true, lowLatencyMode: false });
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
