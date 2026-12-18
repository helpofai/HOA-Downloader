<?php

namespace App\Http\Controllers;

use App\Models\AuthAuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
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
