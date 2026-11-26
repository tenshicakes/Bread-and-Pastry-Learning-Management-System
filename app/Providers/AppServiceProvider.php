<?php

namespace App\Providers;

use App\Models\Account;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Portal Access Gates
        Gate::define('access-student-portal', fn (Account $account) => $account->role === 'student');
        Gate::define('access-teacher-portal', fn (Account $account) => $account->role === 'teacher');
        Gate::define('access-admin-portal', fn (Account $account) => in_array($account->role, ['admin', 'superadmin'], true));
        Gate::define('access-superadmin-portal', fn (Account $account) => $account->role === 'superadmin');

        // Shared Admin & Superadmin Capabilities
        Gate::define('manage-enrollments', fn (Account $account) => in_array($account->role, ['admin', 'superadmin'], true));
        Gate::define('manage-users', fn (Account $account) => in_array($account->role, ['admin', 'superadmin'], true));
        Gate::define('manage-backups', fn (Account $account) => in_array($account->role, ['admin', 'superadmin'], true));
        Gate::define('view-system-logs', fn (Account $account) => in_array($account->role, ['admin', 'superadmin'], true));

        // Superadmin-Exclusive Capabilities
        Gate::define('view-error-logs', fn (Account $account) => $account->role === 'superadmin');
        Gate::define('reset-user-2fa', fn (Account $account) => $account->role === 'superadmin');
        Gate::define('manage-system-settings', fn (Account $account) => $account->role === 'superadmin');
    }
}