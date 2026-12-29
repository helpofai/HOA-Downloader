/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

/**
 * HOA Downloader — Built-in Real-Time Header Net Speed Meter
 *
 * Measures & displays network speed for every visitor (even on devices without
 * an OS status-bar speed indicator):
 *  1. Page load throughput  (PerformanceNavigationTiming + ResourceTiming)
 *  2. Active download/fetch (PerformanceObserver + window.hoaNetMeter.reportBytes)
 *  3. Idle link estimate    (navigator.connection when supported by browser)
 *  4. Click-to-test probe   (GET /api/network/ping + GET /api/network/probe)
 */
(() => {
    if (window.__hoaNetMeterBooted) return;
    window.__hoaNetMeterBooted = true;

    const AUTO_KEY = 'hoa_net_meter_auto';
    const POS_KEY = 'hoa_net_meter_pos';
    const SIZE_KEY = 'hoa_net_meter_size';
    const MIN_W = 170;
    const MIN_H = 118;

    function syncSizeClass(pop) {
        if (!pop || !pop.classList.contains('is-dragged')) return;
        const rect = pop.getBoundingClientRect();
        const w = rect.width;
        const h = rect.height;
        const isMini = w < 225 || h < 205;
        const isCompact = !isMini && (w < 270 || h < 268);
        const isTinyH = h < 140;
        pop.classList.toggle('is-mini', isMini);
        pop.classList.toggle('is-compact', isCompact);
        pop.classList.toggle('is-tiny-h', isTinyH);
    }
    const MAX_SAMPLES = 18;
    const ACTIVE_TTL_MS = 2800;

    const state = {
        mode: 'idle',          // 'load' | 'active' | 'probe' | 'link' | 'offline'
        bps: 0,                // bytes per second (latest displayed)
        pingMs: null,
        pageLoadMs: null,
        pageLoadBytes: 0,
        pageLoadBps: 0,
        activeBps: 0,
        activeAt: 0,
        activeLabel: 'Idle',
        lastProbeBps: 0,
        tickTimer: null,
        livePingTimer: null,
        samples: [],
        testing: false,
        reachable: navigator.onLine,
        retryTimer: null,
        bannerTimer: null,
        autoTimer: null,
        autoEnabled: localStorage.getItem(AUTO_KEY) === '1',
    };

    function isConnected() {
        return navigator.onLine && state.reachable;
    }

    function ensureNetBanner() {
        let el = document.getElementById('hoaNmNetBanner');
        if (!el && document.body) {
            el = document.createElement('div');
            el.id = 'hoaNmNetBanner';
            el.className = 'hoa-nm-net-banner';
            el.setAttribute('role', 'status');
            el.setAttribute('aria-live', 'polite');
            el.innerHTML = '<span class="hoa-nm-bdot" aria-hidden="true"></span><span data-nb-text></span>';
            document.body.appendChild(el);
        }
        return el;
    }

    function showNetBanner(kind, text, autoHideMs = 0) {
        const el = ensureNetBanner();
        if (!el) return;
        clearTimeout(state.bannerTimer);
        el.className = `hoa-nm-net-banner show ${kind === 'on' ? 'is-on' : 'is-off'}`;
        const label = el.querySelector('[data-nb-text]');
        if (label) label.textContent = text;
        if (autoHideMs > 0) {
            state.bannerTimer = setTimeout(() => {
                el.classList.remove('show');
            }, autoHideMs);
        }
    }

    function stopRecoveryLoop() {
        if (state.retryTimer) {
            clearInterval(state.retryTimer);
            state.retryTimer = null;
        }
    }

    function markOffline(reasonText) {
        const wasConnected = state.reachable;
        state.reachable = false;
        state.activeBps = 0;
        renderAll();
        showNetBanner('off', reasonText || (!navigator.onLine ? 'You are offline — waiting to reconnect...' : 'No internet connection — retrying every 5s...'));
        if (wasConnected || !state.retryTimer) {
            stopRecoveryLoop();
            state.retryTimer = setInterval(() => {
                if (!document.hidden) checkPing(3000);
            }, 5000);
        }
    }

    function markOnline(pingMs) {
        const wasDown = !state.reachable;
        state.reachable = true;
        if (pingMs !== null && Number.isFinite(pingMs)) state.pingMs = pingMs;
        stopRecoveryLoop();
        if (wasDown) {
            showNetBanner('on', `Back online${pingMs !== null ? ` (${pingMs} ms)` : ''}`, 2800);
        }
        renderAll();
    }

    async function checkPing(timeoutMs = 3000) {
        if (!navigator.onLine) {
            markOffline('You are offline — waiting to reconnect...');
            return false;
        }
        const ctrl = typeof AbortController === 'function' ? new AbortController() : null;
        const timer = ctrl ? setTimeout(() => ctrl.abort(), timeoutMs) : null;
        try {
            const t0 = performance.now();
            const res = await fetch(`${pingUrl}?_=${Date.now()}`, {
                cache: 'no-store',
                signal: ctrl ? ctrl.signal : undefined,
            });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            const rtt = Math.round(performance.now() - t0);
            markOnline(rtt);
            return true;
        } catch {
            markOffline(!navigator.onLine ? 'You are offline — waiting to reconnect...' : 'No internet connection — retrying every 5s...');
            return false;
        } finally {
            if (timer) clearTimeout(timer);
        }
    }

    const pingUrl = document.querySelector('[data-hoa-nm-ping]')?.dataset.hoaNmPing || '/api/network/ping';
    const probeUrl = document.querySelector('[data-hoa-nm-probe]')?.dataset.hoaNmProbe || '/api/network/probe';

    function fmtBytesPerSec(bps) {
        if (!Number.isFinite(bps) || bps <= 0) return '—';
        if (bps >= 1048576) return (bps / 1048576).toFixed(bps >= 10485760 ? 1 : 2) + ' MB/s';
        if (bps >= 1024) return (bps / 1024).toFixed(bps >= 102400 ? 0 : 1) + ' KB/s';
        return Math.round(bps) + ' B/s';
    }

    function fmtMbpsParts(bps) {
        if (!Number.isFinite(bps) || bps <= 0) return { val: '—', unit: 'Mbps' };
        const mbps = (bps * 8) / 1000000;
        if (mbps >= 1) return { val: mbps >= 100 ? mbps.toFixed(0) : mbps.toFixed(mbps >= 10 ? 1 : 2), unit: 'Mbps' };
        const kbps = (bps * 8) / 1000;
        return { val: Math.round(kbps).toString(), unit: 'Kbps' };
    }

    function qualityOf(bps, pingMs) {
        if (!isConnected()) return { label: navigator.onLine ? 'No Internet' : 'Offline', cls: 'off' };
        const mbps = (bps * 8) / 1000000;
        if (mbps >= 10 || (bps === 0 && pingMs !== null && pingMs < 90)) return { label: 'Fast', cls: 'ok' };
        if (mbps >= 2 || (bps === 0 && pingMs !== null && pingMs < 220)) return { label: 'Good', cls: 'good' };
        if (bps > 0 || pingMs !== null) return { label: 'Slow', cls: 'slow' };
        return { label: 'Ready', cls: 'good' };
    }

    function pushSample(bps) {
        if (!Number.isFinite(bps) || bps <= 0) return;
        state.samples.push(bps);
        if (state.samples.length > MAX_SAMPLES) state.samples.shift();
    }

    function getNavConnection() {
        return navigator.connection || navigator.mozConnection || navigator.webkitConnection || null;
    }

    function readLinkInfo() {
        const c = getNavConnection();
        if (!c) return null;
        const downlinkBps = Number(c.downlink) > 0 ? (Number(c.downlink) * 1000000) / 8 : 0;
        return {
            bps: downlinkBps,
            rtt: Number(c.rtt) > 0 ? Math.round(Number(c.rtt)) : null,
            type: String(c.effectiveType || '').toUpperCase(),
        };
    }

    function computeEffectiveSpeed() {
        if (!isConnected()) {
            return { bps: 0, mode: 'offline', label: navigator.onLine ? 'No Internet' : 'Offline' };
        }
        const now = Date.now();
        // Real-time status-bar behavior: show live active transfer speed, otherwise 0 B/s
        if (state.activeBps > 0 && now - state.activeAt <= 1800) {
            return { bps: state.activeBps, mode: 'active', label: state.activeLabel || 'Live DL' };
        }
        return { bps: 0, mode: 'idle', label: 'Live (Idle)' };
    }

    function buildSparklineSvg(samples) {
        if (!samples.length) {
            return '<line x1="6" y1="26" x2="254" y2="26" stroke="rgba(148,163,184,0.28)" stroke-width="1.5" stroke-dasharray="4 4"/>';
        }
        const w = 260;
        const h = 44;
        const pad = 6;
        const max = Math.max(...samples, 1);
        const step = samples.length > 1 ? (w - pad * 2) / (samples.length - 1) : 0;
        const pts = samples.map((v, i) => {
            const x = samples.length > 1 ? pad + i * step : w / 2;
            const y = h - pad - ((v / max) * (h - pad * 2));
            return `${x.toFixed(1)},${y.toFixed(1)}`;
        });
        const poly = pts.join(' ');
        const area = `${pad},${h - pad} ${poly} ${(samples.length > 1 ? w - pad : w / 2)},${h - pad}`;
        return `<polygon points="${area}" fill="rgba(56,189,248,0.16)" />` +
               `<polyline points="${poly}" fill="none" stroke="#38bdf8" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>`;
    }

    function renderAll() {
        const eff = computeEffectiveSpeed();
        const link = readLinkInfo();
        const effectivePing = state.pingMs ?? link?.rtt ?? null;
        const q = qualityOf(eff.bps, effectivePing);
        const parts = fmtMbpsParts(eff.bps > 0 ? eff.bps : state.lastProbeBps);
        const compactVal = !isConnected()
            ? (navigator.onLine ? 'No Internet' : 'Offline')
            : (eff.bps > 0 ? fmtBytesPerSec(eff.bps) : '0.0 KB/s');
        const compactMeta = !isConnected() ? '' : (effectivePing !== null ? `${effectivePing}ms` : (link?.type || ''));

        document.querySelectorAll('.hoa-nm-wrap').forEach((wrap) => {
            const pop = wrap.querySelector('.hoa-nm-pop') || Array.from(document.querySelectorAll('.hoa-nm-pop')).find((p) => p.__hoaHomeWrap === wrap);
            const pill = wrap.querySelector('.hoa-nm-pill');
            const dot = wrap.querySelector('.hoa-nm-dot');
            const val = wrap.querySelector('.hoa-nm-val');
            const meta = wrap.querySelector('.hoa-nm-meta');
            if (pill) pill.classList.toggle('is-testing', state.testing);
            if (dot) dot.className = 'hoa-nm-dot ' + (q.cls === 'ok' ? '' : q.cls);
            if (val) val.textContent = state.testing ? 'Testing...' : compactVal;
            if (meta) meta.textContent = compactMeta;

            const badge = pop?.querySelector('[data-nm="badge"]');
            const big = pop?.querySelector('[data-nm="big"]');
            const modeEl = pop?.querySelector('[data-nm="mode"]');
            const spark = pop?.querySelector('[data-nm="spark"]');
            const pageEl = pop?.querySelector('[data-nm="page"]');
            const pingEl = pop?.querySelector('[data-nm="ping"]');
            const dlEl = pop?.querySelector('[data-nm="dl"]');
            const infoEl = pop?.querySelector('[data-nm="info"]');
            const btn = pop?.querySelector('[data-nm="test"]');
            const autoChk = pop?.querySelector('[data-nm="auto"]');

            if (badge) { badge.textContent = q.label; badge.className = 'hoa-nm-badge ' + q.cls; }
            if (big) {
                const bigSpeed = eff.bps > 0 ? eff.bps : state.lastProbeBps;
                const bp = fmtMbpsParts(bigSpeed);
                big.innerHTML = `${bp.val}<small>${bp.unit}</small>`;
            }
            if (modeEl) {
                modeEl.textContent = state.testing
                    ? 'Measuring server...'
                    : (eff.bps > 0
                        ? `${eff.label} • ${fmtBytesPerSec(eff.bps)}`
                        : (state.lastProbeBps > 0 ? `Idle • Test: ${fmtBytesPerSec(state.lastProbeBps)}` : `Live: 0.0 KB/s`));
            }
            if (spark) spark.innerHTML = buildSparklineSvg(state.samples);
            if (pageEl) pageEl.textContent = state.pageLoadMs ? `${state.pageLoadMs}ms` : '—';
            if (pingEl) pingEl.textContent = effectivePing !== null ? `${effectivePing} ms` : '—';
            if (dlEl) {
                dlEl.textContent = eff.bps > 0 ? fmtBytesPerSec(eff.bps) : '0.0 KB/s';
            }
            if (infoEl) {
                const bits = [];
                bits.push(isConnected() ? 'Online' : (navigator.onLine ? 'No Internet (retrying...)' : 'Offline'));
                if (state.pageLoadBps > 0) bits.push(`Load: ${fmtBytesPerSec(state.pageLoadBps)}`);
                if (link?.type) bits.push(`Link: ${link.type}`);
                if (isConnected() && state.lastProbeBps === 0) bits.push('Tap pill for speed test');
                infoEl.textContent = bits.join(' • ');
            }
            if (btn) {
                btn.disabled = state.testing;
                btn.textContent = state.testing ? 'Testing...' : 'Run Live Speed Test';
            }
            if (autoChk) autoChk.checked = state.autoEnabled;
        });
    }

    function capturePageLoadMetrics() {
        try {
            const nav = performance.getEntriesByType('navigation')[0];
            const resources = performance.getEntriesByType('resource') || [];
            let totalBytes = Number(nav?.transferSize || nav?.encodedBodySize || 0);
            resources.forEach((r) => {
                totalBytes += Number(r.transferSize || r.encodedBodySize || 0);
            });
            const loadMs = nav ? Math.round(nav.loadEventEnd > 0 ? nav.loadEventEnd : nav.responseEnd) : 0;
            if (loadMs > 0) state.pageLoadMs = loadMs;
            if (totalBytes > 0) {
                state.pageLoadBytes = totalBytes;
                const durSec = Math.max(0.05, (loadMs || 250) / 1000);
                state.pageLoadBps = totalBytes / durSec;
                pushSample(state.pageLoadBps);
            }
        } catch {}
        renderAll();
    }

    function observeResourceTransfers() {
        if (typeof PerformanceObserver !== 'function') return;
        try {
            const obs = new PerformanceObserver((list) => {
                for (const entry of list.getEntries()) {
                    const name = String(entry.name || '');
                    if (name.includes('/api/network/')) continue;
                    const bytes = Number(entry.transferSize || entry.encodedBodySize || 0);
                    const durMs = Number(entry.duration || 0);
                    if (bytes >= 8192 && durMs >= 15) {
                        const bps = bytes / (durMs / 1000);
                        state.activeBps = bps;
                        state.activeAt = Date.now();
                        state.activeLabel = entry.initiatorType === 'fetch' || entry.initiatorType === 'xmlhttprequest'
                            ? 'Live Data'
                            : 'Media / Asset';
                        pushSample(bps);
                        renderAll();
                    }
                }
            });
            obs.observe({ type: 'resource', buffered: false });
        } catch {}
    }

    async function runLiveTest() {
        if (state.testing) return;
        if (!navigator.onLine) {
            markOffline('You are offline — waiting to reconnect...');
            return;
        }
        state.testing = true;
        renderAll();
        try {
            // 1. Measure real HTTP RTT ping (with timeout so dead Wi-Fi detects No Internet)
            let bestPing = null;
            for (let i = 0; i < 2; i++) {
                const ctrl = typeof AbortController === 'function' ? new AbortController() : null;
                const timer = ctrl ? setTimeout(() => ctrl.abort(), 3500) : null;
                try {
                    const t0 = performance.now();
                    const res = await fetch(`${pingUrl}?_=${Date.now()}_${i}`, {
                        cache: 'no-store',
                        signal: ctrl ? ctrl.signal : undefined,
                    });
                    if (res.ok) {
                        const dt = Math.round(performance.now() - t0);
                        bestPing = bestPing === null ? dt : Math.min(bestPing, dt);
                    } else {
                        throw new Error(`HTTP ${res.status}`);
                    }
                } finally {
                    if (timer) clearTimeout(timer);
                }
            }
            if (bestPing !== null) {
                markOnline(bestPing);
            } else {
                markOffline('No internet connection — retrying every 5s...');
                return;
            }

            // 2. Download bounded 512 KB pseudo-random payload (non-compressible)
            const tStart = performance.now();
            const probeRes = await fetch(`${probeUrl}?bytes=524288&_=${Date.now()}`, { cache: 'no-store' });
            if (probeRes.ok) {
                let bytesRead = 0;
                if (probeRes.body && typeof probeRes.body.getReader === 'function') {
                    const reader = probeRes.body.getReader();
                    while (true) {
                        const { done, value } = await reader.read();
                        if (done) break;
                        bytesRead += value?.byteLength || 0;
                        const elapsed = Math.max(0.05, (performance.now() - tStart) / 1000);
                        state.activeBps = bytesRead / elapsed;
                        state.activeAt = Date.now();
                        state.activeLabel = 'Speed Test';
                        if (bytesRead % 65536 < 16384) renderAll();
                    }
                } else {
                    const blob = await probeRes.blob();
                    bytesRead = blob.size;
                }
                const totalSec = Math.max(0.05, (performance.now() - tStart) / 1000);
                if (bytesRead > 0) {
                    state.lastProbeBps = bytesRead / totalSec;
                    state.activeBps = state.lastProbeBps;
                    state.activeAt = Date.now();
                    state.activeLabel = 'Measured';
                    pushSample(state.lastProbeBps);
                }
            }
        } catch {
            markOffline(!navigator.onLine ? 'You are offline — waiting to reconnect...' : 'No internet connection — retrying every 5s...');
        } finally {
            state.testing = false;
            renderAll();
        }
    }

    function syncAutoTimer() {
        if (state.autoTimer) {
            clearInterval(state.autoTimer);
            state.autoTimer = null;
        }
        if (state.autoEnabled) {
            state.autoTimer = setInterval(() => {
                if (!document.hidden) runLiveTest();
            }, 15000);
        }
    }

    // Public API so the Download Manager / HLS player can push real-time bytes/sec
    window.hoaNetMeter = {
        reportSpeed(bytesPerSec, label = 'Live DL') {
            const val = Number(bytesPerSec);
            if (!Number.isFinite(val) || val <= 0) return;
            state.activeBps = val;
            state.activeAt = Date.now();
            state.activeLabel = label;
            pushSample(val);
            renderAll();
        },
        getLatestBps() {
            return state.activeBps > 0 && Date.now() - state.activeAt < 15000
                ? state.activeBps
                : (state.lastProbeBps || 0);
        },
        runTest: runLiveTest,
    };

    function clampPopoverPos(pop, left, top) {
        const rect = pop.getBoundingClientRect();
        const w = rect.width || 288;
        const h = rect.height || 260;
        const maxX = Math.max(8, window.innerWidth - w - 8);
        const maxY = Math.max(8, window.innerHeight - h - 8);
        return {
            left: Math.max(8, Math.min(maxX, Math.round(left))),
            top: Math.max(8, Math.min(maxY, Math.round(top))),
        };
    }

    function portalToBody(pop) {
        if (!pop || pop.parentElement === document.body) return;
        document.body.appendChild(pop);
    }

    function returnToHome(pop) {
        if (!pop || !pop.__hoaHomeWrap || pop.parentElement === pop.__hoaHomeWrap) return;
        pop.__hoaHomeWrap.appendChild(pop);
    }

    function clampPopoverSize(pop, width, height) {
        const rect = pop.getBoundingClientRect();
        const maxW = Math.max(MIN_W, window.innerWidth - Math.max(8, rect.left) - 8);
        const maxH = Math.max(MIN_H, window.innerHeight - Math.max(8, rect.top) - 8);
        return {
            width: Math.max(MIN_W, Math.min(maxW, Math.round(width))),
            height: Math.max(MIN_H, Math.min(maxH, Math.round(height))),
        };
    }

    function applySavedPos(pop) {
        if (!pop) return;
        try {
            const raw = sessionStorage.getItem(POS_KEY);
            if (!raw) return;
            const pos = JSON.parse(raw);
            if (!Number.isFinite(pos?.left) || !Number.isFinite(pos?.top)) return;
            portalToBody(pop);
            pop.classList.add('is-dragged');
            const rawSize = sessionStorage.getItem(SIZE_KEY);
            if (rawSize) {
                const sz = JSON.parse(rawSize);
                if (Number.isFinite(sz?.width) && Number.isFinite(sz?.height)) {
                    const maxW = Math.max(MIN_W, window.innerWidth - 16);
                    const maxH = Math.max(MIN_H, window.innerHeight - 16);
                    pop.style.width = Math.max(MIN_W, Math.min(maxW, Math.round(sz.width))) + 'px';
                    pop.style.height = Math.max(MIN_H, Math.min(maxH, Math.round(sz.height))) + 'px';
                }
            }
            const clamped = clampPopoverPos(pop, pos.left, pos.top);
            pop.style.left = clamped.left + 'px';
            pop.style.top = clamped.top + 'px';
            syncSizeClass(pop);
        } catch {}
    }

    function resetPopoverPos(pop) {
        if (!pop) return;
        pop.classList.remove('is-dragged', 'is-dragging', 'is-resizing', 'is-compact', 'is-mini', 'is-tiny-h');
        pop.style.left = '';
        pop.style.top = '';
        pop.style.width = '';
        pop.style.height = '';
        returnToHome(pop);
        try {
            sessionStorage.removeItem(POS_KEY);
            sessionStorage.removeItem(SIZE_KEY);
        } catch {}
    }

    function makeResizable(pop) {
        const handle = pop?.querySelector('[data-nm="resize"]');
        if (!pop || !handle) return;

        let resizing = false;
        let startX = 0;
        let startY = 0;
        let originW = 0;
        let originH = 0;

        handle.addEventListener('pointerdown', (e) => {
            if (!pop.classList.contains('is-dragged')) return;
            const rect = pop.getBoundingClientRect();
            originW = rect.width;
            originH = rect.height;
            startX = e.clientX;
            startY = e.clientY;
            resizing = true;
            pop.classList.add('is-resizing');
            handle.setPointerCapture?.(e.pointerId);
            e.stopPropagation();
            e.preventDefault();
        });

        handle.addEventListener('pointermove', (e) => {
            if (!resizing) return;
            const next = clampPopoverSize(pop, originW + (e.clientX - startX), originH + (e.clientY - startY));
            pop.style.width = next.width + 'px';
            pop.style.height = next.height + 'px';
            syncSizeClass(pop);
        });

        const endResize = (e) => {
            if (!resizing) return;
            resizing = false;
            pop.classList.remove('is-resizing');
            handle.releasePointerCapture?.(e.pointerId);
            const rect = pop.getBoundingClientRect();
            try {
                sessionStorage.setItem(SIZE_KEY, JSON.stringify({
                    width: Math.round(rect.width),
                    height: Math.round(rect.height),
                }));
            } catch {}
        };
        handle.addEventListener('pointerup', endResize);
        handle.addEventListener('pointercancel', endResize);
    }

    function makeDraggable(pop, homeWrap) {
        const head = pop?.querySelector('.hoa-nm-pop-head');
        const dockBtn = pop?.querySelector('[data-nm="dock"]');
        if (!pop || !head) return;
        pop.__hoaHomeWrap = homeWrap;

        let dragging = false;
        let startX = 0;
        let startY = 0;
        let originLeft = 0;
        let originTop = 0;

        head.addEventListener('pointerdown', (e) => {
            if (e.target.closest('button')) return;
            // Measure true viewport rect BEFORE reparenting to <body>
            const rect = pop.getBoundingClientRect();
            originLeft = rect.left;
            originTop = rect.top;
            portalToBody(pop);
            dragging = true;
            startX = e.clientX;
            startY = e.clientY;
            pop.classList.add('is-dragged', 'is-dragging');
            pop.style.left = Math.round(originLeft) + 'px';
            pop.style.top = Math.round(originTop) + 'px';
            head.setPointerCapture?.(e.pointerId);
            e.preventDefault();
        });

        head.addEventListener('pointermove', (e) => {
            if (!dragging) return;
            const next = clampPopoverPos(pop, originLeft + (e.clientX - startX), originTop + (e.clientY - startY));
            pop.style.left = next.left + 'px';
            pop.style.top = next.top + 'px';
        });

        const endDrag = (e) => {
            if (!dragging) return;
            dragging = false;
            pop.classList.remove('is-dragging');
            head.releasePointerCapture?.(e.pointerId);
            const rect = pop.getBoundingClientRect();
            try {
                sessionStorage.setItem(POS_KEY, JSON.stringify({ left: Math.round(rect.left), top: Math.round(rect.top) }));
            } catch {}
        };
        head.addEventListener('pointerup', endDrag);
        head.addEventListener('pointercancel', endDrag);
        head.addEventListener('dblclick', () => resetPopoverPos(pop));
        dockBtn?.addEventListener('click', (e) => {
            e.stopPropagation();
            resetPopoverPos(pop);
        });
    }

    function bindWidgets() {
        document.querySelectorAll('.hoa-nm-wrap').forEach((wrap) => {
            if (wrap.dataset.nmBound) return;
            wrap.dataset.nmBound = '1';
            const pill = wrap.querySelector('.hoa-nm-pill');
            const pop = wrap.querySelector('.hoa-nm-pop');
            const btn = wrap.querySelector('[data-nm="test"]');
            const autoChk = wrap.querySelector('[data-nm="auto"]');

            makeDraggable(pop, wrap);
            makeResizable(pop);

            pill?.addEventListener('click', (e) => {
                e.stopPropagation();
                const willOpen = !pop?.classList.contains('open');
                document.querySelectorAll('.hoa-nm-pop.open').forEach((el) => el.classList.remove('open'));
                if (willOpen && pop) {
                    pop.classList.add('open');
                    applySavedPos(pop);
                    if (state.lastProbeBps === 0 && !state.testing) runLiveTest();
                }
            });
            pop?.addEventListener('click', (e) => e.stopPropagation());
            btn?.addEventListener('click', runLiveTest);
            autoChk?.addEventListener('change', () => {
                state.autoEnabled = Boolean(autoChk.checked);
                localStorage.setItem(AUTO_KEY, state.autoEnabled ? '1' : '0');
                syncAutoTimer();
                renderAll();
            });
        });

        window.addEventListener('resize', () => {
            document.querySelectorAll('.hoa-nm-pop.is-dragged').forEach((pop) => {
                const rect = pop.getBoundingClientRect();
                if (pop.style.width || pop.style.height) {
                    const maxW = Math.max(MIN_W, window.innerWidth - 16);
                    const maxH = Math.max(MIN_H, window.innerHeight - 16);
                    pop.style.width = Math.max(MIN_W, Math.min(maxW, Math.round(rect.width))) + 'px';
                    pop.style.height = Math.max(MIN_H, Math.min(maxH, Math.round(rect.height))) + 'px';
                }
                const nextRect = pop.getBoundingClientRect();
                const clamped = clampPopoverPos(pop, nextRect.left, nextRect.top);
                pop.style.left = clamped.left + 'px';
                pop.style.top = clamped.top + 'px';
                syncSizeClass(pop);
            });
        });

        document.addEventListener('click', () => {
            document.querySelectorAll('.hoa-nm-pop.open').forEach((el) => {
                // Keep dragged floating meter open when clicking elsewhere? Close only non-dragged popovers.
                if (!el.classList.contains('is-dragged')) el.classList.remove('open');
            });
        });
    }

    const init = () => {
        bindWidgets();
        capturePageLoadMetrics();
        observeResourceTransfers();
        syncAutoTimer();

        const link = getNavConnection();
        link?.addEventListener?.('change', renderAll);
        window.addEventListener('online', () => {
            checkPing(3000);
        });
        window.addEventListener('offline', () => {
            markOffline('You are offline — waiting to reconnect...');
        });
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden && !isConnected()) checkPing(3000);
        });
        if (!navigator.onLine) {
            markOffline('You are offline — waiting to reconnect...');
        }
        // Real-time 500ms smooth meter decay (mimics OS status-bar speed meter: spikes on traffic, drops to 0.0 KB/s when idle)
        state.tickTimer = setInterval(() => {
            if (!isConnected()) return;
            const age = Date.now() - state.activeAt;
            if (state.activeBps > 0) {
                if (age > 900) {
                    state.activeBps = state.activeBps < 512 ? 0 : state.activeBps * 0.45;
                }
                pushSample(state.activeBps);
                renderAll();
            } else if (document.querySelector('.hoa-nm-pop.open')) {
                // Keep live sparkline advancing while popover is open
                if (state.samples.length === 0 || state.samples[state.samples.length - 1] !== 0) {
                    state.samples.push(0);
                    if (state.samples.length > MAX_SAMPLES) state.samples.shift();
                    renderAll();
                }
            }
        }, 500);

        // Live lightweight ping (~25 bytes) every 2.5s while the popover is open (zero waste when closed)
        state.livePingTimer = setInterval(() => {
            if (!document.hidden && !state.testing && document.querySelector('.hoa-nm-pop.open')) {
                checkPing(3000);
            }
        }, 2500);
    };

    if (document.readyState === 'complete') {
        init();
    } else {
        window.addEventListener('load', () => setTimeout(init, 60));
    }
})();
