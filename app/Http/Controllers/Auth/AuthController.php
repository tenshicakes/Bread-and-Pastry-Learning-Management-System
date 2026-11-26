<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AccessLog;
use App\Models\Account;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;
    private const LOCKOUT_SECONDS = 30;

    public function showLogin(Request $request): View
    {
        $lockoutRemaining = $this->getLockoutRemainingSeconds($request, 'login');
        $attemptsUsed = (int) Cache::get($this->attemptsCacheKey($request, 'login'), 0);

        return view('auth.login', compact('lockoutRemaining', 'attemptsUsed'));
    }

    public function login(Request $request)
    {
        // 1. Enforce active 30-second login lockout (persists across tab refresh/close)
        $remaining = $this->getLockoutRemainingSeconds($request, 'login');
        if ($remaining > 0) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'message' => "Too many failed login attempts. Please wait {$remaining} seconds before trying again.",
                    'locked' => true,
                    'lockout_remaining' => $remaining,
                ], 429);
            }

            return back()
                ->withErrors(['login' => "Too many failed login attempts. Please wait {$remaining} seconds."])
                ->onlyInput('login');
        }

        // 2. Validate credentials
        $validator = Validator::make($request->all(), [
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'message' => $validator->errors()->first(),
                    'errors' => $validator->errors()->toArray(),
                ], 422);
            }

            return back()->withErrors($validator)->onlyInput('login');
        }

        $credentials = $validator->validated();
        $loginField = filter_var($credentials['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $remember = $request->boolean('remember');

        $account = Account::where($loginField, $credentials['login'])->first();

        // 3. Handle invalid credentials -> log failure & increment attempt counter
        if (! $account || ! Hash::check($credentials['password'], $account->password)) {
            AccessLog::create([
                'account_id' => $account?->account_id,
                'email_attempted' => $credentials['login'],
                'event' => 'login_failed',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            $attempts = (int) Cache::get($this->attemptsCacheKey($request, 'login'), 0) + 1;

            if ($attempts >= self::MAX_ATTEMPTS) {
                $unlockAt = now()->addSeconds(self::LOCKOUT_SECONDS)->timestamp;
                Cache::put($this->lockoutCacheKey($request, 'login'), $unlockAt, self::LOCKOUT_SECONDS);
                Cache::forget($this->attemptsCacheKey($request, 'login'));

                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'message' => '5 failed login attempts reached. Sign-in is locked for 30 seconds.',
                        'locked' => true,
                        'lockout_remaining' => self::LOCKOUT_SECONDS,
                        'attempts_used' => self::MAX_ATTEMPTS,
                        'errors' => [
                            'login' => ['Invalid email/username or password. Login locked for 30 seconds.'],
                        ],
                    ], 429);
                }

                return back()
                    ->withErrors(['login' => '5 failed login attempts reached. Sign-in is locked for 30 seconds.'])
                    ->onlyInput('login');
            }

            Cache::put($this->attemptsCacheKey($request, 'login'), $attempts, now()->addMinutes(15));
            $attemptsLeft = self::MAX_ATTEMPTS - $attempts;

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'message' => "Invalid email/username or password. ({$attemptsLeft} attempt(s) remaining before 30s lockout)",
                    'locked' => false,
                    'attempts_used' => $attempts,
                    'attempts_remaining' => $attemptsLeft,
                    'errors' => [
                        'login' => ["Invalid email/username or password. ({$attemptsLeft} attempt(s) remaining)"],
                    ],
                ], 422);
            }

            return back()
                ->withErrors(['login' => "Invalid email/username or password. ({$attemptsLeft} attempt(s) remaining)"])
                ->onlyInput('login');
        }

        // 4. Valid credentials -> clear login lockout counters
        Cache::forget($this->attemptsCacheKey($request, 'login'));
        Cache::forget($this->lockoutCacheKey($request, 'login'));

        // If Microsoft Authenticator 2FA is enabled, hold pending login in session
        if ($account->two_factor_enabled && $account->google2fa_secret) {
            $request->session()->put('2fa:account_id', $account->account_id);
            $request->session()->put('2fa:remember', $remember);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'message' => 'Credentials verified. Redirecting to 2FA verification...',
                    'redirect_url' => route('2fa.challenge'),
                ]);
            }

            return redirect()->route('2fa.challenge');
        }

        Auth::login($account, $remember);
        $request->session()->regenerate();

        AccessLog::create([
            'account_id' => $account->account_id,
            'email_attempted' => $account->email,
            'event' => 'login_success',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Welcome back! Redirecting...',
                'redirect_url' => $this->dashboardUrlFor($account),
            ]);
        }

        return $this->redirectByRole($account);
    }

    public function showRegister(Request $request): View
    {
        $captchaQuestion = $this->generateRegisterCaptcha($request);
        $lockoutRemaining = $this->getLockoutRemainingSeconds($request, 'register');
        $attemptsUsed = (int) Cache::get($this->attemptsCacheKey($request, 'register'), 0);

        return view('auth.register', compact('captchaQuestion', 'lockoutRemaining', 'attemptsUsed'));
    }

    public function refreshCaptcha(Request $request): JsonResponse
    {
        $captchaQuestion = $this->generateRegisterCaptcha($request);

        return response()->json([
            'captcha_question' => $captchaQuestion,
        ]);
    }

    public function register(Request $request)
    {
        $remaining = $this->getLockoutRemainingSeconds($request, 'register');
        if ($remaining > 0) {
            $newQuestion = $this->generateRegisterCaptcha($request);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'message' => "Too many failed sign-up attempts. Please wait {$remaining} seconds before trying again.",
                    'locked' => true,
                    'lockout_remaining' => $remaining,
                    'captcha_question' => $newQuestion,
                ], 429);
            }

            return back()
                ->withErrors(['captcha_answer' => "Too many failed sign-up attempts. Please wait {$remaining} seconds."])
                ->withInput($request->except(['password', 'password_confirmation', 'captcha_answer']));
        }

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'alpha_dash', 'min:4', 'max:50', 'unique:accounts,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:accounts,email'],
            'role' => ['required', 'in:student,teacher'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'captcha_answer' => ['required', 'integer'],
        ], [
            'captcha_answer.required' => 'Please solve the math security verification.',
            'captcha_answer.integer' => 'Please enter a valid number for the math verification.',
        ]);

        $expectedAnswer = $request->session()->get('register_captcha_answer');
        $submittedAnswer = $request->input('captcha_answer');

        $validator->after(function ($v) use ($expectedAnswer, $submittedAnswer) {
            if ($expectedAnswer === null || (string) $submittedAnswer === '' || (int) $submittedAnswer !== (int) $expectedAnswer) {
                $v->errors()->add('captcha_answer', 'Incorrect math verification answer. A new question has been generated.');
            }
        });

        if ($validator->fails()) {
            $newQuestion = $this->generateRegisterCaptcha($request);
            $attempts = (int) Cache::get($this->attemptsCacheKey($request, 'register'), 0) + 1;

            if ($attempts >= self::MAX_ATTEMPTS) {
                $unlockAt = now()->addSeconds(self::LOCKOUT_SECONDS)->timestamp;
                Cache::put($this->lockoutCacheKey($request, 'register'), $unlockAt, self::LOCKOUT_SECONDS);
                Cache::forget($this->attemptsCacheKey($request, 'register'));

                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'message' => '5 failed sign-up attempts reached. Registration is locked for 30 seconds.',
                        'locked' => true,
                        'lockout_remaining' => self::LOCKOUT_SECONDS,
                        'attempts_used' => self::MAX_ATTEMPTS,
                        'captcha_question' => $newQuestion,
                        'errors' => $validator->errors()->toArray(),
                    ], 429);
                }

                return back()
                    ->withErrors($validator)
                    ->withInput($request->except(['password', 'password_confirmation', 'captcha_answer']));
            }

            Cache::put($this->attemptsCacheKey($request, 'register'), $attempts, now()->addMinutes(15));
            $attemptsLeft = self::MAX_ATTEMPTS - $attempts;

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'message' => $validator->errors()->first(),
                    'locked' => false,
                    'attempts_used' => $attempts,
                    'attempts_remaining' => $attemptsLeft,
                    'captcha_question' => $newQuestion,
                    'errors' => $validator->errors()->toArray(),
                ], 422);
            }

            return back()
                ->withErrors($validator)
                ->withInput($request->except(['password', 'password_confirmation', 'captcha_answer']));
        }

        Cache::forget($this->attemptsCacheKey($request, 'register'));
        Cache::forget($this->lockoutCacheKey($request, 'register'));
        $request->session()->forget(['register_captcha_answer', 'register_captcha_question']);

        $validated = $validator->validated();

        $account = Account::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
        ]);

        Auth::login($account);
        $request->session()->regenerate();

        AccessLog::create([
            'account_id' => $account->account_id,
            'email_attempted' => $account->email,
            'event' => 'register_success',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Account created successfully! Redirecting...',
                'redirect_url' => $this->dashboardUrlFor($account),
            ]);
        }

        return $this->redirectByRole($account);
    }

    public function logout(Request $request): RedirectResponse
    {
        $account = Auth::user();

        if ($account) {
            AccessLog::create([
                'account_id' => $account->account_id,
                'email_attempted' => $account->email,
                'event' => 'logout',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function redirectByRole(Account $account): RedirectResponse
    {
        return redirect()->to($this->dashboardUrlFor($account));
    }

    protected function dashboardUrlFor(Account $account): string
    {
        return match ($account->role) {
            'superadmin' => route('superadmin.dashboard'),
            'admin' => route('admin.dashboard'),
            'teacher' => route('teacher.dashboard'),
            default => route('student.dashboard'),
        };
    }

    protected function generateRegisterCaptcha(Request $request): string
    {
        $num1 = random_int(1, 20);
        $num2 = random_int(1, 20);
        $question = "{$num1} + {$num2}";

        $request->session()->put('register_captcha_answer', $num1 + $num2);
        $request->session()->put('register_captcha_question', $question);

        return $question;
    }

    protected function getLockoutRemainingSeconds(Request $request, string $scope): int
    {
        $unlockAt = (int) Cache::get($this->lockoutCacheKey($request, $scope), 0);
        if ($unlockAt <= now()->timestamp) {
            return 0;
        }

        return $unlockAt - now()->timestamp;
    }

    protected function attemptsCacheKey(Request $request, string $scope): string
    {
        return "{$scope}_failed_attempts:" . sha1((string) $request->ip());
    }

    protected function lockoutCacheKey(Request $request, string $scope): string
    {
        return "{$scope}_lockout_until:" . sha1((string) $request->ip());
    }
}