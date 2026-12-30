<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Http\Controllers;

use App\Models\AuthAuditLog;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectAuthenticatedUser(Auth::user());
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:191'],
            'password' => ['required', 'string', 'max:256'],
        ]);

        $email = strtolower(trim($credentials['email']));

        if (! Auth::attempt(['email' => $email, 'password' => $credentials['password']], $request->boolean('remember'))) {
            AuthAuditLog::record('login_failed', null, null, $request, ['email' => $email]);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Invalid email or password.']);
        }

        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user();
        if ($user->isAdmin()) {
            $request->session()->put('terabox_admin_authenticated', true);
        }
        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        AuthAuditLog::record('login_success', $user->id, $user->id, $request);

        return $this->redirectAuthenticatedUser($user);
    }

    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectAuthenticatedUser(Auth::user());
        }

        return view('auth.register', [
            'requireApproval' => (bool) config('terabox.require_user_approval', true),
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:191', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $requireApproval = (bool) config('terabox.require_user_approval', true);
        $status = $requireApproval ? User::STATUS_PENDING : User::STATUS_ACTIVE;

        $user = User::query()->create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'role' => User::ROLE_USER,
            'status' => $status,
            'approved_at' => $requireApproval ? null : now(),
        ]);

        AuthAuditLog::record('user_registered', $user->id, $user->id, $request, ['status' => $status]);

        Auth::login($user);
        $request->session()->regenerate();

        return $this->redirectAuthenticatedUser($user);
    }

    public function pending(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user === null) {
            return redirect()->route('auth.login');
        }

        if ($user->isActive()) {
            return $this->redirectAuthenticatedUser($user);
        }

        return view('auth.pending', ['user' => $user]);
    }

    public function showForgotPassword(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectAuthenticatedUser(Auth::user());
        }

        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:191'],
        ]);

        $email = strtolower(trim($validated['email']));

        try {
            $status = PasswordBroker::sendResetLink(['email' => $email]);
        } catch (\Throwable $e) {
            Log::warning('Password reset email failed to send', ['error' => $e->getMessage()]);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email delivery is not configured on this server yet. Please contact the administrator to configure SMTP or reset your password.']);
        }

        AuthAuditLog::record('password_reset_requested', null, null, $request, ['email' => $email]);

        if ($status === PasswordBroker::RESET_THROTTLED) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Please wait a minute before requesting another reset link.']);
        }

        // Always return a generic success message to prevent email enumeration.
        return back()->with('status', 'If an account exists for that email address, we have sent a password reset link. Please check your inbox and spam folder.');
    }

    public function showResetPassword(Request $request, string $token): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectAuthenticatedUser(Auth::user());
        }

        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:191'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $email = strtolower(trim($validated['email']));

        $status = PasswordBroker::reset(
            [
                'email' => $email,
                'password' => $validated['password'],
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $validated['token'],
            ],
            function (User $user, string $password) use ($request): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
                AuthAuditLog::record('password_reset_completed', $user->id, $user->id, $request);
            }
        );

        if ($status !== PasswordBroker::PASSWORD_RESET) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __($status)]);
        }

        return redirect()->route('auth.login')->with('status', 'Your password has been reset successfully. You can now sign in with your new password.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $userId = Auth::id();
        AuthAuditLog::record('logout', $userId, $userId, $request);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Signed out safely.');
    }

    private function redirectAuthenticatedUser(?User $user): RedirectResponse
    {
        if ($user === null) {
            return redirect()->route('auth.login');
        }

        if ($user->isAdmin()) {
            return redirect()->intended(route('admin.dashboard'));
        }

        if (! $user->isActive()) {
            return redirect()->route('auth.pending');
        }

        return redirect()->intended(route('portal.index'));
    }
}
