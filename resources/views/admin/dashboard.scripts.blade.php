{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
(() => {
    const sidebar = document.getElementById('adminSidebar');
    const collapseBtn = document.getElementById('sbCollapseBtn');
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const backdrop = document.getElementById('sbBackdrop');
    const sectionTitle = document.getElementById('sectionTitle');
    const navButtons = document.querySelectorAll('.sb-link[data-section]');
    const panels = document.querySelectorAll('.section-panel[data-section-panel]');
    const jumpButtons = document.querySelectorAll('[data-jump]');
    const groups = document.querySelectorAll('.sb-group');

    // Restore sidebar collapsed state
    if (localStorage.getItem('terabox_admin_sb_collapsed') === '1') {
        sidebar.classList.add('collapsed');
        collapseBtn.setAttribute('aria-expanded', 'false');
        collapseBtn.setAttribute('title', 'Expand sidebar');
    }

    collapseBtn.addEventListener('click', () => {
        sidebar.classList.toggle('collapsed');
        const isCollapsed = sidebar.classList.contains('collapsed');
        collapseBtn.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
        collapseBtn.setAttribute('title', isCollapsed ? 'Expand sidebar' : 'Collapse sidebar');
        localStorage.setItem('terabox_admin_sb_collapsed', isCollapsed ? '1' : '0');
    });

    // Mobile drawer
    function closeMobile() {
        sidebar.classList.remove('mobile-open');
        backdrop.classList.remove('open');
    }
    mobileMenuBtn.addEventListener('click', () => {
        sidebar.classList.add('mobile-open');
        backdrop.classList.add('open');
    });
    backdrop.addEventListener('click', closeMobile);

    // Collapsible sidebar groups (with aria-expanded sync)
    groups.forEach((group) => {
        const key = 'terabox_admin_group_' + group.dataset.group;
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

    // Live sidebar menu search filter + `/` keyboard shortcut
    const sbSearchInput = document.getElementById('sbSearchInput');
    const sbEmptySearch = document.getElementById('sbEmptySearch');
    if (sbSearchInput) {
        const filterMenu = () => {
            const q = sbSearchInput.value.trim().toLowerCase();
            let totalVisible = 0;
            navButtons.forEach((btn) => {
                const label = (btn.querySelector('.sb-label')?.textContent || btn.textContent || '').toLowerCase();
                const match = !q || label.includes(q);
                btn.style.display = match ? '' : 'none';
                if (match) totalVisible++;
            });
            groups.forEach((group) => {
                const anyVisible = Array.from(group.querySelectorAll('.sb-link')).some((el) => el.style.display !== 'none');
                group.style.display = anyVisible ? '' : 'none';
                if (q && anyVisible) {
                    group.classList.remove('is-collapsed');
                }
            });
            if (sbEmptySearch) sbEmptySearch.hidden = totalVisible > 0;
        };
        sbSearchInput.addEventListener('input', filterMenu);
        window.addEventListener('keydown', (e) => {
            if (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName || '')) {
                e.preventDefault();
                if (sidebar.classList.contains('collapsed')) {
                    sidebar.classList.remove('collapsed');
                    collapseBtn.setAttribute('aria-expanded', 'true');
                    collapseBtn.setAttribute('title', 'Collapse sidebar');
                }
                sbSearchInput.focus();
            }
        });
    }

    // Section switching
    function activateSection(name) {
        let matched = false;
        panels.forEach((panel) => {
            const isTarget = panel.dataset.sectionPanel === name;
            panel.classList.toggle('active', isTarget);
            if (isTarget) {
                matched = true;
                sectionTitle.textContent = panel.dataset.title || 'Admin Control Center';
            }
        });
        if (!matched) {
            return;
        }
        navButtons.forEach((btn) => {
            const isActive = btn.dataset.section === name;
            btn.classList.toggle('active', isActive);
            if (isActive) {
                // Auto-expand the parent category so the active item is always visible
                const parentGroup = btn.closest('.sb-group');
                if (parentGroup && parentGroup.classList.contains('is-collapsed')) {
                    parentGroup.classList.remove('is-collapsed');
                    const gb = parentGroup.querySelector('.sb-group-btn');
                    if (gb) gb.setAttribute('aria-expanded', 'true');
                }
            }
        });
        localStorage.setItem('terabox_admin_active_section', name);
        if (window.location.hash !== '#' + name) {
            history.replaceState(null, '', '#' + name);
        }
        closeMobile();
    }

    navButtons.forEach((btn) => {
        btn.addEventListener('click', () => activateSection(btn.dataset.section));
    });
    jumpButtons.forEach((btn) => {
        btn.addEventListener('click', () => activateSection(btn.dataset.jump));
    });

    const initial = window.location.hash.replace('#', '')
        || localStorage.getItem('terabox_admin_active_section')
        || 'overview';
    if (document.querySelector(`.section-panel[data-section-panel="${initial}"]`)) {
        activateSection(initial);
    }

    window.addEventListener('hashchange', () => {
        const next = window.location.hash.replace('#', '');
        if (next && document.querySelector(`.section-panel[data-section-panel="${next}"]`)) {
            activateSection(next);
        }
    });

    // =========================================================================
    // System Updater: Live NDJSON Terminal, Check, Upgrade, Migrate & Rollback
    // =========================================================================
    const csrfToken = @json(csrf_token());
    const updRoutes = {
        status: @json(route('admin.updater.status')),
        check: @json(route('admin.updater.check')),
        backup: @json(route('admin.updater.backup')),
        applyGithub: @json(route('admin.updater.apply.github')),
        applyUrl: @json(route('admin.updater.apply.url')),
        applyUpload: @json(route('admin.updater.apply.upload')),
        migRun: @json(route('admin.updater.migrations.run')),
        migRollback: @json(route('admin.updater.migrations.rollback')),
        rollbackBase: @json(url('/admin/updater/rollback')),
        deleteBase: @json(url('/admin/updater/backups')),
        downloadBase: @json(url('/admin/updater/backups')),
        maintBase: @json(url('/admin/updater/maintenance')),
    };

    const termBody = document.getElementById('updTermBody');
    const termStatus = document.getElementById('updTermStatus');
    const termPct = document.getElementById('updTermPct');
    const termBar = document.getElementById('updTermBar');
    const termElapsed = document.getElementById('updTermElapsed');
    let termRunning = false;
    let termTimer = null;
    let termLines = [];

    function termEscape(s) {
        return String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }
    function appendTermLine(level, msg, ts) {
        if (!termBody) return;
        const stamp = ts || new Date().toTimeString().slice(0, 8);
        const cls = ['step', 'ok', 'warn', 'error', 'info'].includes(level) ? 'term-' + level : 'term-info';
        const tag = level === 'done' ? 'DONE' : String(level || 'info').toUpperCase();
        const div = document.createElement('div');
        div.className = 'term-line';
        div.innerHTML = `<span class="term-ts">[${termEscape(stamp)}]</span> <span class="${cls}">[${termEscape(tag)}] ${termEscape(msg)}</span>`;
        termBody.appendChild(div);
        termBody.scrollTop = termBody.scrollHeight;
        termLines.push(`[${stamp}] [${tag}] ${msg}`);
    }
    function setTermProgress(pct, statusText) {
        const clamped = Math.max(0, Math.min(100, Number(pct) || 0));
        if (termPct) termPct.textContent = `${Math.round(clamped)}%`;
        if (termBar) termBar.style.width = `${clamped}%`;
        if (statusText && termStatus) termStatus.textContent = statusText;
    }

    async function runUpdaterStream(label, url, options = {}) {
        if (termRunning) {
            appendTermLine('warn', 'Another updater task is currently running. Please wait.');
            return null;
        }
        termRunning = true;
        const start = performance.now();
        setTermProgress(2, `hoa-updater@shared-host ~ ${label}`);
        appendTermLine('step', `$ ${label}`);
        clearInterval(termTimer);
        termTimer = setInterval(() => {
            if (termElapsed) termElapsed.textContent = `${((performance.now() - start) / 1000).toFixed(1)}s`;
        }, 200);

        let finalPayload = null;
        try {
            const headers = { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/x-ndjson, application/json', ...(options.headers || {}) };
            const res = await fetch(url, { method: 'POST', headers, body: options.body });
            if (!res.ok) {
                let errText = `HTTP ${res.status}`;
                try {
                    const j = await res.json();
                    errText = j.error || j.message || errText;
                } catch {}
                throw new Error(errText);
            }
            if (res.body && typeof res.body.getReader === 'function') {
                const reader = res.body.getReader();
                const decoder = new TextDecoder();
                let buf = '';
                while (true) {
                    const { done, value } = await reader.read();
                    if (done) break;
                    buf += decoder.decode(value, { stream: true });
                    const parts = buf.split('\n');
                    buf = parts.pop() || '';
                    for (const raw of parts) {
                        const trimmed = raw.trim();
                        if (!trimmed) continue;
                        try {
                            const ev = JSON.parse(trimmed);
                            appendTermLine(ev.level || 'info', ev.msg || '', ev.ts);
                            if (typeof ev.pct === 'number') setTermProgress(ev.pct);
                            if (ev.done) finalPayload = ev;
                        } catch {
                            appendTermLine('info', trimmed);
                        }
                    }
                }
                if (buf.trim()) {
                    try {
                        const ev = JSON.parse(buf.trim());
                        appendTermLine(ev.level || 'info', ev.msg || '', ev.ts);
                        if (ev.done) finalPayload = ev;
                    } catch {}
                }
            }
            setTermProgress(100, finalPayload && finalPayload.ok === false ? 'hoa-updater@shared-host ~ failed' : 'hoa-updater@shared-host ~ done');
            await refreshUpdaterStatus();
            return finalPayload;
        } catch (err) {
            appendTermLine('error', err?.message || 'Request failed');
            setTermProgress(100, 'hoa-updater@shared-host ~ error');
            return { ok: false, msg: err?.message };
        } finally {
            clearInterval(termTimer);
            if (termElapsed) termElapsed.textContent = `${((performance.now() - start) / 1000).toFixed(1)}s`;
            termRunning = false;
        }
    }

    function fmtCommitDate(iso) {
        if (!iso) return '';
        const dt = new Date(iso);
        if (Number.isNaN(dt.getTime())) return String(iso);
        return dt.toISOString().slice(0, 16).replace('T', ' ') + ' UTC';
    }
    function commitSourceLabel(src) {
        if (src === 'git_head') return 'Local .git';
        if (src === 'updater_state') return 'Updater';
        if (src === 'version_json') return 'version.json';
        return 'Installed';
    }
    function renderCommitCompareBox(current, latest, meta = {}) {
        const box = document.getElementById('updCheckResultBox');
        if (!box) return;
        const hasChecked = Boolean(meta.checked_at || latest);
        const hasNew = Boolean(meta.update_available || meta.has_new_commit);
        box.className = hasChecked ? 'upd-release-box' : 'upd-release-box idle';
        const statusPill = hasChecked
            ? (hasNew
                ? `<span class="pill warn">New Update Found${meta.remote_version ? ' (v' + termEscape(meta.remote_version) + ')' : ''}</span>`
                : '<span class="pill ok">Up to date</span>')
            : '<span class="pill">Not checked yet</span>';
        const checkedNote = meta.checked_at
            ? ` <span class="sub" style="font-weight:400;">&bull; Last checked ${termEscape(fmtCommitDate(meta.checked_at))}</span>`
            : '';
        const curHtml = current?.sha
            ? `<div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;"><code style="font-weight:700;color:#93c5fd;">${termEscape(current.sha)}</code>${current.date ? `<span class="sub">${termEscape(fmtCommitDate(current.date))}</span>` : ''}</div>` +
              (current.message ? `<div class="sub" style="margin-top:4px;color:var(--text);font-size:0.8rem;">${termEscape(current.message)}</div>` : '') +
              (current.author ? `<div class="sub" style="margin-top:2px;font-size:0.74rem;">by ${termEscape(current.author)}</div>` : '') +
              (current.source === 'git_head' && hasNew ? '<div class="sub" style="margin-top:5px;font-size:0.72rem;color:#fcd34d;">Tip: ZIP upgrades skip <code>.git/</code>. Click <strong>Safe Upgrade Now</strong> once to sync this commit badge.</div>' : '')
            : '<div class="sub">Commit info unavailable on this host until first GitHub update.</div>';
        const remHtml = latest?.sha
            ? `<div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;"><code style="font-weight:700;color:${hasNew ? '#fcd34d' : '#6ee7b7'};">${termEscape(latest.sha)}</code>${latest.date ? `<span class="sub">${termEscape(fmtCommitDate(latest.date))}</span>` : ''}</div>` +
              (latest.message ? `<div class="sub" style="margin-top:4px;color:var(--text);font-size:0.8rem;">${termEscape(latest.message)}</div>` : '') +
              (latest.author ? `<div class="sub" style="margin-top:2px;font-size:0.74rem;">by ${termEscape(latest.author)}</div>` : '')
            : '<div class="sub">Click <strong>Check for Updates</strong> to fetch the latest GitHub commit.</div>';
        box.innerHTML =
            `<div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;margin-bottom:10px;">` +
                `<div style="font-weight:700;font-size:0.86rem;">Commit Status${checkedNote}</div>${statusPill}` +
            `</div>` +
            `<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:10px;">` +
                `<div style="background:rgba(15,23,42,0.58);border:1px solid var(--border);border-radius:9px;padding:10px 12px;">` +
                    `<div style="display:flex;align-items:center;justify-content:space-between;gap:6px;margin-bottom:4px;">` +
                        `<span class="sub" style="font-weight:700;text-transform:uppercase;font-size:0.68rem;letter-spacing:0.05em;">Last Installed Commit</span>` +
                        `<span class="pill" style="font-size:0.66rem;">${termEscape(commitSourceLabel(current?.source))}</span>` +
                    `</div>${curHtml}` +
                `</div>` +
                `<div style="background:rgba(15,23,42,0.58);border:1px solid ${hasNew ? 'rgba(245,158,11,0.45)' : 'var(--border)'};border-radius:9px;padding:10px 12px;">` +
                    `<div style="display:flex;align-items:center;justify-content:space-between;gap:6px;margin-bottom:4px;">` +
                        `<span class="sub" style="font-weight:700;text-transform:uppercase;font-size:0.68rem;letter-spacing:0.05em;">Latest Remote Commit</span>` +
                        (latest?.sha ? `<span class="pill ${hasNew ? 'warn' : 'ok'}" style="font-size:0.66rem;">${hasNew ? 'New' : 'Matches'}</span>` : '') +
                    `</div>${remHtml}` +
                `</div>` +
            `</div>`;
    }

    async function refreshUpdaterStatus() {
        try {
            const res = await fetch(updRoutes.status, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const d = await res.json();
            if (!d.ok) return;
            const vEl = document.getElementById('updCurrentVersion');
            if (vEl && d.version?.version) vEl.textContent = `v${d.version.version}`;
            const cEl = document.getElementById('updCurrentCommit');
            if (cEl && d.current_commit?.sha) {
                const dateStr = fmtCommitDate(d.current_commit.date);
                cEl.innerHTML = `Commit <code>${termEscape(d.current_commit.sha)}</code>${dateStr ? ' &bull; ' + termEscape(dateStr) : ''}`;
            }
            const lastCheck = d.settings?.last_check_result || null;
            renderCommitCompareBox(d.current_commit || lastCheck?.current_commit || null, lastCheck?.latest_commit || null, lastCheck || {});
            const mEl = document.getElementById('updMigStat');
            if (mEl && d.migrations) mEl.textContent = `${d.migrations.applied_count} applied • ${d.migrations.pending_count} pending`;
            const bEl = document.getElementById('updBackupCount');
            if (bEl && Array.isArray(d.backups)) bEl.textContent = `${d.backups.length} snapshots`;

            const migBody = document.getElementById('updMigTableBody');
            if (migBody && Array.isArray(d.migrations?.items)) {
                migBody.innerHTML = d.migrations.items.length ? d.migrations.items.map((m) =>
                    `<tr><td><code>${termEscape(m.name)}</code></td><td><span class="pill ${m.status === 'applied' ? 'ok' : 'warn'}">${m.status.toUpperCase()}</span></td><td class="sub">${m.batch ?? '-'}</td></tr>`
                ).join('') : '<tr><td colspan="3" class="sub">No migration files found.</td></tr>';
            }

            const bkBody = document.getElementById('updBackupsBody');
            if (bkBody && Array.isArray(d.backups)) {
                bkBody.innerHTML = d.backups.length ? d.backups.map((bk) =>
                    `<tr><td><code>${termEscape(bk.id)}</code><div class="sub">${termEscape(bk.created_at || '')}</div></td>` +
                    `<td><span class="pill ok">v${termEscape(bk.version || '?')}</span></td>` +
                    `<td class="sub">${termEscape(bk.reason || 'manual')}</td>` +
                    `<td class="sub">${bk.file_count || 0} files${bk.has_db_backup ? ' + DB' : ''}</td>` +
                    `<td class="sub">${((bk.total_bytes || 0) / 1024).toFixed(1)} KB</td>` +
                    `<td><div class="row-actions">` +
                    `<button type="button" class="btn-sm btn-warn" data-upd-rollback="${termEscape(bk.id)}" data-has-db="${bk.has_db_backup ? '1' : '0'}">Rollback</button>` +
                    `<a href="${updRoutes.downloadBase}/${encodeURIComponent(bk.id)}/download" class="btn-sm btn-sec" style="text-decoration:none;">ZIP</a>` +
                    `<button type="button" class="btn-sm btn-danger" data-upd-delete="${termEscape(bk.id)}">Delete</button>` +
                    `</div></td></tr>`
                ).join('') : '<tr><td colspan="6" class="sub">No backups yet.</td></tr>';
                bindVaultActions();
            }

            const histBody = document.getElementById('updHistoryBody');
            if (histBody && Array.isArray(d.history)) {
                histBody.innerHTML = d.history.length ? d.history.map((h) =>
                    `<tr><td class="sub">${termEscape(h.timestamp || '')}</td><td><code>${termEscape(h.action || '')}</code></td>` +
                    `<td><span class="pill ${h.status === 'ok' ? 'ok' : 'err'}">${termEscape(String(h.status || '').toUpperCase())}</span></td>` +
                    `<td class="sub">${termEscape(h.message || '')}</td></tr>`
                ).join('') : '<tr><td colspan="4" class="sub">No updater events recorded yet.</td></tr>';
            }
        } catch {}
    }

    function readGithubOptsForm() {
        const fd = new FormData();
        if (document.getElementById('ghBackupFiles')?.checked) fd.append('backup_files', '1');
        if (document.getElementById('ghBackupDb')?.checked) fd.append('backup_db', '1');
        if (document.getElementById('ghMigrate')?.checked) fd.append('run_migrations', '1');
        if (document.getElementById('ghClearCache')?.checked) fd.append('clear_cache', '1');
        if (document.getElementById('ghPreserveFfmpeg')?.checked) fd.append('preserve_ffmpeg', '1');
        return fd;
    }

    // Clean temporary hard-refresh cache-buster param (`?_upd=...`) from address bar after reload
    try {
        const cleanUrl = new URL(window.location.href);
        if (cleanUrl.searchParams.has('_upd')) {
            cleanUrl.searchParams.delete('_upd');
            history.replaceState(null, '', cleanUrl.pathname + cleanUrl.search + (cleanUrl.hash || '#updater'));
        }
    } catch {}

    let hardRefreshTimer = null;
    function scheduleHardRefresh(seconds = 3) {
        if (hardRefreshTimer) {
            clearInterval(hardRefreshTimer);
            hardRefreshTimer = null;
        }
        let left = Math.max(1, Number(seconds) || 3);
        const announce = () => {
            setTermProgress(100, `hoa-updater@shared-host ~ reloading in ${left}s`);
            appendTermLine('ok', `Update applied successfully. Hard refreshing in ${left}s...`);
        };
        announce();
        hardRefreshTimer = setInterval(() => {
            left -= 1;
            if (left <= 0) {
                clearInterval(hardRefreshTimer);
                hardRefreshTimer = null;
                try {
                    const target = new URL(window.location.href);
                    target.searchParams.set('_upd', String(Date.now()));
                    target.hash = '#updater';
                    window.location.replace(target.toString());
                } catch {
                    window.location.reload();
                }
                return;
            }
            announce();
        }, 1000);
    }

    function bindVaultActions() {
        document.querySelectorAll('[data-upd-rollback]').forEach((btn) => {
            btn.onclick = async () => {
                const id = btn.dataset.updRollback;
                const hasDb = btn.dataset.hasDb === '1';
                if (!confirm(`Safely downgrade/rollback to ${id}? A safety copy of your current state will be saved first.`)) return;
                const restoreDb = hasDb && confirm('Also restore the DATABASE from this snapshot? (Cancel = restore code files only)');
                const fd = new FormData();
                if (restoreDb) fd.append('restore_db', '1');
                const result = await runUpdaterStream(`rollback ${id}${restoreDb ? ' --with-db' : ''}`, `${updRoutes.rollbackBase}/${encodeURIComponent(id)}`, { body: fd });
                if (result?.ok) scheduleHardRefresh(3);
            };
        });
        document.querySelectorAll('[data-upd-delete]').forEach((btn) => {
            btn.onclick = async () => {
                const id = btn.dataset.updDelete;
                if (!confirm(`Permanently delete backup ${id}?`)) return;
                const res = await fetch(`${updRoutes.deleteBase}/${encodeURIComponent(id)}`, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                });
                const j = await res.json().catch(() => ({}));
                appendTermLine(res.ok ? 'ok' : 'error', j.message || `Delete HTTP ${res.status}`);
                await refreshUpdaterStatus();
            };
        });
    }
    bindVaultActions();

    // Tabs
    document.querySelectorAll('.upd-tab[data-upd-tab]').forEach((tab) => {
        tab.addEventListener('click', () => {
            const target = tab.dataset.updTab;
            document.querySelectorAll('.upd-tab').forEach((t) => t.classList.toggle('active', t === tab));
            document.querySelectorAll('.upd-pane').forEach((p) => p.classList.toggle('active', p.dataset.updPane === target));
        });
    });

    // Terminal controls
    document.getElementById('updClearTermBtn')?.addEventListener('click', () => {
        if (termBody) termBody.innerHTML = '';
        termLines = [];
        setTermProgress(0, 'hoa-updater@shared-host ~ idle');
    });
    document.getElementById('updCopyTermBtn')?.addEventListener('click', () => {
        navigator.clipboard?.writeText(termLines.join('\n')).then(() => appendTermLine('ok', 'Log copied to clipboard.'));
    });
    document.getElementById('updDownloadTermBtn')?.addEventListener('click', () => {
        const blob = new Blob([termLines.join('\n') + '\n'], { type: 'text/plain' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = `hoa-updater-${Date.now()}.log`;
        a.click();
    });

    document.getElementById('updManualBackupBtn')?.addEventListener('click', () => {
        const fd = new FormData();
        fd.append('include_db', '1');
        runUpdaterStream('backup --with-db', updRoutes.backup, { body: fd });
    });
    document.getElementById('updRefreshVaultBtn')?.addEventListener('click', () => refreshUpdaterStatus());

    document.getElementById('updCheckBtn')?.addEventListener('click', async () => {
        const box = document.getElementById('updCheckResultBox');
        appendTermLine('step', '$ check-updates --github');
        setTermProgress(30, 'hoa-updater@shared-host ~ checking github');
        try {
            const res = await fetch(updRoutes.check, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            });
            const d = await res.json();
            if (!res.ok || !d.ok) throw new Error(d.error || `HTTP ${res.status}`);
            renderCommitCompareBox(d.current_commit || null, d.latest_commit || null, d);
            const summary = d.has_new_commit
                ? `New commit found: ${d.latest_commit?.sha || ''} (installed: ${d.current_commit?.sha || 'unknown'})`
                : (d.remote_version ? `GitHub check OK: latest v${d.remote_version}` : `Up to date at commit ${d.latest_commit?.sha || d.current_commit?.sha || ''}`);
            appendTermLine(d.has_new_commit || d.has_new_release ? 'warn' : 'ok', summary);
            setTermProgress(100, 'hoa-updater@shared-host ~ check done');
        } catch (err) {
            appendTermLine('error', err?.message || 'GitHub check failed');
            if (box) {
                box.className = 'upd-release-box idle';
                box.textContent = err?.message || 'GitHub check failed';
            }
            setTermProgress(100, 'hoa-updater@shared-host ~ check failed');
        }
    });

    document.getElementById('updApplyGithubBtn')?.addEventListener('click', async () => {
        if (!confirm('Start Safe Upgrade from GitHub? A safety backup will be created automatically first.')) return;
        const result = await runUpdaterStream('upgrade --source=github --safe', updRoutes.applyGithub, { body: readGithubOptsForm() });
        if (result?.ok) scheduleHardRefresh(3);
    });

    document.getElementById('updApplyUploadBtn')?.addEventListener('click', async () => {
        const input = document.getElementById('updZipFile');
        const file = input?.files?.[0];
        if (!file) {
            appendTermLine('warn', 'Please select a .zip update package first.');
            return;
        }
        const fd = readGithubOptsForm();
        fd.append('package', file);
        const result = await runUpdaterStream(`upgrade --source=upload ${file.name}`, updRoutes.applyUpload, { body: fd });
        if (result?.ok) scheduleHardRefresh(3);
    });

    document.getElementById('updApplyUrlBtn')?.addEventListener('click', async () => {
        const url = document.getElementById('updPackageUrl')?.value?.trim();
        if (!url) {
            appendTermLine('warn', 'Please enter an HTTPS .zip update URL.');
            return;
        }
        const fd = readGithubOptsForm();
        fd.append('package_url', url);
        const result = await runUpdaterStream(`upgrade --source=url`, updRoutes.applyUrl, { body: fd });
        if (result?.ok) scheduleHardRefresh(3);
    });

    document.getElementById('updRunMigBtn')?.addEventListener('click', () => {
        if (!confirm('Backup database and run all pending migrations?')) return;
        const fd = new FormData();
        fd.append('backup_db', '1');
        runUpdaterStream('migrate --backup --force', updRoutes.migRun, { body: fd });
    });

    document.getElementById('updRollbackMigBtn')?.addEventListener('click', () => {
        if (!confirm('Backup database and roll back the LAST migration batch?')) return;
        runUpdaterStream('migrate:rollback --step=1 --backup', updRoutes.migRollback);
    });

    document.querySelectorAll('[data-upd-maint]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const action = btn.dataset.updMaint;
            runUpdaterStream(`maintenance:${action}`, `${updRoutes.maintBase}/${encodeURIComponent(action)}`);
        });
    });

    // Local-only TeraBox Cookie Formatter & Checker (never sends data off-device)
    const chInput = document.getElementById('cookieHelperInput');
    const chCheckBtn = document.getElementById('cookieHelperCheckBtn');
    const chCopyBtn = document.getElementById('cookieHelperCopyBtn');
    const chSendBtn = document.getElementById('cookieHelperSendBtn');
    const chResult = document.getElementById('cookieHelperResult');
    let chCleaned = '';

    chCheckBtn?.addEventListener('click', () => {
        let raw = (chInput?.value || '').trim();
        if (!raw) {
            if (chResult) chResult.innerHTML = '<span style="color:#fbbf24;">Paste a cookie or ndus token first.</span>';
            return;
        }
        raw = raw.replace(/^cookie\s*:\s*/i, '').replace(/^["']|["']$/g, '').trim();
        if (!raw.includes('=') && /^[A-Za-z0-9._-]{10,}$/.test(raw)) {
            raw = `lang=en; ndus=${raw}`;
        } else {
            const parts = raw.split(';').map((p) => p.trim()).filter(Boolean);
            const hasLang = parts.some((p) => /^lang=/i.test(p));
            if (!hasLang) parts.unshift('lang=en');
            raw = parts.join('; ');
        }
        const hasNdus = /(?:^|;\s*)ndus=([^;\s]+)/i.test(raw);
        const hasFmt = /(?:^|;\s*)ndut_fmt=([^;\s]+)/i.test(raw);
        const hasBrowserId = /(?:^|;\s*)browserid=([^;\s]+)/i.test(raw);

        chCleaned = raw;
        if (chCopyBtn) chCopyBtn.style.display = hasNdus ? 'inline-flex' : 'none';
        if (chSendBtn) chSendBtn.style.display = hasNdus ? 'inline-flex' : 'none';

        if (!chResult) return;
        if (!hasNdus) {
            chResult.innerHTML = '<span style="color:#f87171;">Missing <code>ndus=</code> token.</span> Make sure you copied the <code>ndus</code> row value from Application &rarr; Cookies.';
            return;
        }
        const badges = [
            `<span class="pill ok">ndus ✓</span>`,
            `<span class="pill ${hasFmt ? 'ok' : 'warn'}">ndut_fmt ${hasFmt ? '✓' : 'optional'}</span>`,
            `<span class="pill ${hasBrowserId ? 'ok' : ''}">browserid ${hasBrowserId ? '✓' : 'optional'}</span>`,
        ].join(' ');
        chResult.innerHTML = `${badges}<div style="margin-top:6px;">Ready to paste into your Cookie Pool (cleaned locally, not uploaded):</div>` +
            `<pre style="margin:6px 0 0;font-size:0.75rem;white-space:pre-wrap;word-break:break-all;">${termEscape(raw)}</pre>`;
    });

    chCopyBtn?.addEventListener('click', () => {
        if (!chCleaned) return;
        navigator.clipboard?.writeText(chCleaned).then(() => {
            if (chCopyBtn) {
                chCopyBtn.textContent = 'Copied ✓';
                setTimeout(() => { chCopyBtn.textContent = 'Copy Clean Cookie'; }, 1600);
            }
        });
    });

    chSendBtn?.addEventListener('click', () => {
        if (!chCleaned) return;
        const formTextarea = document.querySelector('form[action*="/admin/cookies"] textarea[name="cookie"], form[action*="/admin/cookies"] input[name="cookie"]');
        if (formTextarea) {
            formTextarea.value = chCleaned;
            formTextarea.scrollIntoView({ behavior: 'smooth', block: 'center' });
            formTextarea.focus();
        }
    });
})();
