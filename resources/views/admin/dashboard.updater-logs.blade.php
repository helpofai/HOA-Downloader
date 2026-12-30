{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
            <section class="section-panel" data-section-panel="updater" data-title="System Updater, Safe Downgrade & DB Migrations">
                <div class="stats">
                    <div class="stat">
                        <div class="stat-label">Installed Version</div>
                        <div class="stat-val" id="updCurrentVersion">v{{ $updater['version']['version'] ?? '2.1.0' }}</div>
                        @php
                            $__curCommit = $updater['current_commit'] ?? null;
                            $__curCommitDate = !empty($__curCommit['date']) ? \Illuminate\Support\Carbon::parse($__curCommit['date'])->format('M d, Y H:i') : null;
                        @endphp
                        <div class="stat-sub" id="updCurrentCommit">
                            @if (!empty($__curCommit['sha']))
                                Commit <code>{{ $__curCommit['sha'] }}</code>@if ($__curCommitDate) &bull; {{ $__curCommitDate }}@endif
                            @else
                                Channel: {{ strtoupper($updater['settings']['channel'] ?? 'stable') }} &bull; {{ $updater['settings']['repo'] ?? 'helpofai/HOA-Downloader' }}
                            @endif
                        </div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">Hosting Compatibility</div>
                        <div class="stat-val">{{ !empty($updater['preflight']['ready']) ? 'Ready' : 'Needs Fix' }}</div>
                        <div class="stat-sub">Pure PHP updater (no SSH / git needed)</div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">Database Migrations</div>
                        <div class="stat-val" id="updMigStat">{{ $updater['migrations']['applied_count'] ?? 0 }} applied &bull; {{ $updater['migrations']['pending_count'] ?? 0 }} pending</div>
                        <div class="stat-sub">Driver: {{ strtoupper($dbDriver) }} &bull; Batch #{{ $updater['migrations']['last_batch'] ?? 0 }}</div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">Safety Backups</div>
                        <div class="stat-val" id="updBackupCount">{{ count($updater['backups'] ?? []) }} snapshots</div>
                        <div class="stat-sub">Protected: .env, DB, uploads, FFmpeg</div>
                    </div>
                </div>

                {{-- LIVE TERMINAL CARD --}}
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Live Updater Terminal &amp; Progress</h2>
                            <div class="sub">Real-time streaming console for upgrades, downgrades, backups, and database migrations — built for shared hosting.</div>
                        </div>
                        <div class="row-actions">
                            <button type="button" class="btn-sm btn-ok" id="updManualBackupBtn">+ Backup Now</button>
                            <button type="button" class="btn-sm btn-sec" id="updCopyTermBtn">Copy Log</button>
                            <button type="button" class="btn-sm btn-sec" id="updDownloadTermBtn">Download .log</button>
                            <button type="button" class="btn-sm btn-sec" id="updClearTermBtn">Clear</button>
                        </div>
                    </div>
                    <div class="upd-terminal-wrap">
                        <div class="upd-term-head">
                            <div class="upd-term-dots">
                                <i></i><i></i><i></i>
                                <span class="upd-term-title" id="updTermStatus">hoa-updater@shared-host ~ idle</span>
                            </div>
                            <div style="font-size:0.76rem;color:#93c5fd;font-family:ui-monospace,monospace;">
                                <span id="updTermPct">0%</span> &bull; <span id="updTermElapsed">0.0s</span>
                            </div>
                        </div>
                        <div class="upd-term-progress"><span id="updTermBar"></span></div>
                        <div class="upd-term-body" id="updTermBody"><div class="term-line"><span class="term-ts">[ready]</span> <span class="term-ok">Shared-hosting-safe updater initialized.</span> Pick an action below — live output will stream here.</div></div>
                    </div>
                </div>

                {{-- BEGINNER TABS CARD --}}
                <div class="card">
                    <div class="upd-tabs" role="tablist">
                        <button type="button" class="upd-tab active" data-upd-tab="github">1-Click GitHub Update</button>
                        <button type="button" class="upd-tab" data-upd-tab="manual">Upload ZIP / URL</button>
                        <button type="button" class="upd-tab" data-upd-tab="migrations">Database Migrations ({{ $updater['migrations']['pending_count'] ?? 0 }} pending)</button>
                        <button type="button" class="upd-tab" data-upd-tab="settings">Settings &amp; Safety Guide</button>
                    </div>

                    {{-- TAB 1: GITHUB --}}
                    <div class="upd-pane active" data-upd-pane="github">
                        <div class="row-actions" style="justify-content:space-between;">
                            <div>
                                <strong>Check &amp; Upgrade from GitHub</strong>
                                <div class="sub">Repo: <code>{{ $updater['settings']['repo'] ?? 'helpofai/HOA-Downloader' }}</code> &bull; Branch: <code>{{ $updater['settings']['branch'] ?? 'main' }}</code></div>
                            </div>
                            <div class="row-actions">
                                <button type="button" class="btn-sm btn-sec" id="updCheckBtn">Check for Updates</button>
                                <button type="button" class="btn-sm btn-ok" id="updApplyGithubBtn">Safe Upgrade Now</button>
                            </div>
                        </div>
                        @php
                            $__lc = $updater['settings']['last_check_result'] ?? null;
                            $__cc = $updater['current_commit'] ?? ($__lc['current_commit'] ?? null);
                            $__rc = $__lc['latest_commit'] ?? null;
                            $__hasNew = !empty($__lc['update_available']) || !empty($__lc['has_new_commit']);
                            $__ccDate = !empty($__cc['date']) ? \Illuminate\Support\Carbon::parse($__cc['date'])->format('Y-m-d H:i') : null;
                            $__rcDate = !empty($__rc['date']) ? \Illuminate\Support\Carbon::parse($__rc['date'])->format('Y-m-d H:i') : null;
                            $__srcMap = ['git_head' => 'Local .git', 'updater_state' => 'Updater', 'version_json' => 'version.json'];
                            $__ccSrc = $__srcMap[$__cc['source'] ?? ''] ?? 'Installed';
                        @endphp
                        <div class="upd-release-box {{ $__lc ? '' : 'idle' }}" id="updCheckResultBox">
                            <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;margin-bottom:10px;">
                                <div style="font-weight:700;font-size:0.86rem;">
                                    Commit Status
                                    @if ($__lc && !empty($__lc['checked_at']))
                                        <span class="sub" style="font-weight:400;">&bull; Last checked {{ \Illuminate\Support\Carbon::parse($__lc['checked_at'])->format('Y-m-d H:i') }} UTC</span>
                                    @endif
                                </div>
                                @if ($__lc)
                                    @if ($__hasNew)
                                        <span class="pill warn">New Update Found{{ !empty($__lc['remote_version']) ? ' (v'.$__lc['remote_version'].')' : '' }}</span>
                                    @else
                                        <span class="pill ok">Up to date</span>
                                    @endif
                                @else
                                    <span class="pill">Not checked yet</span>
                                @endif
                            </div>
                            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:10px;">
                                <div style="background:rgba(15,23,42,0.58);border:1px solid var(--border);border-radius:9px;padding:10px 12px;">
                                    <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;margin-bottom:4px;">
                                        <span class="sub" style="font-weight:700;text-transform:uppercase;font-size:0.68rem;letter-spacing:0.05em;">Last Installed Commit</span>
                                        <span class="pill" style="font-size:0.66rem;">{{ $__ccSrc }}</span>
                                    </div>
                                    @if (!empty($__cc['sha']))
                                        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
                                            <code style="font-weight:700;color:#93c5fd;">{{ $__cc['sha'] }}</code>
                                            @if ($__ccDate)<span class="sub">{{ $__ccDate }} UTC</span>@endif
                                        </div>
                                        @if (!empty($__cc['message']))
                                            <div class="sub" style="margin-top:4px;color:var(--text);font-size:0.8rem;">{{ $__cc['message'] }}</div>
                                        @endif
                                        @if (!empty($__cc['author']))
                                            <div class="sub" style="margin-top:2px;font-size:0.74rem;">by {{ $__cc['author'] }}</div>
                                        @endif
                                        @if (($__cc['source'] ?? '') === 'git_head' && $__hasNew)
                                            <div class="sub" style="margin-top:5px;font-size:0.72rem;color:#fcd34d;">Tip: ZIP upgrades skip <code>.git/</code>. Click <strong>Safe Upgrade Now</strong> once to sync this commit badge.</div>
                                        @endif
                                    @else
                                        <div class="sub">Commit info unavailable on this host until first GitHub update.</div>
                                    @endif
                                </div>
                                <div style="background:rgba(15,23,42,0.58);border:1px solid {{ $__hasNew ? 'rgba(245,158,11,0.45)' : 'var(--border)' }};border-radius:9px;padding:10px 12px;">
                                    <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;margin-bottom:4px;">
                                        <span class="sub" style="font-weight:700;text-transform:uppercase;font-size:0.68rem;letter-spacing:0.05em;">Latest Remote Commit</span>
                                        @if ($__rc)
                                            <span class="pill {{ $__hasNew ? 'warn' : 'ok' }}" style="font-size:0.66rem;">{{ $__hasNew ? 'New' : 'Matches' }}</span>
                                        @endif
                                    </div>
                                    @if (!empty($__rc['sha']))
                                        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
                                            <code style="font-weight:700;color:{{ $__hasNew ? '#fcd34d' : '#6ee7b7' }};">{{ $__rc['sha'] }}</code>
                                            @if ($__rcDate)<span class="sub">{{ $__rcDate }} UTC</span>@endif
                                        </div>
                                        @if (!empty($__rc['message']))
                                            <div class="sub" style="margin-top:4px;color:var(--text);font-size:0.8rem;">{{ $__rc['message'] }}</div>
                                        @endif
                                        @if (!empty($__rc['author']))
                                            <div class="sub" style="margin-top:2px;font-size:0.74rem;">by {{ $__rc['author'] }}</div>
                                        @endif
                                    @else
                                        <div class="sub">Click <strong>Check for Updates</strong> to fetch the latest GitHub commit.</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="upd-opts">
                            <label class="upd-opt"><input type="checkbox" id="ghBackupFiles" checked> Auto-backup replaced files</label>
                            <label class="upd-opt"><input type="checkbox" id="ghBackupDb" checked> Auto-backup database first</label>
                            <label class="upd-opt"><input type="checkbox" id="ghMigrate" checked> Run pending DB migrations</label>
                            <label class="upd-opt"><input type="checkbox" id="ghClearCache" checked> Clear Laravel caches</label>
                            <label class="upd-opt"><input type="checkbox" id="ghPreserveFfmpeg" checked> Keep public/vendor/ffmpeg/</label>
                        </div>
                    </div>

                    {{-- TAB 2: UPLOAD ZIP / URL --}}
                    <div class="upd-pane" data-upd-pane="manual">
                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:16px;">
                            <div style="background:var(--surface-2);border:1px solid var(--border);border-radius:10px;padding:14px;">
                                <h3 style="margin:0 0 6px;font-size:0.95rem;">Upload Update Package (.zip)</h3>
                                <div class="sub" style="margin-bottom:10px;">Upload a release ZIP downloaded from GitHub or your PC. Automatically blocks Zip Slip &amp; protects <code>.env</code> / DB / uploads.</div>
                                <input type="file" id="updZipFile" accept=".zip" style="margin-bottom:10px;width:100%;">
                                <button type="button" class="btn-sm btn-ok" id="updApplyUploadBtn">Validate &amp; Install ZIP Safely</button>
                            </div>
                            <div style="background:var(--surface-2);border:1px solid var(--border);border-radius:10px;padding:14px;">
                                <h3 style="margin:0 0 6px;font-size:0.95rem;">Install from Direct HTTPS URL</h3>
                                <div class="sub" style="margin-bottom:10px;">Paste any direct HTTPS <code>.zip</code> archive URL (supports private repo token from Settings).</div>
                                <input type="url" id="updPackageUrl" placeholder="https://github.com/helpofai/HOA-Downloader/archive/refs/heads/main.zip" style="margin-bottom:10px;width:100%;">
                                <button type="button" class="btn-sm btn-ok" id="updApplyUrlBtn">Download &amp; Install from URL</button>
                            </div>
                        </div>
                    </div>

                    {{-- TAB 3: DATABASE MIGRATIONS & MAINTENANCE --}}
                    <div class="upd-pane" data-upd-pane="migrations">
                        <div class="row-actions" style="justify-content:space-between;margin-bottom:12px;">
                            <div class="row-actions">
                                <button type="button" class="btn-sm btn-ok" id="updRunMigBtn">Backup DB &amp; Run Pending Migrations</button>
                                <button type="button" class="btn-sm btn-warn" id="updRollbackMigBtn">Rollback Last Batch</button>
                            </div>
                            <div class="row-actions">
                                <button type="button" class="btn-sm btn-sec" data-upd-maint="preflight">Run Preflight</button>
                                <button type="button" class="btn-sm btn-sec" data-upd-maint="clear_cache">Clear Cache</button>
                                <button type="button" class="btn-sm btn-sec" data-upd-maint="optimize">Optimize</button>
                                <button type="button" class="btn-sm btn-sec" data-upd-maint="storage_link">Storage Link</button>
                            </div>
                        </div>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                <tr><th>Migration File</th><th style="width:120px;">Status</th><th style="width:90px;">Batch</th></tr>
                                </thead>
                                <tbody id="updMigTableBody">
                                @forelse ($updater['migrations']['items'] ?? [] as $m)
                                    <tr>
                                        <td><code>{{ $m['name'] }}</code></td>
                                        <td><span class="pill {{ $m['status'] === 'applied' ? 'ok' : 'warn' }}">{{ strtoupper($m['status']) }}</span></td>
                                        <td class="sub">{{ $m['batch'] ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="sub">No migration files found.</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- TAB 4: SETTINGS & BEGINNER GUIDE --}}
                    <div class="upd-pane" data-upd-pane="settings">
                        <form method="POST" action="{{ route('admin.updater.settings') }}">
                            @csrf
                            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:10px;">
                                <div>
                                    <label class="sub">GitHub Repository (owner/repo)</label>
                                    <input type="text" name="repo" value="{{ $updater['settings']['repo'] ?? 'helpofai/HOA-Downloader' }}" required style="width:100%;">
                                </div>
                                <div>
                                    <label class="sub">Branch</label>
                                    <input type="text" name="branch" value="{{ $updater['settings']['branch'] ?? 'main' }}" required style="width:100%;">
                                </div>
                                <div>
                                    <label class="sub">Release Channel</label>
                                    <select name="channel" style="width:100%;">
                                        <option value="stable" {{ ($updater['settings']['channel'] ?? 'stable') === 'stable' ? 'selected' : '' }}>Stable</option>
                                        <option value="beta" {{ ($updater['settings']['channel'] ?? '') === 'beta' ? 'selected' : '' }}>Beta</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="sub">Backups to Keep</label>
                                    <input type="number" name="keep_backups" min="2" max="30" value="{{ $updater['settings']['keep_backups'] ?? 10 }}" required style="width:100%;">
                                </div>
                            </div>
                            <div style="margin-top:10px;">
                                <label class="sub">Optional GitHub Token (only for private repos — stored masked)</label>
                                <input type="password" name="github_token" placeholder="{{ !empty($updater['settings']['has_github_token']) ? 'Token saved (leave blank to keep)' : 'ghp_...' }}" style="width:100%;max-width:460px;">
                                @if (!empty($updater['settings']['has_github_token']))
                                    <label class="sub" style="margin-left:8px;"><input type="checkbox" name="clear_github_token" value="1"> Clear saved token</label>
                                @endif
                            </div>
                            <div class="upd-opts">
                                <label class="upd-opt"><input type="checkbox" name="auto_backup_files" value="1" {{ !empty($updater['settings']['auto_backup_files']) ? 'checked' : '' }}> Default: backup files</label>
                                <label class="upd-opt"><input type="checkbox" name="auto_backup_db" value="1" {{ !empty($updater['settings']['auto_backup_db']) ? 'checked' : '' }}> Default: backup database</label>
                                <label class="upd-opt"><input type="checkbox" name="auto_migrate" value="1" {{ !empty($updater['settings']['auto_migrate']) ? 'checked' : '' }}> Default: run migrations</label>
                                <label class="upd-opt"><input type="checkbox" name="auto_clear_cache" value="1" {{ !empty($updater['settings']['auto_clear_cache']) ? 'checked' : '' }}> Default: clear caches</label>
                                <label class="upd-opt"><input type="checkbox" name="preserve_ffmpeg_wasm" value="1" {{ !empty($updater['settings']['preserve_ffmpeg_wasm']) ? 'checked' : '' }}> Default: preserve FFmpeg WASM</label>
                            </div>
                            <button type="submit" class="btn-sm btn-ok">Save Updater Settings</button>
                        </form>
                        <div class="upd-release-box idle" style="margin-top:14px;">
                            <strong>Beginner Safety Guarantee:</strong> Every upgrade and downgrade runs 100% in pure PHP (works on cPanel/LiteSpeed shared hosting without SSH, <code>git</code>, or <code>proc_open</code>). The updater <strong>never</strong> overwrites <code>.env</code>, <code>storage/</code>, <code>database/*.sqlite*</code>, <code>public/uploads/</code>, or <code>public/vendor/ffmpeg/</code>, automatically creates a rollback snapshot before touching files, and saves a second safety snapshot before downgrading.
                        </div>
                    </div>
                </div>

                {{-- HOSTING PREFLIGHT CHECKS --}}
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Shared Hosting Compatibility Preflight</h2>
                            <div class="sub">Memory: <code>{{ $updater['preflight']['environment']['memory_limit'] ?? '?' }}</code> &bull; Max exec: <code>{{ $updater['preflight']['environment']['max_execution_time'] ?? '?' }}s</code> &bull; Upload max: <code>{{ $updater['preflight']['environment']['upload_max_filesize'] ?? '?' }}</code></div>
                        </div>
                        <button type="button" class="btn-sm btn-sec" data-upd-maint="preflight">Re-check Environment</button>
                    </div>
                    <div class="upd-check-grid">
                        @foreach ($updater['preflight']['checks'] ?? [] as $check)
                            <div class="upd-check-card">
                                <span class="upd-check-dot {{ $check['status'] }}"></span>
                                <div>
                                    <div style="font-size:0.84rem;font-weight:700;">{{ $check['label'] }}</div>
                                    <div class="sub">{{ $check['detail'] }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- SAFE DOWNGRADE / BACKUP VAULT --}}
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Safe Downgrade &amp; Backup Vault</h2>
                            <div class="sub">One-click rollback to any previous snapshot. Restoring automatically saves a safety copy of your current state first.</div>
                        </div>
                        <button type="button" class="btn-sm btn-sec" id="updRefreshVaultBtn">Refresh List</button>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                            <tr><th>Backup ID</th><th>Version</th><th>Reason</th><th>Contents</th><th>Size</th><th>Actions</th></tr>
                            </thead>
                            <tbody id="updBackupsBody">
                            @forelse ($updater['backups'] ?? [] as $bk)
                                <tr>
                                    <td><code>{{ $bk['id'] }}</code><div class="sub">{{ $bk['created_at'] ?? '' }}</div></td>
                                    <td><span class="pill ok">v{{ $bk['version'] ?? '?' }}</span></td>
                                    <td class="sub">{{ $bk['reason'] ?? 'manual' }}</td>
                                    <td class="sub">{{ $bk['file_count'] ?? 0 }} files{{ !empty($bk['has_db_backup']) ? ' + DB' : '' }}</td>
                                    <td class="sub">{{ number_format(($bk['total_bytes'] ?? 0) / 1024, 1) }} KB</td>
                                    <td>
                                        <div class="row-actions">
                                            <button type="button" class="btn-sm btn-warn" data-upd-rollback="{{ $bk['id'] }}" data-has-db="{{ !empty($bk['has_db_backup']) ? '1' : '0' }}">Rollback</button>
                                            <a href="{{ route('admin.updater.backups.download', $bk['id']) }}" class="btn-sm btn-sec" style="text-decoration:none;">ZIP</a>
                                            <button type="button" class="btn-sm btn-danger" data-upd-delete="{{ $bk['id'] }}">Delete</button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="sub">No backups yet. Click <strong>+ Backup Now</strong> to create your first snapshot.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- HISTORY --}}
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Updater History (Latest 50 Events)</h2>
                            <div class="sub">Persistent log stored in <code>storage/app/updater/history.json</code>.</div>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                            <tr><th style="width:170px;">Timestamp</th><th style="width:130px;">Action</th><th style="width:80px;">Status</th><th>Details</th></tr>
                            </thead>
                            <tbody id="updHistoryBody">
                            @forelse ($updater['history'] ?? [] as $h)
                                <tr>
                                    <td class="sub">{{ $h['timestamp'] ?? '' }}</td>
                                    <td><code>{{ $h['action'] ?? '' }}</code></td>
                                    <td><span class="pill {{ ($h['status'] ?? '') === 'ok' ? 'ok' : 'err' }}">{{ strtoupper($h['status'] ?? 'INFO') }}</span></td>
                                    <td class="sub">{{ $h['message'] ?? '' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="sub">No updater events recorded yet.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            {{-- SECTION: DIAGNOSTICS LOGS --}}
            <section class="section-panel" data-section-panel="diagnostics" data-title="Diagnostics & Upstream Error Logs">
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Upstream &amp; TeraBox Diagnostics Log</h2>
                            <div class="sub">
                                Shows the latest {{ count($diagnosticsLog['entries']) }} warning/error entries from
                                <code>storage/logs/laravel.log</code> (secrets &amp; cookies are automatically redacted).
                                @if ($diagnosticsLog['exists'])
                                    Size: {{ number_format($diagnosticsLog['size_bytes'] / 1024, 1) }} KB
                                    @if ($diagnosticsLog['updated_at'])
                                        &bull; Updated: {{ $diagnosticsLog['updated_at'] }}
                                    @endif
                                @endif
                            </div>
                        </div>
                        <div class="row-actions">
                            <button type="button" class="btn-sm btn-sec" onclick="window.location.hash='diagnostics'; window.location.reload();">Refresh</button>
                            <form method="POST" action="{{ route('admin.diagnostics.clear') }}" onsubmit="return confirm('Clear storage/logs/laravel.log?');">
                                @csrf
                                <button type="submit" class="btn-sm btn-danger">Clear Log</button>
                            </form>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                            <tr>
                                <th style="width:170px;">Timestamp</th>
                                <th style="width:100px;">Level</th>
                                <th>Diagnostic Message &amp; Context</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse ($diagnosticsLog['entries'] as $entry)
                                <tr>
                                    <td class="sub" style="white-space:nowrap;">{{ $entry['timestamp'] }}</td>
                                    <td>
                                        <span class="pill {{ in_array($entry['level'], ['ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'], true) ? 'err' : 'warn' }}">
                                            {{ $entry['level'] }}
                                        </span>
                                    </td>
                                    <td><code style="white-space:pre-wrap; word-break:break-word; font-size:0.78rem;">{{ $entry['message'] }}</code></td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="sub">No TeraBox/upstream warnings or errors recorded yet. Run a resolve test and refresh this page.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                    <details class="collapse-box">
                        <summary>Beginner Guide &amp; Troubleshooting (Reading Diagnostic Logs)</summary>
                        <div class="muted" style="margin-bottom:8px;">
                            Log timestamps in <code>storage/logs/laravel.log</code> are recorded in <strong>UTC</strong> (IST = UTC + 05:30). Secrets, cookies, and proxy passwords are masked automatically.
                        </div>
                        <div class="table-wrap">
                            <table>
                                <thead><tr><th>Message Pattern</th><th>Likely Cause</th><th>Fix</th></tr></thead>
                                <tbody>
                                    <tr><td><code>HTTP 451</code> (xHamster/XNXX)</td><td>UK / regional legal block on server or relay</td><td>Route via US, DE, NL, or SG relay in <strong>Proxy &amp; Relay Pool</strong>.</td></tr>
                                    <tr><td><code>LOGIN_REQUIRED</code> (YouTube)</td><td>Shared IP bot-check on unauthenticated resolve</td><td>Add a secondary throwaway YouTube cookie in <strong>YouTube API</strong>.</td></tr>
                                    <tr><td><code>errno: 460030</code> (TeraBox)</td><td>TeraBox CAPTCHA triggered on account cookie</td><td>Pause/rotate the cookie in <strong>TeraBox Cookies</strong>.</td></tr>
                                    <tr><td><code>cURL error 28</code></td><td>Slow upstream or blocked outbound port</td><td>Increase timeout in <strong>Proxy &amp; Runtime</strong> or enable a relay.</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </details>
                </div>
            </section>

            {{-- SECTION: AUDIT LOG --}}
            <section class="section-panel" data-section-panel="audit" data-title="Security Audit Log">
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Security Audit Log (Latest 30 Events)</h2>
                            <div class="sub">Tracks authentication attempts, user/app approvals, suspensions, and token rotations.</div>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                            <tr>
                                <th>Time</th>
                                <th>Event</th>
                                <th>Target User</th>
                                <th>Actor</th>
                                <th>IP</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse ($auditLogs as $log)
                                <tr>
                                    <td class="sub">{{ $log->created_at?->diffForHumans() }}</td>
                                    <td><code>{{ $log->event }}</code></td>
                                    <td class="sub">{{ $log->user->email ?? '-' }}</td>
                                    <td class="sub">{{ $log->actor->email ?? '-' }}</td>
                                    <td class="sub">{{ $log->ip_address ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="sub">No audit events recorded yet.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                    <details class="collapse-box">
                        <summary>Audit Log Reference (What Gets Recorded)</summary>
                        <div class="muted">
                            Every sensitive account action is logged with timestamp, actor, target user, and client IP (example: <code>user.approved</code>, <code>app.suspended</code>, <code>auth.login_failed</code>, <code>token.rotated</code>). Use this tab to verify suspicious sign-ins or review approval history before revoking access.
                        </div>
                    </details>
                </div>
            </section>
