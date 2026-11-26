<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AccessLog;
use App\Models\Account;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorChallengeController extends Controller
{
    public function create(Request $request)
    {
        if (! $request->session()->has('2fa:account_id')) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $accountId = $request->session()->get('2fa:account_id');
        if (! $accountId) {
            return redirect()->route('login');
        }

        $account = Account::findOrFail($accountId);
        $google2fa = new Google2FA();

        if (! $google2fa->verifyKey($account->google2fa_secret, $request->input('code'))) {
            throw ValidationException::withMessages([
                'code' => 'The 6-digit Microsoft Authenticator code is invalid or expired.',
            ]);
        }

        $remember = $request->session()->pull('2fa:remember', false);
        $request->session()->forget('2fa:account_id');

        Auth::login($account, $remember);
        $request->session()->regenerate();

        AccessLog::create([
            'account_id' => $account->account_id,
            'role' => $account->role,
            'event' => 'login_2fa',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->intended(route($account->dashboardRoute()));
    }
}