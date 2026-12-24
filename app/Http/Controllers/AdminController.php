<?php

namespace App\Http\Controllers;

use App\Models\ApiApp;
use App\Models\AuthAuditLog;
use App\Models\MediaActivity;
use App\Models\User;
use App\Services\CookiePoolService;
use App\Services\FfmpegService;
use App\Services\MediaExtractorService;
use App\Services\RelaySyncService;
use App\Services\SettingsService;
use App\Services\SystemUpdaterService;
use App\Services\TeraboxService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function __construct(
        private SettingsService $settings,
        private CookiePoolService $cookiePool,
    ) {}

    public function setupForm(): View|RedirectResponse
    {
        if ($this->settings->hasAdminCredentials()) {
            return redirect()->route('admin.login');
        }

        return view('admin.auth', ['mode' => 'setup']);
    }

    public function setupSave(Request $request): RedirectResponse
    {
        if ($this->settings->hasAdminCredentials()) {
            return redirect()->route('admin.login');
        }

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'min:2', 'max:100'],
            'email' => ['nullable', 'email', 'max:191', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:128', 'confirmed'],
        ]);

        $admin = User::query()->create([
            'name' => trim((string) ($validated['name'] ?? '')) ?: 'Administrator',
            'email' => strtolower(trim((string) ($validated['email'] ?? ''))) ?: 'admin@localhost',
            'password' => Hash::make($validated['password']),
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_ACTIVE,
            'approved_at' => now(),
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        $this->settings->setAdminPassword($validated['password']);
        Auth::login($admin);
        $request->session()->regenerate();
        $request->session()->put('terabox_admin_authenticated', true);

        AuthAuditLog::record('admin_setup_completed', $admin->id, $admin->id, $request);

        return redirect()->route('admin.dashboard')->with('status', 'Admin account created.');
    }

    public function loginForm(): View|RedirectResponse
    {
        if (! $this->settings->hasAdminCredentials()) {
            return redirect()->route('admin.setup');
        }

        if ((Auth::check() && Auth::user()?->isAdmin()) || session('terabox_admin_authenticated', false)) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth', ['mode' => 'login']);
    }

    public function login(Request $request): RedirectResponse
    {
        if (! $this->settings->hasAdminCredentials()) {
            return redirect()->route('admin.setup');
        }

        $validated = $request->validate([
            'email' => ['nullable', 'email', 'max:191'],
            'password' => ['required', 'string', 'max:256'],
        ]);

        $email = isset($validated['email']) ? strtolower(trim((string) $validated['email'])) : '';

        if ($email !== '') {
            if (Auth::attempt(['email' => $email, 'password' => $validated['password']])) {
                /** @var User $user */
                $user = Auth::user();
                if ($user->isAdmin()) {
                    $request->session()->regenerate();
                    $request->session()->put('terabox_admin_authenticated', true);
                    $user->forceFill([
                        'last_login_at' => now(),
                        'last_login_ip' => $request->ip(),
                    ])->save();
                    AuthAuditLog::record('admin_login_success', $user->id, $user->id, $request);

                    return redirect()->route('admin.dashboard');
                }

                Auth::logout();
                AuthAuditLog::record('admin_login_denied', $user->id, $user->id, $request, ['reason' => 'not_admin']);

                return back()->withErrors(['password' => 'This account does not have administrator privileges.']);
            }

            AuthAuditLog::record('admin_login_failed', null, null, $request, ['email' => $email]);

            return back()->withErrors(['password' => 'Invalid admin credentials.']);
        }

        // Password-only login (for TERABOX_ADMIN_PASSWORD or legacy admin setup)
        if (! $this->settings->verifyAdminPassword($validated['password'])) {
            AuthAuditLog::record('admin_login_failed', null, null, $request, ['mode' => 'password_only']);

            return back()->withErrors(['password' => 'Invalid admin password.']);
        }

        $request->session()->regenerate();
        $request->session()->put('terabox_admin_authenticated', true);
        AuthAuditLog::record('admin_login_success', null, null, $request, ['mode' => 'password_only']);

        return redirect()->route('admin.dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        $actorId = Auth::id();
        AuthAuditLog::record('admin_logout', $actorId, $actorId, $request);

        Auth::logout();
        $request->session()->forget('terabox_admin_authenticated');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('status', 'Logged out.');
    }

    public function dashboard(): View
    {
        $cookies = $this->settings->getCookies();
        $poolStatus = $this->cookiePool->status();
        $statusByMasked = [];
        foreach ($poolStatus['entries'] as $entry) {
            $statusByMasked[$entry['masked']] = $entry;
        }

        $enrichedCookies = array_map(function (array $entry) use ($statusByMasked): array {
            $normalized = $this->cookiePool->normalizeCookie((string) $entry['cookie']);
            $masked = $this->maskCookie($normalized);
            $live = $statusByMasked[$masked] ?? null;

            return [
                ...$entry,
                'masked' => $masked,
                'in_cooldown' => $this->cookiePool->isInCooldown($normalized),
                'hits' => $live['hits'] ?? 0,
                'reason' => $live['reason'] ?? null,
            ];
        }, $cookies);

        $users = User::query()->withCount('apiApps')->latest()->get();
        $apps = ApiApp::query()->with(['user', 'tokens'])->latest()->get();
        $auditLogs = AuthAuditLog::query()->with(['user', 'actor'])->latest('id')->limit(30)->get();

        return view('admin.dashboard', [
            'cookies' => $enrichedCookies,
            'cookieSummary' => $poolStatus,
            'apiKeys' => $this->settings->getApiKeys(),
            'general' => $this->settings->getGeneralSettings(),
            'envValues' => $this->settings->exportEnvValues(),
            'isEnvAdminPassword' => $this->settings->isEnvAdminPasswordActive(),
            'dbDriver' => (string) config('database.default'),
            'users' => $users,
            'apps' => $apps,
            'auditLogs' => $auditLogs,
            'pendingUsersCount' => $users->where('status', User::STATUS_PENDING)->count(),
            'pendingAppsCount' => $apps->where('status', ApiApp::STATUS_PENDING)->count(),
            'supportedDomains' => $this->settings->getSupportedDomains(),
            'mirrorOrigins' => $this->settings->getMirrorOrigins(),
            'ffmpegStatus' => app(FfmpegService::class)->status(),
            'platformDomains' => $this->settings->getPlatformDomains(),
            'relaySuffixCount' => count(app(RelaySyncService::class)->collectAllRelaySuffixes()),
            'facebookSettings' => $this->settings->getFacebookSettings(),
            'facebookStats' => [
                'resolved' => MediaActivity::query()->where('platform', 'facebook')->where('action_type', MediaActivity::ACTION_RESOLVED)->count(),
                'played' => MediaActivity::query()->where('platform', 'facebook')->where('action_type', MediaActivity::ACTION_PLAYED)->count(),
                'downloaded' => MediaActivity::query()->where('platform', 'facebook')->where('action_type', MediaActivity::ACTION_DOWNLOADED)->count(),
            ],
            'xhamsterSettings' => $this->settings->getXhamsterSettings(),
            'xhamsterStats' => [
                'resolved' => MediaActivity::query()->where('platform', 'xhamster')->where('action_type', MediaActivity::ACTION_RESOLVED)->count(),
                'played' => MediaActivity::query()->where('platform', 'xhamster')->where('action_type', MediaActivity::ACTION_PLAYED)->count(),
                'downloaded' => MediaActivity::query()->where('platform', 'xhamster')->where('action_type', MediaActivity::ACTION_DOWNLOADED)->count(),
            ],
            'diagnosticsLog' => $this->readDiagnosticsLog(),
            'updater' => (static function (): array {
                $svc = app(SystemUpdaterService::class);

                return [
                    'version' => $svc->currentVersion(),
                    'settings' => $svc->getPublicSettings(),
                    'preflight' => $svc->preflight(),
                    'migrations' => $svc->migrationStatus(),
                    'backups' => $svc->listBackups(),
                    'history' => $svc->getHistory(),
                ];
            })(),
        ]);
    }

    public function approveUser(Request $request, User $user): RedirectResponse
    {
        $user->forceFill([
            'status' => User::STATUS_ACTIVE,
            'approved_at' => now(),
            'approved_by' => Auth::id(),
        ])->save();

        AuthAuditLog::record('user_approved', $user->id, Auth::id(), $request);

        return redirect()->route('admin.dashboard')->with('status', "Approved user {$user->email}.");
    }

    public function suspendUser(Request $request, User $user): RedirectResponse
    {
        if (Auth::id() === $user->id) {
            return redirect()->route('admin.dashboard')->with('error', 'You cannot suspend your own account.');
        }

        $user->forceFill(['status' => User::STATUS_SUSPENDED])->save();
        AuthAuditLog::record('user_suspended', $user->id, Auth::id(), $request);

        return redirect()->route('admin.dashboard')->with('status', "Suspended user {$user->email}.");
    }

    public function toggleUserRole(Request $request, User $user): RedirectResponse
    {
        if (Auth::id() === $user->id) {
            return redirect()->route('admin.dashboard')->with('error', 'You cannot change your own role.');
        }

        $newRole = $user->role === User::ROLE_ADMIN ? User::ROLE_USER : User::ROLE_ADMIN;
        $user->forceFill([
            'role' => $newRole,
            'status' => User::STATUS_ACTIVE,
            'approved_at' => $user->approved_at ?? now(),
            'approved_by' => $user->approved_by ?? Auth::id(),
        ])->save();

        AuthAuditLog::record('user_role_changed', $user->id, Auth::id(), $request, ['role' => $newRole]);

        return redirect()->route('admin.dashboard')->with('status', "Updated {$user->email} role to {$newRole}.");
    }

    public function deleteUser(Request $request, User $user): RedirectResponse
    {
        if (Auth::id() === $user->id) {
            return redirect()->route('admin.dashboard')->with('error', 'You cannot delete your own account.');
        }

        $email = $user->email;
        $userId = $user->id;
        $user->delete();

        AuthAuditLog::record('user_deleted', null, Auth::id(), $request, ['deleted_user_id' => $userId, 'email' => $email]);

        return redirect()->route('admin.dashboard')->with('status', "Deleted user {$email}.");
    }

    public function approveApp(Request $request, ApiApp $app): RedirectResponse
    {
        $validated = $request->validate([
            'rate_limit_per_minute' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'daily_quota' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'review_note' => ['nullable', 'string', 'max:255'],
        ]);

        $app->forceFill([
            'status' => ApiApp::STATUS_APPROVED,
            'rate_limit_per_minute' => (int) ($validated['rate_limit_per_minute'] ?? $app->rate_limit_per_minute),
            'daily_quota' => (int) ($validated['daily_quota'] ?? $app->daily_quota),
            'review_note' => $validated['review_note'] ?? $app->review_note,
            'approved_at' => now(),
            'approved_by' => Auth::id(),
        ])->save();

        AuthAuditLog::record('app_approved', $app->user_id, Auth::id(), $request, ['app_id' => $app->id]);

        return redirect()->route('admin.dashboard')->with('status', "Approved app '{$app->name}'.");
    }

    public function rejectApp(Request $request, ApiApp $app): RedirectResponse
    {
        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:255'],
        ]);

        $app->forceFill([
            'status' => ApiApp::STATUS_REJECTED,
            'review_note' => $validated['review_note'] ?? 'Rejected by administrator',
        ])->save();

        AuthAuditLog::record('app_rejected', $app->user_id, Auth::id(), $request, ['app_id' => $app->id]);

        return redirect()->route('admin.dashboard')->with('status', "Rejected app '{$app->name}'.");
    }

    public function suspendApp(Request $request, ApiApp $app): RedirectResponse
    {
        $app->forceFill(['status' => ApiApp::STATUS_SUSPENDED])->save();
        AuthAuditLog::record('app_suspended', $app->user_id, Auth::id(), $request, ['app_id' => $app->id]);

        return redirect()->route('admin.dashboard')->with('status', "Suspended app '{$app->name}'.");
    }

    public function addCookie(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'cookie' => ['required', 'string', 'max:16384'],
            'label' => ['nullable', 'string', 'max:64'],
        ]);

        $rawChunks = str_contains($validated['cookie'], '||') || str_contains($validated['cookie'], "\n")
            ? (preg_split('/(?:\|\||\r\n|\r|\n)+/', $validated['cookie']) ?: [])
            : (! preg_match('/expires=/i', $validated['cookie']) ? explode(',', $validated['cookie']) : [$validated['cookie']]);
        $cookies = $this->settings->getCookies();
        $added = 0;

        foreach ($rawChunks as $chunk) {
            $trimmed = trim($chunk);
            if ($trimmed === '') {
                continue;
            }
            $normalized = $this->cookiePool->normalizeCookie($trimmed);
            $cookies[] = [
                'id' => (string) Str::uuid(),
                'label' => trim((string) ($validated['label'] ?? '')) ?: 'Cookie #'.(count($cookies) + 1),
                'cookie' => $normalized,
                'enabled' => true,
                'created_at' => now()->toIso8601String(),
            ];
            $added++;
        }

        $this->settings->saveCookies($cookies);

        return redirect()->route('admin.dashboard')->with('status', "Added {$added} cookie(s) to the pool.");
    }

    public function toggleCookie(string $id): RedirectResponse
    {
        $cookies = array_map(static function (array $entry) use ($id): array {
            if ($entry['id'] === $id) {
                $entry['enabled'] = ! $entry['enabled'];
            }

            return $entry;
        }, $this->settings->getCookies());

        $this->settings->saveCookies($cookies);

        return redirect()->route('admin.dashboard')->with('status', 'Cookie status updated.');
    }

    public function deleteCookie(string $id): RedirectResponse
    {
        $cookies = array_values(array_filter(
            $this->settings->getCookies(),
            static fn (array $entry): bool => $entry['id'] !== $id
        ));

        $this->settings->saveCookies($cookies);

        return redirect()->route('admin.dashboard')->with('status', 'Cookie removed.');
    }

    public function randomizeCookies(): RedirectResponse
    {
        $cookies = $this->settings->getCookies();
        shuffle($cookies);
        $this->settings->saveCookies($cookies);
        $this->cookiePool->resetAll();

        return redirect()->route('admin.dashboard')->with('status', 'Cookie pool order randomized and rotation index reset.');
    }

    public function resetCookieCooldowns(): RedirectResponse
    {
        $this->cookiePool->resetAll();

        return redirect()->route('admin.dashboard')->with('status', 'All cookie cooldowns and hit counters reset.');
    }

    public function addApiKey(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'label' => ['nullable', 'string', 'max:64'],
            'key' => ['nullable', 'string', 'min:8', 'max:128'],
            'generate' => ['nullable', 'boolean'],
        ]);

        $keyValue = ! empty($validated['generate']) || empty($validated['key'])
            ? 'tbx_'.Str::random(32)
            : trim((string) $validated['key']);

        $keys = $this->settings->getApiKeys();
        $keys[] = [
            'id' => (string) Str::uuid(),
            'label' => trim((string) ($validated['label'] ?? '')) ?: 'API Key #'.(count($keys) + 1),
            'key' => $keyValue,
            'enabled' => true,
            'created_at' => now()->toIso8601String(),
        ];

        $this->settings->saveApiKeys($keys);

        return redirect()->route('admin.dashboard')->with('status', "Global API key created: {$keyValue}");
    }

    public function toggleApiKey(string $id): RedirectResponse
    {
        $keys = array_map(static function (array $entry) use ($id): array {
            if ($entry['id'] === $id) {
                $entry['enabled'] = ! $entry['enabled'];
            }

            return $entry;
        }, $this->settings->getApiKeys());

        $this->settings->saveApiKeys($keys);

        return redirect()->route('admin.dashboard')->with('status', 'API key status updated.');
    }

    public function deleteApiKey(string $id): RedirectResponse
    {
        $keys = array_values(array_filter(
            $this->settings->getApiKeys(),
            static fn (array $entry): bool => $entry['id'] !== $id
        ));

        $this->settings->saveApiKeys($keys);

        return redirect()->route('admin.dashboard')->with('status', 'API key deleted.');
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'rotation_strategy' => ['required', 'in:round_robin,random,least_used'],
            'cookie_cooldown_seconds' => ['required', 'integer', 'min:10', 'max:86400'],
            'default_app_rate_limit' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'default_app_daily_quota' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'api_base_url' => ['required', 'url', 'max:255'],
            'cache_ttl' => ['required', 'integer', 'min:0', 'max:86400'],
            'rate_limit_per_minute' => ['required', 'integer', 'min:1', 'max:10000'],
            'timeout' => ['required', 'integer', 'min:5', 'max:120'],
            'http_proxy' => ['nullable', 'string', 'max:512'],
            'download_dir' => ['nullable', 'string', 'max:512'],
            'ffmpeg_mode' => ['nullable', 'in:auto,server,browser_wasm'],
        ]);

        $this->settings->saveGeneralSettings([
            ...$this->settings->getGeneralSettings(),
            'require_api_key' => $request->boolean('require_api_key'),
            'require_user_approval' => $request->boolean('require_user_approval'),
            'require_app_approval' => $request->boolean('require_app_approval'),
            'require_guest_human_verify' => $request->boolean('require_guest_human_verify'),
            'default_app_rate_limit' => (int) ($validated['default_app_rate_limit'] ?? 60),
            'default_app_daily_quota' => (int) ($validated['default_app_daily_quota'] ?? 1000),
            'allow_custom_cookie' => $request->boolean('allow_custom_cookie'),
            'randomize_user_agent' => $request->boolean('randomize_user_agent'),
            'rotation_strategy' => $validated['rotation_strategy'],
            'cookie_cooldown_seconds' => (int) $validated['cookie_cooldown_seconds'],
            'api_base_url' => rtrim($validated['api_base_url'], '/'),
            'cache_ttl' => (int) $validated['cache_ttl'],
            'rate_limit_per_minute' => (int) $validated['rate_limit_per_minute'],
            'timeout' => (int) $validated['timeout'],
            'http_proxy' => isset($validated['http_proxy']) && trim($validated['http_proxy']) !== '' ? trim($validated['http_proxy']) : null,
            'download_dir' => isset($validated['download_dir']) && trim($validated['download_dir']) !== '' ? trim($validated['download_dir']) : storage_path('app/terabox-downloads'),
            'ffmpeg_mode' => (string) ($validated['ffmpeg_mode'] ?? 'auto'),
        ]);

        return redirect()->route('admin.dashboard')->with('status', 'Settings saved and applied.');
    }

    public function saveCloudflareSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'cloudflare_relay_url' => ['nullable', 'url', 'max:512'],
            'cloudflare_relay_secret' => ['nullable', 'string', 'max:256'],
        ]);

        $this->settings->saveGeneralSettings([
            ...$this->settings->getGeneralSettings(),
            'try_incoming_origin_first' => $request->boolean('try_incoming_origin_first'),
            'trust_cloudflare_proxy' => $request->boolean('trust_cloudflare_proxy'),
            'use_cloudflare_relay' => $request->boolean('use_cloudflare_relay'),
            'cloudflare_relay_url' => isset($validated['cloudflare_relay_url']) && trim($validated['cloudflare_relay_url']) !== ''
                ? rtrim(trim($validated['cloudflare_relay_url']), '/')
                : null,
            'cloudflare_relay_secret' => isset($validated['cloudflare_relay_secret']) && trim($validated['cloudflare_relay_secret']) !== ''
                ? trim($validated['cloudflare_relay_secret'])
                : null,
        ]);

        return redirect()->route('admin.dashboard')->with('status', 'Cloudflare & domain routing settings saved.');
    }

    public function addDomain(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'domain' => ['required', 'string', 'max:2048'],
        ]);

        $chunks = preg_split('/[\s,]+/', trim($validated['domain'])) ?: [];
        $domains = $this->settings->getSupportedDomains();
        $added = 0;

        foreach ($chunks as $chunk) {
            $host = $this->extractHostname($chunk);
            if ($host !== '' && ! in_array($host, $domains, true)) {
                $domains[] = $host;
                $added++;
            }
        }

        $this->settings->saveSupportedDomains($domains);

        return redirect()->route('admin.dashboard')->with('status', "Added {$added} supported domain(s).");
    }

    public function deleteDomain(Request $request): RedirectResponse
    {
        $validated = $request->validate(['domain' => ['required', 'string', 'max:255']]);
        $target = strtolower(trim($validated['domain']));
        $domains = array_values(array_filter(
            $this->settings->getSupportedDomains(),
            static fn (string $d): bool => $d !== $target
        ));
        $this->settings->saveSupportedDomains($domains);

        return redirect()->route('admin.dashboard')->with('status', "Removed domain {$target}.");
    }

    public function resetDomains(): RedirectResponse
    {
        $this->settings->resetSupportedDomains();

        return redirect()->route('admin.dashboard')->with('status', 'Supported domains reset to defaults & synced to cloudflare-worker/relay.js.');
    }

    public function addPlatformDomain(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'platform' => ['required', 'in:terabox,youtube,facebook,instagram,tiktok,twitter,xhamster'],
            'domain' => ['required', 'string', 'max:2048'],
        ]);

        $platform = $validated['platform'];
        $chunks = preg_split('/[\s,]+/', trim($validated['domain'])) ?: [];
        $hosts = [];
        foreach ($chunks as $chunk) {
            $host = $this->extractHostname($chunk);
            if ($host !== '' && ! in_array($host, $hosts, true)) {
                $hosts[] = $host;
            }
        }

        if ($hosts === []) {
            return redirect()->to(route('admin.dashboard').'#domains')->with('error', 'Please enter a valid domain or subdomain.');
        }

        $added = 0;
        if ($platform === 'terabox') {
            $list = $this->settings->getSupportedDomains();
            foreach ($hosts as $h) {
                if (! in_array($h, $list, true)) {
                    $list[] = $h;
                    $added++;
                }
            }
            $this->settings->saveSupportedDomains($list);
        } elseif ($platform === 'facebook') {
            $fb = $this->settings->getFacebookSettings();
            $list = is_array($fb['allowed_hosts'] ?? null) ? $fb['allowed_hosts'] : [];
            foreach ($hosts as $h) {
                if (! in_array($h, $list, true)) {
                    $list[] = $h;
                    $added++;
                }
            }
            $fb['allowed_hosts'] = $list;
            $this->settings->saveFacebookSettings($fb);
        } elseif ($platform === 'xhamster') {
            $xh = $this->settings->getXhamsterSettings();
            $list = is_array($xh['allowed_hosts'] ?? null) ? $xh['allowed_hosts'] : [];
            foreach ($hosts as $h) {
                if (! in_array($h, $list, true)) {
                    $list[] = $h;
                    $added++;
                }
            }
            $xh['allowed_hosts'] = $list;
            $this->settings->saveXhamsterSettings($xh);
        } else {
            $map = $this->settings->getPlatformDomains();
            $list = $map[$platform] ?? [];
            foreach ($hosts as $h) {
                if (! in_array($h, $list, true)) {
                    $list[] = $h;
                    $added++;
                }
            }
            $map[$platform] = $list;
            $this->settings->savePlatformDomains($map);
        }

        $sync = $this->settings->syncRelayWorker();

        return redirect()->to(route('admin.dashboard').'#domains')
            ->with('status', "Added {$added} domain(s) to ".strtoupper($platform)." & auto-synced {$sync['count']} hosts to cloudflare-worker/relay.js.");
    }

    public function deletePlatformDomain(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'platform' => ['required', 'in:terabox,youtube,facebook,instagram,tiktok,twitter,xhamster'],
            'domain' => ['required', 'string', 'max:255'],
        ]);

        $platform = $validated['platform'];
        $target = strtolower(trim($validated['domain']));
        $filterFn = static fn (string $d): bool => $d !== $target;

        if ($platform === 'terabox') {
            $this->settings->saveSupportedDomains(array_values(array_filter($this->settings->getSupportedDomains(), $filterFn)));
        } elseif ($platform === 'facebook') {
            $fb = $this->settings->getFacebookSettings();
            $fb['allowed_hosts'] = array_values(array_filter((array) ($fb['allowed_hosts'] ?? []), $filterFn));
            $this->settings->saveFacebookSettings($fb);
        } elseif ($platform === 'xhamster') {
            $xh = $this->settings->getXhamsterSettings();
            $xh['allowed_hosts'] = array_values(array_filter((array) ($xh['allowed_hosts'] ?? []), $filterFn));
            $this->settings->saveXhamsterSettings($xh);
        } else {
            $map = $this->settings->getPlatformDomains();
            $map[$platform] = array_values(array_filter($map[$platform] ?? [], $filterFn));
            $this->settings->savePlatformDomains($map);
        }

        $sync = $this->settings->syncRelayWorker();

        return redirect()->to(route('admin.dashboard').'#domains')
            ->with('status', "Removed {$target} from ".strtoupper($platform)." & updated cloudflare-worker/relay.js ({$sync['count']} hosts).");
    }

    public function resetPlatformDomains(): RedirectResponse
    {
        $this->settings->resetPlatformDomains();
        $sync = $this->settings->syncRelayWorker();

        return redirect()->to(route('admin.dashboard').'#domains')
            ->with('status', "Platform domains (YT, IG, TT, X) reset to defaults & synced {$sync['count']} hosts to cloudflare-worker/relay.js.");
    }

    public function syncRelayWorker(): RedirectResponse
    {
        $sync = $this->settings->syncRelayWorker();

        return redirect()->to(route('admin.dashboard').'#domains')->with(
            $sync['synced'] ? 'status' : 'error',
            $sync['synced']
                ? "Synchronized {$sync['count']} domain/subdomain suffixes across all 7 platforms into cloudflare-worker/relay.js."
                : "Could not write to {$sync['path']} (check file permissions)."
        );
    }

    public function addMirror(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'origin' => ['required', 'string', 'max:255'],
        ]);

        $host = $this->extractHostname($validated['origin']);
        if ($host === '') {
            return redirect()->route('admin.dashboard')->with('error', 'Invalid mirror origin URL.');
        }

        $origin = "https://{$host}";
        $origins = $this->settings->getMirrorOrigins();
        if (! in_array($origin, $origins, true)) {
            $origins[] = $origin;
            $this->settings->saveMirrorOrigins($origins);
        }

        return redirect()->route('admin.dashboard')->with('status', "Added mirror origin {$origin}.");
    }

    public function deleteMirror(Request $request): RedirectResponse
    {
        $validated = $request->validate(['origin' => ['required', 'string', 'max:255']]);
        $target = rtrim(trim($validated['origin']), '/');
        $origins = array_values(array_filter(
            $this->settings->getMirrorOrigins(),
            static fn (string $o): bool => $o !== $target
        ));
        $this->settings->saveMirrorOrigins($origins);

        return redirect()->route('admin.dashboard')->with('status', "Removed mirror origin {$target}.");
    }

    public function resetMirrors(): RedirectResponse
    {
        $this->settings->resetMirrorOrigins();

        return redirect()->route('admin.dashboard')->with('status', 'Mirror origins reset to defaults.');
    }

    public function syncEnv(): RedirectResponse
    {
        $ok = $this->settings->syncToEnv();

        return redirect()->route('admin.dashboard')->with(
            $ok ? 'status' : 'error',
            $ok
                ? 'Synced all active cookies, API keys, and settings to .env.'
                : 'Could not write to .env (file missing or read-only). Copy the .env block manually.'
        );
    }

    public function clearCache(Request $request): RedirectResponse
    {
        Cache::flush();
        $this->settings->forgetCache();
        Artisan::call('config:clear');

        if ($request->boolean('regenerate_session')) {
            $request->session()->regenerate(true);
        }

        return redirect()->route('admin.dashboard')->with('status', 'Application cache cleared.');
    }

    public function changePassword(Request $request): RedirectResponse
    {
        if ($this->settings->isEnvAdminPasswordActive()) {
            return redirect()->route('admin.dashboard')->with('error', 'Admin password is locked by TERABOX_ADMIN_PASSWORD in .env.');
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'max:128', 'confirmed'],
        ]);

        $this->settings->setAdminPassword($validated['password']);
        if (Auth::check() && Auth::user()?->isAdmin()) {
            Auth::user()->update(['password' => Hash::make($validated['password'])]);
        }

        return redirect()->route('admin.dashboard')->with('status', 'Admin password updated.');
    }

    public function testShare(Request $request, TeraboxService $terabox): RedirectResponse
    {
        $validated = $request->validate([
            'test_url' => ['required', 'string', 'max:2048'],
        ]);

        try {
            $result = $terabox->resolve($validated['test_url'], ['bypass_cache' => true]);
            $count = count($result['files']);

            return redirect()->route('admin.dashboard')->with('status', "Live test succeeded: resolved {$count} item(s) from {$result['surl']}.");
        } catch (\Throwable $e) {
            return redirect()->route('admin.dashboard')->with('error', 'Live test failed: '.$e->getMessage());
        }
    }

    public function saveFacebookSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'rate_limit_per_minute' => ['required', 'integer', 'min:1', 'max:10000'],
            'cookie' => ['nullable', 'string', 'max:4096'],
            'user_agent' => ['nullable', 'string', 'max:512'],
            'allowed_hosts' => ['nullable', 'string', 'max:4096'],
        ]);

        $current = $this->settings->getFacebookSettings();

        $cookie = $current['cookie'] ?? null;
        if ($request->boolean('clear_cookie')) {
            $cookie = null;
        } elseif (isset($validated['cookie']) && trim($validated['cookie']) !== '') {
            $cookie = trim($validated['cookie']);
        }

        $hostsRaw = preg_split('/[\s,]+/', trim((string) ($validated['allowed_hosts'] ?? ''))) ?: [];
        $allowedHosts = [];
        foreach ($hostsRaw as $entry) {
            $host = $this->extractHostname($entry);
            if ($host !== '' && ! in_array($host, $allowedHosts, true)) {
                $allowedHosts[] = $host;
            }
        }
        if ($allowedHosts === []) {
            $allowedHosts = $current['allowed_hosts'];
        }

        $this->settings->saveFacebookSettings([
            'enabled' => $request->boolean('enabled'),
            'enable_reels' => $request->boolean('enable_reels'),
            'enable_dash' => $request->boolean('enable_dash'),
            'enable_embed_fallback' => $request->boolean('enable_embed_fallback'),
            'enable_mbasic_fallback' => $request->boolean('enable_mbasic_fallback'),
            'prefer_hd' => $request->boolean('prefer_hd'),
            'require_api_key' => $request->boolean('require_api_key'),
            'rate_limit_per_minute' => (int) $validated['rate_limit_per_minute'],
            'cookie' => $cookie,
            'user_agent' => isset($validated['user_agent']) && trim($validated['user_agent']) !== ''
                ? trim($validated['user_agent'])
                : null,
            'allowed_hosts' => $allowedHosts,
        ]);

        AuthAuditLog::record('facebook_settings_updated', Auth::id(), Auth::id(), $request);

        return redirect()->to(route('admin.dashboard').'#facebook')->with('status', 'Facebook Video & Reels API settings saved.');
    }

    public function resetFacebookSettings(): RedirectResponse
    {
        $defaults = (require config_path('terabox.php'))['facebook'] ?? [];
        $this->settings->saveFacebookSettings($defaults);

        return redirect()->to(route('admin.dashboard').'#facebook')->with('status', 'Facebook API settings reset to defaults.');
    }

    public function testFacebookUrl(Request $request, MediaExtractorService $extractor): RedirectResponse
    {
        $validated = $request->validate([
            'fb_test_url' => ['required', 'string', 'max:2048'],
        ]);

        try {
            $res = $extractor->resolveFacebook($validated['fb_test_url']);
            $qCount = count($res['video_qualities'] ?? []);
            $type = $res['content_type'] ?? 'video';
            $strategy = $res['strategy'] ?? 'unknown';

            return redirect()->to(route('admin.dashboard').'#facebook')
                ->with('status', "Facebook test succeeded ({$type} via {$strategy}): found {$qCount} stream(s) for '{$res['metadata']['title']}'.");
        } catch (\Throwable $e) {
            return redirect()->to(route('admin.dashboard').'#facebook')
                ->with('error', 'Facebook test failed: '.$e->getMessage());
        }
    }

    public function saveXhamsterSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'rate_limit_per_minute' => ['required', 'integer', 'min:1', 'max:10000'],
            'cookie' => ['nullable', 'string', 'max:4096'],
            'user_agent' => ['nullable', 'string', 'max:512'],
            'allowed_hosts' => ['nullable', 'string', 'max:4096'],
            'mirror_origins' => ['nullable', 'string', 'max:4096'],
        ]);

        $current = $this->settings->getXhamsterSettings();

        $cookie = $current['cookie'] ?? null;
        if ($request->boolean('clear_cookie')) {
            $cookie = null;
        } elseif (isset($validated['cookie']) && trim($validated['cookie']) !== '') {
            $cookie = trim($validated['cookie']);
        }

        $hostsRaw = preg_split('/[\s,]+/', trim((string) ($validated['allowed_hosts'] ?? ''))) ?: [];
        $allowedHosts = [];
        foreach ($hostsRaw as $entry) {
            $host = $this->extractHostname($entry);
            if ($host !== '' && ! in_array($host, $allowedHosts, true)) {
                $allowedHosts[] = $host;
            }
        }
        if ($allowedHosts === []) {
            $allowedHosts = $current['allowed_hosts'];
        }

        $mirrorsRaw = preg_split('/[\r\n,]+/', trim((string) ($validated['mirror_origins'] ?? ''))) ?: [];
        $mirrorOrigins = [];
        foreach ($mirrorsRaw as $entry) {
            $trimmed = rtrim(trim($entry), '/');
            if ($trimmed !== '' && preg_match('#^https?://#i', $trimmed) && ! in_array($trimmed, $mirrorOrigins, true)) {
                $mirrorOrigins[] = $trimmed;
            }
        }
        if ($mirrorOrigins === []) {
            $mirrorOrigins = $current['mirror_origins'];
        }

        $this->settings->saveXhamsterSettings([
            'enabled' => $request->boolean('enabled'),
            'enable_hls' => $request->boolean('enable_hls'),
            'enable_embed_fallback' => $request->boolean('enable_embed_fallback'),
            'enable_mirror_fallback' => $request->boolean('enable_mirror_fallback'),
            'prefer_hd' => $request->boolean('prefer_hd'),
            'require_api_key' => $request->boolean('require_api_key'),
            'rate_limit_per_minute' => (int) $validated['rate_limit_per_minute'],
            'cookie' => $cookie,
            'user_agent' => isset($validated['user_agent']) && trim($validated['user_agent']) !== ''
                ? trim($validated['user_agent'])
                : null,
            'allowed_hosts' => $allowedHosts,
            'mirror_origins' => $mirrorOrigins,
        ]);

        AuthAuditLog::record('xhamster_settings_updated', Auth::id(), Auth::id(), $request);

        return redirect()->to(route('admin.dashboard').'#xhamster')->with('status', 'xHamster Hybrid Downloader API settings saved.');
    }

    public function resetXhamsterSettings(): RedirectResponse
    {
        $defaults = (require config_path('terabox.php'))['xhamster'] ?? [];
        $this->settings->saveXhamsterSettings($defaults);

        return redirect()->to(route('admin.dashboard').'#xhamster')->with('status', 'xHamster API settings reset to defaults.');
    }

    public function testXhamsterUrl(Request $request, MediaExtractorService $extractor): RedirectResponse
    {
        $validated = $request->validate([
            'xh_test_url' => ['required', 'string', 'max:2048'],
        ]);

        try {
            $res = $extractor->resolveXhamster($validated['xh_test_url']);
            $qCount = count($res['video_qualities'] ?? []);
            $type = $res['content_type'] ?? 'video';
            $strategy = $res['strategy'] ?? 'unknown';

            return redirect()->to(route('admin.dashboard').'#xhamster')
                ->with('status', "xHamster test succeeded ({$type} via {$strategy}): found {$qCount} stream(s) for '{$res['metadata']['title']}'.");
        } catch (\Throwable $e) {
            return redirect()->to(route('admin.dashboard').'#xhamster')
                ->with('error', 'xHamster test failed: '.$e->getMessage());
        }
    }
    public function clearDiagnosticsLog(Request $request): RedirectResponse
    {
        $logPath = storage_path('logs/laravel.log');
        if (is_file($logPath)) {
            @file_put_contents($logPath, '');
        }

        AuthAuditLog::record('diagnostics_log_cleared', Auth::id(), Auth::id(), $request);

        return redirect()->to(route('admin.dashboard').'#diagnostics')->with('status', 'Diagnostics log cleared.');
    }

    /**
     * Read and redact the latest diagnostic entries from storage/logs/laravel.log.
     *
     * @return array{
     *     path: string,
     *     exists: bool,
     *     size_bytes: int,
     *     updated_at: ?string,
     *     entries: list<array{timestamp: string, level: string, message: string}>
     * }
     */
    private function readDiagnosticsLog(int $maxEntries = 50): array
    {
        $logPath = storage_path('logs/laravel.log');
        if (! is_file($logPath) || ! is_readable($logPath)) {
            return [
                'path' => $logPath,
                'exists' => false,
                'size_bytes' => 0,
                'updated_at' => null,
                'entries' => [],
            ];
        }

        $size = (int) (filesize($logPath) ?: 0);
        $updated = filemtime($logPath);
        $readBytes = min($size, 262144);
        $raw = '';
        if ($readBytes > 0) {
            $fh = @fopen($logPath, 'rb');
            if ($fh !== false) {
                fseek($fh, -$readBytes, SEEK_END);
                $raw = (string) fread($fh, $readBytes);
                fclose($fh);
            }
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $entries = [];
        foreach (array_reverse($lines) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (! preg_match('/^\[([^\]]+)\]\s+[A-Za-z0-9_.-]+\.(WARNING|ERROR|CRITICAL|ALERT|EMERGENCY|INFO|NOTICE):\s+(.*)$/', $line, $m)) {
                continue;
            }
            $level = strtoupper($m[2]);
            $message = $this->redactLogSecrets($m[3]);
            $isRelevant = in_array($level, ['WARNING', 'ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'], true)
                || stripos($message, 'TeraBox') !== false
                || stripos($message, 'xHamster') !== false
                || stripos($message, 'relay') !== false;
            if (! $isRelevant) {
                continue;
            }

            $entries[] = [
                'timestamp' => $m[1],
                'level' => $level,
                'message' => mb_substr($message, 0, 1200),
            ];

            if (count($entries) >= $maxEntries) {
                break;
            }
        }

        return [
            'path' => $logPath,
            'exists' => true,
            'size_bytes' => $size,
            'updated_at' => $updated !== false ? date('Y-m-d H:i:s', $updated) : null,
            'entries' => $entries,
        ];
    }

    private function redactLogSecrets(string $text): string
    {
        $patterns = [
            '/(ndus=)[^;\s"\',}]+/i' => '$1****',
            '/(ndut_fmt=)[^;\s"\',}]+/i' => '$1****',
            '/(X-Relay-Secret[\'"]?\s*[:=]\s*[\'"]?)[^\s"\',}]+/i' => '$1****',
            '/(Bearer\s+)[A-Za-z0-9._-]+/i' => '$1****',
        ];

        return (string) (preg_replace(array_keys($patterns), array_values($patterns), $text) ?? $text);
    }

    private function maskCookie(string $cookie): string
    {
        if (preg_match('/ndus=([^;\s]+)/i', $cookie, $matches)) {
            $token = $matches[1];

            return strlen($token) <= 8
                ? 'ndus=****'
                : 'ndus='.substr($token, 0, 4).'...'.substr($token, -4);
        }

        return strlen($cookie) <= 8
            ? '****'
            : substr($cookie, 0, 4).'...'.substr($cookie, -4);
    }

    private function extractHostname(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return '';
        }

        if (! preg_match('#^https?://#i', $trimmed)) {
            $trimmed = 'https://'.$trimmed;
        }

        $host = parse_url($trimmed, PHP_URL_HOST);

        return is_string($host) ? strtolower(trim($host)) : '';
    }
}
