<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AccessLog;
use App\Models\Account;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $loginField = filter_var($request->input('login'), FILTER_VALIDATE_EMAIL)
            ? 'email'
            : 'username';

        $account = Account::where($loginField, $request->input('login'))->first();

        if (! $account || ! Hash::check($request->input('password'), $account->password)) {
            AccessLog::create([
                'account_id' => $account?->account_id,
                'role' => $account?->role,
                'event' => 'failed_login',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            throw ValidationException::withMessages([
                'login' => 'Invalid credentials provided.',
            ]);
        }

        // If Microsoft Authenticator 2FA is enabled, hold pending login in session
        if ($account->two_factor_enabled && $account->google2fa_secret) {
            $request->session()->put('2fa:account_id', $account->account_id);
            $request->session()->put('2fa:remember', $request->boolean('remember'));

            return redirect()->route('2fa.challenge');
        }

        Auth::login($account, $request->boolean('remember'));
        $request->session()->regenerate();

        AccessLog::create([
            'account_id' => $account->account_id,
            'role' => $account->role,
            'event' => 'login',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->intended(route($account->dashboardRoute()));
    }

    public function destroy(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            AccessLog::create([
                'account_id' => Auth::id(),
                'role' => Auth::user()->role,
                'event' => 'logout',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}