<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminAuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Show the administrative sign-in screen.
     */
    public function showLogin()
    {
        if (Auth::check() && Auth::user()->canAccessAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login');
    }

    /**
     * Handle authentication attempt with brute-force rate limiting.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'string', 'email:rfc'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::transliterate(Str::lower($request->input('email')) . '|' . $request->ip());

        // Max 5 attempts per minute
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            AdminAuditLogger::record('auth.login_throttled', 'auth', null, null, [
                'email' => Str::lower((string) $request->input('email')),
                'retry_after' => $seconds,
            ]);

            throw ValidationException::withMessages([
                'email' => trans('auth.throttle', [
                    'seconds' => $seconds,
                    'minutes' => ceil($seconds / 60),
                ]),
            ]);
        }

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            if (!Auth::user()->canAccessAdmin()) {
                $deniedUser = Auth::user();
                AdminAuditLogger::record('auth.login_denied_non_admin', 'user', $deniedUser?->id, null, [
                    'email' => $deniedUser?->email,
                ], $deniedUser);

                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Access denied: your account is not authorized for editorial administration.',
                ]);
            }

            AdminAuditLogger::record('auth.login_success', 'user', Auth::id(), null, [
                'email' => Auth::user()->email,
                'remember' => $remember,
            ]);

            return redirect()->intended(route('admin.dashboard'))->with('success', 'Authenticated successfully as ' . Auth::user()->name);
        }

        // Record failed attempt
        RateLimiter::hit($throttleKey, 60);
        AdminAuditLogger::record('auth.login_failed', 'auth', null, null, [
            'email' => Str::lower((string) $request->input('email')),
        ]);

        return back()->withErrors([
            'email' => 'The provided credentials do not match our administrative records.',
        ])->onlyInput('email');
    }

    /**
     * Terminate the admin session securely.
     */
    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            AdminAuditLogger::record('auth.logout', 'user', $user->id, null, [
                'email' => $user->email,
            ], $user);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', 'Your administrative session has ended securely.');
    }
}
