<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Http\Controllers;

use App\Models\ApiApp;
use App\Models\ApiToken;
use App\Models\AuthAuditLog;
use App\Models\MediaActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class DeveloperPortalController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $apps = $user->apiApps()
            ->with(['tokens' => static fn ($q) => $q->latest()])
            ->latest()
            ->get();

        $activities = MediaActivity::query()
            ->where('user_id', $user->id)
            ->latest('updated_at')
            ->limit(100)
            ->get();

        $auditLogs = AuthAuditLog::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->limit(25)
            ->get();

        $stats = [
            'total_apps' => $apps->count(),
            'approved_apps' => $apps->where('status', ApiApp::STATUS_APPROVED)->count(),
            'active_tokens' => $apps->sum(static fn (ApiApp $a): int => $a->tokens->filter(static fn (ApiToken $t): bool => $t->isActive())->count()),
            'requests_today' => (int) $apps->sum('requests_today'),
            'total_requests' => (int) $apps->sum('total_requests'),
            'downloaded_count' => $activities->where('action_type', MediaActivity::ACTION_DOWNLOADED)->count(),
            'played_count' => $activities->where('action_type', MediaActivity::ACTION_PLAYED)->count(),
            'resolved_count' => $activities->where('action_type', MediaActivity::ACTION_RESOLVED)->count(),
        ];

        return view('portal.index', [
            'user' => $user,
            'apps' => $apps,
            'activities' => $activities,
            'auditLogs' => $auditLogs,
            'stats' => $stats,
            'availableScopes' => ApiApp::AVAILABLE_SCOPES,
            'requireAppApproval' => (bool) config('terabox.require_app_approval', true),
            'apiKeyRequired' => (bool) config('terabox.require_api_key', false),
        ]);
    }

    public function createApp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'scopes' => ['required', 'array', 'min:1'],
            'scopes.*' => [Rule::in(ApiApp::AVAILABLE_SCOPES)],
            'allowed_ips' => ['nullable', 'string', 'max:1000'],
            'allowed_origins' => ['nullable', 'string', 'max:1000'],
        ]);

        $allowedIps = $this->parseListInput($validated['allowed_ips'] ?? '');
        foreach ($allowedIps as $ip) {
            if (! filter_var(explode('/', $ip, 2)[0], FILTER_VALIDATE_IP)) {
                return back()->withInput()->withErrors(['allowed_ips' => "Invalid IP/CIDR entry: {$ip}"]);
            }
        }

        $allowedOrigins = $this->parseListInput($validated['allowed_origins'] ?? '');
        $requireApproval = (bool) config('terabox.require_app_approval', true);
        $user = $request->user();

        $app = ApiApp::query()->create([
            'user_id' => $user->id,
            'name' => trim($validated['name']),
            'slug' => Str::slug($validated['name']).'-'.Str::lower(Str::random(6)),
            'description' => isset($validated['description']) ? trim((string) $validated['description']) : null,
            'status' => $requireApproval ? ApiApp::STATUS_PENDING : ApiApp::STATUS_APPROVED,
            'scopes' => array_values(array_unique($validated['scopes'])),
            'allowed_ips' => $allowedIps === [] ? null : $allowedIps,
            'allowed_origins' => $allowedOrigins === [] ? null : $allowedOrigins,
            'rate_limit_per_minute' => max(1, (int) config('terabox.default_app_rate_limit', 60)),
            'daily_quota' => max(0, (int) config('terabox.default_app_daily_quota', 1000)),
            'approved_at' => $requireApproval ? null : now(),
        ]);

        AuthAuditLog::record('app_created', $user->id, $user->id, $request, [
            'app_id' => $app->id,
            'status' => $app->status,
        ]);

        $msg = $requireApproval
            ? "App '{$app->name}' created and submitted for admin approval."
            : "App '{$app->name}' created and active.";

        return redirect()->route('portal.index')->with('status', $msg);
    }

    public function updateApp(Request $request, ApiApp $app): RedirectResponse
    {
        abort_if($app->user_id !== $request->user()->id, 403);

        $validated = $request->validate([
            'description' => ['nullable', 'string', 'max:500'],
            'allowed_ips' => ['nullable', 'string', 'max:1000'],
            'allowed_origins' => ['nullable', 'string', 'max:1000'],
        ]);

        $allowedIps = $this->parseListInput($validated['allowed_ips'] ?? '');
        foreach ($allowedIps as $ip) {
            if (! filter_var(explode('/', $ip, 2)[0], FILTER_VALIDATE_IP)) {
                return back()->withErrors(['allowed_ips' => "Invalid IP/CIDR entry: {$ip}"]);
            }
        }

        $allowedOrigins = $this->parseListInput($validated['allowed_origins'] ?? '');

        $app->update([
            'description' => isset($validated['description']) ? trim((string) $validated['description']) : null,
            'allowed_ips' => $allowedIps === [] ? null : $allowedIps,
            'allowed_origins' => $allowedOrigins === [] ? null : $allowedOrigins,
        ]);

        AuthAuditLog::record('app_updated', $request->user()->id, $request->user()->id, $request, [
            'app_id' => $app->id,
        ]);

        return redirect()->route('portal.index')->with('status', "Updated app '{$app->name}'.");
    }

    public function deleteApp(Request $request, ApiApp $app): RedirectResponse
    {
        abort_if($app->user_id !== $request->user()->id, 403);

        $appName = $app->name;
        $appId = $app->id;
        $app->delete();

        AuthAuditLog::record('app_deleted', $request->user()->id, $request->user()->id, $request, [
            'app_id' => $appId,
            'name' => $appName,
        ]);

        return redirect()->route('portal.index')->with('status', "App '{$appName}' deleted.");
    }

    public function createToken(Request $request, ApiApp $app): RedirectResponse
    {
        abort_if($app->user_id !== $request->user()->id, 403);

        if (! $app->isApproved()) {
            return redirect()->route('portal.index')
                ->with('error', "App '{$app->name}' must be approved by an admin before generating API tokens.");
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'scopes' => ['nullable', 'array'],
            'scopes.*' => [Rule::in(ApiApp::AVAILABLE_SCOPES)],
            'expires_in_days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        $requestedScopes = ! empty($validated['scopes'])
            ? array_values(array_intersect($validated['scopes'], $app->scopes ?? []))
            : $app->scopes;

        $rawToken = ApiToken::generateRawToken();

        $token = $app->tokens()->create([
            'name' => trim($validated['name']),
            'key_prefix' => ApiToken::extractPrefix($rawToken),
            'key_hash' => ApiToken::hashToken($rawToken),
            'scopes' => $requestedScopes,
            'expires_at' => ! empty($validated['expires_in_days'])
                ? now()->addDays((int) $validated['expires_in_days'])
                : null,
        ]);

        AuthAuditLog::record('token_created', $request->user()->id, $request->user()->id, $request, [
            'app_id' => $app->id,
            'token_id' => $token->id,
            'prefix' => $token->key_prefix,
        ]);

        return redirect()->route('portal.index')
            ->with('status', "Created token '{$token->name}' for {$app->name}. Copy it now — it will not be shown again.")
            ->with('new_raw_token', $rawToken);
    }

    public function rotateToken(Request $request, ApiApp $app, ApiToken $token): RedirectResponse
    {
        abort_if($app->user_id !== $request->user()->id || $token->api_app_id !== $app->id, 403);

        if (! $app->isApproved()) {
            return redirect()->route('portal.index')->with('error', 'App must be approved to rotate tokens.');
        }

        $token->update(['revoked_at' => now()]);

        $rawToken = ApiToken::generateRawToken();
        $replacement = $app->tokens()->create([
            'name' => $token->name,
            'key_prefix' => ApiToken::extractPrefix($rawToken),
            'key_hash' => ApiToken::hashToken($rawToken),
            'scopes' => $token->scopes,
            'expires_at' => $token->expires_at,
        ]);

        AuthAuditLog::record('token_rotated', $request->user()->id, $request->user()->id, $request, [
            'app_id' => $app->id,
            'old_token_id' => $token->id,
            'new_token_id' => $replacement->id,
        ]);

        return redirect()->route('portal.index')
            ->with('status', "Rotated token '{$replacement->name}'. Copy the new token now.")
            ->with('new_raw_token', $rawToken);
    }

    public function revokeToken(Request $request, ApiApp $app, ApiToken $token): RedirectResponse
    {
        abort_if($app->user_id !== $request->user()->id || $token->api_app_id !== $app->id, 403);

        $token->update(['revoked_at' => now()]);

        AuthAuditLog::record('token_revoked', $request->user()->id, $request->user()->id, $request, [
            'app_id' => $app->id,
            'token_id' => $token->id,
        ]);

        return redirect()->route('portal.index')->with('status', "Revoked token '{$token->name}'.");
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => [
                'required',
                'string',
                'email',
                'max:191',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ]);

        $user->update([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
        ]);

        AuthAuditLog::record('profile_updated', $user->id, $user->id, $request);

        return redirect()->to(route('portal.index').'#profile')->with('status', 'Account profile updated successfully.');
    }

    public function deleteHistory(Request $request, MediaActivity $activity): RedirectResponse
    {
        abort_if($activity->user_id !== $request->user()->id, 403);

        $activity->delete();

        return redirect()->to(route('portal.index').'#history')->with('status', 'Removed item from your history.');
    }

    public function clearHistory(Request $request): RedirectResponse
    {
        $user = $request->user();
        $deleted = MediaActivity::query()->where('user_id', $user->id)->delete();

        AuthAuditLog::record('history_cleared', $user->id, $user->id, $request, ['deleted' => $deleted]);

        return redirect()->to(route('portal.index').'#history')->with('status', 'Your download and play history has been cleared.');
    }

    public function changePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $user = $request->user();
        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        $request->session()->regenerate();
        AuthAuditLog::record('password_changed', $user->id, $user->id, $request);

        return redirect()->route('portal.index')->with('status', 'Password updated successfully.');
    }

    /**
     * @return list<string>
     */
    private function parseListInput(string $input): array
    {
        $parts = preg_split('/[\s,]+/', trim($input)) ?: [];

        return array_values(array_unique(array_filter(array_map(
            static fn (string $v): string => trim($v),
            $parts
        ))));
    }
}
