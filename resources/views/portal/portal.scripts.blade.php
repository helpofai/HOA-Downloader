(() => {
    const sidebar = document.getElementById('portalSidebar');
    const sbCollapseBtn = document.getElementById('sbCollapseBtn');
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const sbBackdrop = document.getElementById('sbBackdrop');
    const pageTitle = document.getElementById('portalPageTitle');
    const navLinks = document.querySelectorAll('.sb-link[data-section]');
    const panels = document.querySelectorAll('.section-panel[data-section-panel]');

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
        navLinks.forEach((l) => l.classList.toggle('active', l.dataset.section === name));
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
        sbCollapseBtn.innerHTML = '&#187;';
    }
    sbCollapseBtn.addEventListener('click', () => {
        sidebar.classList.toggle('collapsed');
        const c = sidebar.classList.contains('collapsed');
        sbCollapseBtn.innerHTML = c ? '&#187;' : '&#171;';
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
