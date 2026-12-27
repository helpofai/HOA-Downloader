{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
(() => {
    const sidebar = document.getElementById('portalSidebar');
    const sbCollapseBtn = document.getElementById('sbCollapseBtn');
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const sbBackdrop = document.getElementById('sbBackdrop');
    const pageTitle = document.getElementById('portalPageTitle');
    const navLinks = document.querySelectorAll('.sb-link[data-section]');
    const panels = document.querySelectorAll('.section-panel[data-section-panel]');
    const groups = document.querySelectorAll('.sb-group');

    // Collapsible sidebar groups (persisted in localStorage + aria-expanded sync)
    groups.forEach((group) => {
        const key = 'hoa_portal_group_' + group.dataset.group;
        const btn = group.querySelector('.sb-group-btn');
        if (localStorage.getItem(key) === '1') {
            group.classList.add('is-collapsed');
            if (btn) btn.setAttribute('aria-expanded', 'false');
        }
        if (btn) {
            btn.addEventListener('click', () => {
                group.classList.toggle('is-collapsed');
                const collapsed = group.classList.contains('is-collapsed');
                btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
                localStorage.setItem(key, collapsed ? '1' : '0');
            });
        }
    });

    // Live sidebar search filter + `/` keyboard shortcut
    const sbSearchInput = document.getElementById('portalSbSearch');
    const sbEmptySearch = document.getElementById('portalSbEmpty');
    if (sbSearchInput) {
        sbSearchInput.addEventListener('input', () => {
            const q = sbSearchInput.value.trim().toLowerCase();
            let visible = 0;
            navLinks.forEach((btn) => {
                const label = (btn.querySelector('.sb-label')?.textContent || btn.textContent || '').toLowerCase();
                const match = !q || label.includes(q);
                btn.style.display = match ? '' : 'none';
                if (match) visible++;
            });
            groups.forEach((group) => {
                const anyVisible = Array.from(group.querySelectorAll('.sb-link')).some((el) => el.style.display !== 'none');
                group.style.display = anyVisible ? '' : 'none';
                if (q && anyVisible) {
                    group.classList.remove('is-collapsed');
                    const gb = group.querySelector('.sb-group-btn');
                    if (gb) gb.setAttribute('aria-expanded', 'true');
                }
            });
            if (sbEmptySearch) sbEmptySearch.hidden = visible > 0;
        });
        window.addEventListener('keydown', (e) => {
            if (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName || '')) {
                e.preventDefault();
                if (sidebar.classList.contains('collapsed')) {
                    sidebar.classList.remove('collapsed');
                    sbCollapseBtn.setAttribute('aria-expanded', 'true');
                    sbCollapseBtn.setAttribute('title', 'Collapse sidebar');
                }
                sbSearchInput.focus();
            }
        });
    }

    function showSection(name) {
        let matched = null;
        panels.forEach((p) => {
            const on = p.dataset.sectionPanel === name;
            p.classList.toggle('active', on);
            if (on) matched = p;
        });
        if (!matched && panels.length) {
            panels[0].classList.add('active');
            matched = panels[0];
            name = matched.dataset.sectionPanel;
        }
        navLinks.forEach((l) => {
            const isActive = l.dataset.section === name;
            l.classList.toggle('active', isActive);
            if (isActive) {
                // Auto-expand parent category so the active menu item is visible
                const parentGroup = l.closest('.sb-group');
                if (parentGroup && parentGroup.classList.contains('is-collapsed')) {
                    parentGroup.classList.remove('is-collapsed');
                    const gb = parentGroup.querySelector('.sb-group-btn');
                    if (gb) gb.setAttribute('aria-expanded', 'true');
                }
            }
        });
        if (matched && pageTitle) {
            pageTitle.textContent = matched.dataset.title || 'Developer Portal';
        }
        history.replaceState(null, '', '#' + name);
        sidebar.classList.remove('mobile-open');
        sbBackdrop.classList.remove('open');
        document.body.style.overflow = '';
    }

    if (localStorage.getItem('hoa_portal_sb_collapsed') === '1') {
        sidebar.classList.add('collapsed');
        sbCollapseBtn.setAttribute('aria-expanded', 'false');
        sbCollapseBtn.setAttribute('title', 'Expand sidebar');
    }
    sbCollapseBtn.addEventListener('click', () => {
        sidebar.classList.toggle('collapsed');
        const c = sidebar.classList.contains('collapsed');
        sbCollapseBtn.setAttribute('aria-expanded', c ? 'false' : 'true');
        sbCollapseBtn.setAttribute('title', c ? 'Expand sidebar' : 'Collapse sidebar');
        localStorage.setItem('hoa_portal_sb_collapsed', c ? '1' : '0');
    });

    mobileMenuBtn.addEventListener('click', () => {
        const open = sidebar.classList.toggle('mobile-open');
        sbBackdrop.classList.toggle('open', open);
        document.body.style.overflow = open ? 'hidden' : '';
    });
    sbBackdrop.addEventListener('click', () => {
        sidebar.classList.remove('mobile-open');
        sbBackdrop.classList.remove('open');
        document.body.style.overflow = '';
    });

    navLinks.forEach((btn) => btn.addEventListener('click', () => showSection(btn.dataset.section)));
    document.querySelectorAll('[data-jump]').forEach((btn) => {
        btn.addEventListener('click', () => showSection(btn.dataset.jump));
    });

    const initialHash = (window.location.hash || '#overview').replace('#', '');
    showSection(initialHash || 'overview');

    const copyBtn = document.getElementById('copyRawTokenBtn');
    const rawTokenVal = document.getElementById('rawTokenVal');
    if (copyBtn && rawTokenVal) {
        copyBtn.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(rawTokenVal.textContent.trim());
                copyBtn.textContent = 'Copied ✓';
                setTimeout(() => { copyBtn.textContent = 'Copy Token'; }, 1600);
            } catch {
                // fallback silently
            }
        });
    }

    const filterBtns = document.querySelectorAll('[data-history-filter]');
    const historySearchInput = document.getElementById('historySearchInput');
    const historyRows = document.querySelectorAll('#historyTableBody tr[data-action]');
    let currentFilter = 'all';

    function applyHistoryFilters() {
        const q = (historySearchInput?.value || '').trim().toLowerCase();
        historyRows.forEach((row) => {
            const matchType = currentFilter === 'all' || row.dataset.action === currentFilter;
            const matchQuery = !q || (row.dataset.search || '').includes(q);
            row.style.display = (matchType && matchQuery) ? '' : 'none';
        });
    }

    filterBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            currentFilter = btn.dataset.historyFilter;
            filterBtns.forEach((b) => b.classList.toggle('active', b === btn));
            applyHistoryFilters();
        });
    });
    if (historySearchInput) {
        historySearchInput.addEventListener('input', applyHistoryFilters);
    }
})();
