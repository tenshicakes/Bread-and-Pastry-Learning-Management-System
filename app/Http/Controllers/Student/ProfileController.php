<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Models\TransactionLog;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use PragmaRX\Google2FA\Google2FA;

class ProfileController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $rolePrefix = $user->role;

        return view("{$rolePrefix}.profile.index", compact('user', 'rolePrefix'));
    }

    public function updateInfo(Request $request): JsonResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:60', 'alpha_dash', Rule::unique('accounts', 'username')->ignore($user->account_id, 'account_id')],
            'email' => ['required', 'email', 'max:255', Rule::unique('accounts', 'email')->ignore($user->account_id, 'account_id')],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        if ($request->hasFile('profile_photo')) {
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $user->avatar_path = $request->file('profile_photo')->store('avatars', 'public');
        }

        $user->name = $validated['name'];
        $user->username = $validated['username'];
        $user->email = $validated['email'];
        $user->save();

        TransactionLog::create([
            'account_id' => $user->account_id,
            'role' => $user->role,
            'action' => 'updated',
            'target_model' => 'Account',
            'description' => 'Updated profile details / photo.',
        ]);

        return response()->json([
            'message' => 'Profile information updated.',
            'name' => $user->name,
            'username' => '@' . $user->username,
            'email' => $user->email,
            'photo_url' => $user->avatar_path ? asset('storage/' . $user->avatar_path) : null,
        ]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'message' => 'Your current password does not match.',
            ], 422);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        TransactionLog::create([
            'account_id' => $user->account_id,
            'role' => $user->role,
            'action' => 'updated',
            'target_model' => 'Account',
            'description' => 'Changed account password.',
        ]);

        return response()->json([
            'message' => 'Password updated successfully.',
        ]);
    }

    public function setupTwoFactor(Request $request): JsonResponse
    {
        $user = Auth::user();
        $setting = SystemSetting::current();
        $google2fa = new Google2FA();

        $secret = $google2fa->generateSecretKey();
        $request->session()->put('2fa:pending_secret', $secret);

        $otpAuthUrl = $google2fa->getQRCodeUrl(
            $setting->system_name,
            $user->email,
            $secret
        );

        $renderer = new ImageRenderer(
            new RendererStyle(210),
            new SvgImageBackEnd()
        );
        $writer = new Writer($renderer);
        $qrSvg = $writer->writeString($otpAuthUrl);

        return response()->json([
            'secret' => $secret,
            'qr_svg' => $qrSvg,
        ]);
    }

    public function confirmTwoFactor(Request $request): JsonResponse
    {
        $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $secret = $request->session()->get('2fa:pending_secret');
        if (! $secret) {
            return response()->json([
                'message' => '2FA setup session expired. Click Generate QR Code again.',
            ], 422);
        }

        $google2fa = new Google2FA();
        if (! $google2fa->verifyKey($secret, $request->input('code'))) {
            return response()->json([
                'message' => 'Invalid 6-digit code from Microsoft Authenticator. Try again.',
            ], 422);
        }

        $user = Auth::user();
        $user->update([
            'google2fa_secret' => $secret,
            'two_factor_enabled' => true,
        ]);

        $request->session()->forget('2fa:pending_secret');

        TransactionLog::create([
            'account_id' => $user->account_id,
            'role' => $user->role,
            'action' => 'enabled_2fa',
            'target_model' => 'Account',
            'description' => 'Enabled Microsoft Authenticator 2FA.',
        ]);

        return response()->json([
            'message' => 'Microsoft Authenticator 2FA is now enabled!',
        ]);
    }

    public function disableTwoFactor(): JsonResponse
    {
        $user = Auth::user();
        $user->update([
            'google2fa_secret' => null,
            'two_factor_enabled' => false,
        ]);

        TransactionLog::create([
            'account_id' => $user->account_id,
            'role' => $user->role,
            'action' => 'disabled_2fa',
            'target_model' => 'Account',
            'description' => 'Disabled Microsoft Authenticator 2FA.',
        ]);

        return response()->json([
            'message' => 'Two-Factor Authentication has been disabled.',
        ]);
    }
}