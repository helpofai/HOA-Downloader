<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuthAuditLog;
use App\Services\SubmittedCookieService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Admin review actions for opt-in user-submitted cookies across all platforms.
 * Always redirects back to the matching tab (#cookies, #facebook, #xhamster, #youtube).
 */
class SubmittedCookieAdminController extends Controller
{
    public function __construct(
        private SubmittedCookieService $submittedCookies,
    ) {}

    public function verify(Request $request, string $id): RedirectResponse
    {
        $result = $this->submittedCookies->verify($id);
        AuthAuditLog::record('submitted_cookie_verified', Auth::id(), Auth::id(), $request);

        return redirect()->to(route('admin.dashboard').'#'.$result['admin_tab'])
            ->with($result['ok'] ? 'status' : 'error', $result['message']);
    }

    public function approve(Request $request, string $id): RedirectResponse
    {
        $result = $this->submittedCookies->approve($id);
        AuthAuditLog::record('submitted_cookie_approved', Auth::id(), Auth::id(), $request);

        return redirect()->to(route('admin.dashboard').'#'.$result['admin_tab'])
            ->with($result['ok'] ? 'status' : 'error', $result['message']);
    }

    public function reject(Request $request, string $id): RedirectResponse
    {
        $tab = $this->submittedCookies->reject($id);
        if ($tab === null) {
            return redirect()->to(route('admin.dashboard').'#cookies')
                ->with('error', 'Submitted cookie entry not found.');
        }

        AuthAuditLog::record('submitted_cookie_rejected', Auth::id(), Auth::id(), $request);

        return redirect()->to(route('admin.dashboard').'#'.$tab)
            ->with('status', 'Marked submitted cookie as rejected.');
    }

    public function delete(Request $request, string $id): RedirectResponse
    {
        $tab = $this->submittedCookies->delete($id);
        if ($tab === null) {
            return redirect()->to(route('admin.dashboard').'#cookies')
                ->with('error', 'Submitted cookie entry not found.');
        }

        AuthAuditLog::record('submitted_cookie_deleted', Auth::id(), Auth::id(), $request);

        return redirect()->to(route('admin.dashboard').'#'.$tab)
            ->with('status', 'Deleted submitted cookie entry.');
    }
}
