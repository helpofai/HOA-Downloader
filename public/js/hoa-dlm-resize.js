/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

/**
 * HOA Downloader — Resizable & Adaptive Mini/Compact Download Manager Enhancer
 *
 * Adds mouse + touch corner resizing (`#dlmResizeHandle`), `localStorage` size
 * persistence (`hoa_dlm_size`), viewport clamping, header double-click reset,
 * and automatic `.is-compact` / `.is-mini` layout tiers without modifying core
 * download queue logic.
 */
(() => {
    const SIZE_KEY = 'hoa_dlm_size';
    const MIN_W = 240;
    const MIN_H = 112;

    const boot = () => {
        const modal = document.getElementById('downloadManagerModal');
        const header = document.getElementById('downloadManagerHeader');
        const handle = document.getElementById('dlmResizeHandle');
        if (!modal || !header || !handle) return;

        let savedSize = null;
        try {
            const parsed = JSON.parse(localStorage.getItem(SIZE_KEY) || 'null');
            if (Number.isFinite(parsed?.width) && Number.isFinite(parsed?.height)) {
                savedSize = parsed;
            }
        } catch {}

        function clampSize(width, height) {
            const rect = modal.getBoundingClientRect();
            const maxW = Math.max(MIN_W, window.innerWidth - Math.max(8, rect.left) - 8);
            const maxH = Math.max(MIN_H, window.innerHeight - Math.max(8, rect.top) - 8);
            return {
                width: Math.max(MIN_W, Math.min(maxW, Math.round(width))),
                height: Math.max(MIN_H, Math.min(maxH, Math.round(height))),
            };
        }

        function clampPos() {
            if (!modal.style.left || !modal.style.top) return;
            const rect = modal.getBoundingClientRect();
            const maxLeft = Math.max(8, window.innerWidth - rect.width - 8);
            const maxTop = Math.max(8, window.innerHeight - rect.height - 8);
            modal.style.left = `${Math.min(Math.max(8, parseFloat(modal.style.left) || 8), maxLeft)}px`;
            modal.style.top = `${Math.min(Math.max(8, parseFloat(modal.style.top) || 8), maxTop)}px`;
        }

        let lastActive = modal.classList.contains('active');
        let lastMin = modal.classList.contains('minimized');

        function setClassIfChanged(cls, shouldHave) {
            if (modal.classList.contains(cls) !== shouldHave) {
                modal.classList.toggle(cls, shouldHave);
            }
        }

        function syncSizeClasses() {
            const isActive = modal.classList.contains('active');
            const isMin = modal.classList.contains('minimized');
            if (!isActive || isMin) {
                setClassIfChanged('is-compact', false);
                setClassIfChanged('is-mini', false);
                return;
            }
            const rect = modal.getBoundingClientRect();
            const w = rect.width;
            const h = rect.height;
            const isMini = w < 295 || (h > 0 && h < 185);
            const isCompact = !isMini && (w < 365 || (h > 0 && h < 245));
            setClassIfChanged('is-mini', isMini);
            setClassIfChanged('is-compact', isCompact);
        }

        function applySavedSize() {
            if (!savedSize || modal.classList.contains('minimized')) return;
            const maxW = Math.max(MIN_W, window.innerWidth - 16);
            const maxH = Math.max(MIN_H, window.innerHeight - 16);
            modal.style.width = `${Math.max(MIN_W, Math.min(maxW, Math.round(savedSize.width)))}px`;
            modal.style.height = `${Math.max(MIN_H, Math.min(maxH, Math.round(savedSize.height)))}px`;
            setClassIfChanged('is-resized', true);
            syncSizeClasses();
        }

        function resetAll() {
            savedSize = null;
            setClassIfChanged('is-resized', false);
            setClassIfChanged('is-resizing', false);
            setClassIfChanged('is-compact', false);
            setClassIfChanged('is-mini', false);
            modal.style.width = '';
            modal.style.height = '';
            modal.style.left = '';
            modal.style.top = '';
            modal.style.right = '';
            modal.style.bottom = '';
            try {
                localStorage.removeItem(SIZE_KEY);
                localStorage.removeItem('hoa_dlm_pos');
            } catch {}
        }

        // Only react when `active` or `minimized` actually flips (never loop on own class changes)
        let obsPaused = false;
        const obs = new MutationObserver(() => {
            if (obsPaused) return;
            const curActive = modal.classList.contains('active');
            const curMin = modal.classList.contains('minimized');
            if (curActive === lastActive && curMin === lastMin) return;
            lastActive = curActive;
            lastMin = curMin;

            obsPaused = true;
            try {
                if (curActive && !curMin) {
                    if (savedSize && !modal.style.height) applySavedSize();
                    requestAnimationFrame(syncSizeClasses);
                } else {
                    syncSizeClasses();
                }
            } finally {
                obsPaused = false;
            }
        });
        obs.observe(modal, { attributes: true, attributeFilter: ['class'] });

        // Corner drag resize (mouse + touch via Pointer Events)
        let resizing = false;
        let startX = 0;
        let startY = 0;
        let originW = 0;
        let originH = 0;

        handle.addEventListener('pointerdown', (e) => {
            if (modal.classList.contains('minimized')) return;
            const rect = modal.getBoundingClientRect();
            modal.style.right = 'auto';
            modal.style.bottom = 'auto';
            modal.style.left = `${Math.round(rect.left)}px`;
            modal.style.top = `${Math.round(rect.top)}px`;
            originW = rect.width;
            originH = rect.height;
            startX = e.clientX;
            startY = e.clientY;
            resizing = true;
            modal.classList.add('is-resized', 'is-resizing');
            handle.setPointerCapture?.(e.pointerId);
            e.stopPropagation();
            e.preventDefault();
        });

        handle.addEventListener('pointermove', (e) => {
            if (!resizing) return;
            const next = clampSize(originW + (e.clientX - startX), originH + (e.clientY - startY));
            modal.style.width = `${next.width}px`;
            modal.style.height = `${next.height}px`;
            syncSizeClasses();
        });

        const endResize = (e) => {
            if (!resizing) return;
            resizing = false;
            modal.classList.remove('is-resizing');
            handle.releasePointerCapture?.(e.pointerId);
            const rect = modal.getBoundingClientRect();
            savedSize = { width: Math.round(rect.width), height: Math.round(rect.height) };
            try {
                localStorage.setItem(SIZE_KEY, JSON.stringify(savedSize));
            } catch {}
            clampPos();
            syncSizeClasses();
        };

        handle.addEventListener('pointerup', endResize);
        handle.addEventListener('pointercancel', endResize);

        header.addEventListener('dblclick', (e) => {
            if (e.target.closest('button, a, input')) return;
            resetAll();
        });

        window.addEventListener('resize', () => {
            if (!modal.classList.contains('active')) return;
            if (savedSize && !modal.classList.contains('minimized')) {
                const maxW = Math.max(MIN_W, window.innerWidth - 16);
                const maxH = Math.max(MIN_H, window.innerHeight - 16);
                const rect = modal.getBoundingClientRect();
                modal.style.width = `${Math.max(MIN_W, Math.min(maxW, Math.round(rect.width)))}px`;
                modal.style.height = `${Math.max(MIN_H, Math.min(maxH, Math.round(rect.height)))}px`;
            }
            clampPos();
            syncSizeClasses();
        });

        if (savedSize) applySavedSize();
        syncSizeClasses();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
