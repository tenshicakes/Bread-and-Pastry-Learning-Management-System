<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Admin\UserManagementController as AdminUserManagementController;
use App\Models\Account;
use App\Models\TransactionLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserManagementController extends AdminUserManagementController
{
    public function resetTwoFactor(Request $request, string $accountId): JsonResponse
    {
        $target = Account::findOrFail($accountId);

        $target->update([
            'google2fa_secret' => null,
            'two_factor_enabled' => false,
        ]);

        TransactionLog::create([
            'account_id' => Auth::id(),
            'role' => 'superadmin',
            'action' => 'reset_2fa',
            'target_model' => 'Account',
            'description' => "Superadmin reset 2FA for {$target->name} (@{$target->username})",
        ]);

        $users = $this->queryUsers($request);
        $isSuperadmin = true;

        return response()->json([
            'message' => "2FA has been reset for {$target->name}.",
            'count' => $users->count(),
            'html' => view('admin.users._table', compact('users', 'isSuperadmin'))->render(),
        ]);
    }
}