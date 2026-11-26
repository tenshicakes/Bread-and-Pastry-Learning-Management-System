<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\TransactionLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    public function index(Request $request)
    {
        $users = $this->queryUsers($request);
        $isSuperadmin = Auth::user()->isSuperadmin();

        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.users._table', compact('users', 'isSuperadmin'))->render(),
                'count' => $users->count(),
            ]);
        }

        $viewName = $isSuperadmin ? 'superadmin.users.index' : 'admin.users.index';

        return view($viewName, compact('users', 'isSuperadmin'));
    }

    public function store(Request $request)
    {
        $allowedRoles = Auth::user()->isSuperadmin()
            ? ['student', 'teacher', 'admin', 'superadmin']
            : ['student', 'teacher'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:60', 'alpha_dash', 'unique:accounts,username'],
            'email' => ['required', 'email', 'max:255', 'unique:accounts,email'],
            'role' => ['required', Rule::in($allowedRoles)],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $account = Account::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
        ]);

        TransactionLog::create([
            'account_id' => Auth::id(),
            'role' => Auth::user()->role,
            'action' => 'created',
            'target_model' => 'Account',
            'description' => "Created {$account->role} account: {$account->name} (@{$account->username})",
        ]);

        $users = $this->queryUsers($request);
        $isSuperadmin = Auth::user()->isSuperadmin();

        return response()->json([
            'message' => "User {$account->name} created.",
            'count' => $users->count(),
            'html' => view('admin.users._table', compact('users', 'isSuperadmin'))->render(),
        ]);
    }

    public function update(Request $request, string $accountId)
    {
        $target = $this->findAccessibleAccount($accountId);
        $isSelf = (string) $target->account_id === (string) Auth::id();

        $allowedRoles = Auth::user()->isSuperadmin()
            ? ['student', 'teacher', 'admin', 'superadmin']
            : ['student', 'teacher'];

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:60', 'alpha_dash', Rule::unique('accounts', 'username')->ignore($target->account_id, 'account_id')],
            'email' => ['required', 'email', 'max:255', Rule::unique('accounts', 'email')->ignore($target->account_id, 'account_id')],
            'password' => ['nullable', 'string', 'min:8'],
        ];

        if (! $isSelf) {
            $rules['role'] = ['required', Rule::in($allowedRoles)];
        }

        $validated = $request->validate($rules);

        if (! $isSelf && $target->isSuperadmin() && $validated['role'] !== 'superadmin') {
            if (Account::where('role', 'superadmin')->count() <= 1) {
                return response()->json([
                    'message' => 'Cannot downgrade the only remaining Superadmin account.',
                ], 422);
            }
        }

        $target->name = $validated['name'];
        $target->username = $validated['username'];
        $target->email = $validated['email'];

        if (! $isSelf) {
            $target->role = $validated['role'];
        }

        if (! empty($validated['password'])) {
            $target->password = Hash::make($validated['password']);
        }

        $target->save();

        TransactionLog::create([
            'account_id' => Auth::id(),
            'role' => Auth::user()->role,
            'action' => 'updated',
            'target_model' => 'Account',
            'description' => "Updated user account: {$target->name} (@{$target->username})",
        ]);

        $users = $this->queryUsers($request);
        $isSuperadmin = Auth::user()->isSuperadmin();

        return response()->json([
            'message' => "User {$target->name} updated.",
            'count' => $users->count(),
            'html' => view('admin.users._table', compact('users', 'isSuperadmin'))->render(),
        ]);
    }

    public function destroy(Request $request, string $accountId)
    {
        $target = $this->findAccessibleAccount($accountId);

        if ((string) $target->account_id === (string) Auth::id()) {
            return response()->json(['message' => 'You cannot delete your own active account.'], 422);
        }

        $deletedName = $target->name;
        $target->delete();

        TransactionLog::create([
            'account_id' => Auth::id(),
            'role' => Auth::user()->role,
            'action' => 'deleted',
            'target_model' => 'Account',
            'description' => "Deleted user account: {$deletedName}",
        ]);

        $users = $this->queryUsers($request);
        $isSuperadmin = Auth::user()->isSuperadmin();

        return response()->json([
            'message' => "User {$deletedName} deleted.",
            'count' => $users->count(),
            'html' => view('admin.users._table', compact('users', 'isSuperadmin'))->render(),
        ]);
    }

    protected function findAccessibleAccount(string $accountId): Account
    {
        $query = Account::where('account_id', $accountId);

        if (! Auth::user()->isSuperadmin()) {
            $query->whereIn('role', ['student', 'teacher']);
        }

        return $query->firstOrFail();
    }

    protected function queryUsers(Request $request)
    {
        $query = Account::query();

        if (! Auth::user()->isSuperadmin()) {
            $query->whereIn('role', ['student', 'teacher']);
        }

        $search = trim((string) $request->query('filter_search', ''));
        if ($search !== '') {
            $term = '%' . $search . '%';
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                  ->orWhere('username', 'like', $term)
                  ->orWhere('email', 'like', $term);
            });
        }

        $role = trim((string) $request->query('filter_role', ''));
        if ($role !== '') {
            $query->where('role', $role);
        }

        return $query->orderByDesc('created_at')->get();
    }
}