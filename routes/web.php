<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\Student;
use App\Http\Controllers\Superadmin;
use App\Http\Controllers\Teacher;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route(Auth::user()->dashboardRoute());
    }

    return redirect()->route('login');
});


// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

    Route::get('/2fa-challenge', [TwoFactorChallengeController::class, 'create'])->name('2fa.challenge');
    Route::post('/2fa-challenge', [TwoFactorChallengeController::class, 'store'])->name('2fa.verify');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
    Route::get('/register/captcha', [AuthController::class, 'refreshCaptcha'])->name('register.captcha');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Student Portal Routes (RBAC: student)
Route::middleware(['auth', 'role:student', 'can:access-student-portal'])
    ->prefix('student')
    ->name('student.')
    ->group(function () {
        Route::get('/dashboard', [Student\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/modules', [Student\ModuleController::class, 'index'])->name('modules.index');
        Route::get('/modules/{moduleId}', [Student\ModuleController::class, 'show'])->name('modules.show');
        Route::post('/outcomes/{loId}/log-view', [Student\ModuleController::class, 'logOutcomeView'])->name('outcomes.logView');
        Route::post('/quizzes/{quizId}/submit', [Student\ModuleController::class, 'submitQuiz'])->name('quizzes.submit');
        Route::get('/performance', [Student\PerformanceController::class, 'index'])->name('performance.index');

        // Profile & 2FA
        Route::get('/profile', [Student\ProfileController::class, 'index'])->name('profile.index');
        Route::post('/profile/info', [Student\ProfileController::class, 'updateInfo'])->name('profile.updateInfo');
        Route::post('/profile/password', [Student\ProfileController::class, 'updatePassword'])->name('profile.updatePassword');
        Route::post('/profile/2fa/setup', [Student\ProfileController::class, 'setupTwoFactor'])->name('profile.2fa.setup');
        Route::post('/profile/2fa/confirm', [Student\ProfileController::class, 'confirmTwoFactor'])->name('profile.2fa.confirm');
        Route::post('/profile/2fa/disable', [Student\ProfileController::class, 'disableTwoFactor'])->name('profile.2fa.disable');
    });

// Teacher Portal Routes (RBAC: teacher)
Route::middleware(['auth', 'role:teacher', 'can:access-teacher-portal'])
    ->prefix('teacher')
    ->name('teacher.')
    ->group(function () {
        Route::get('/dashboard', [Teacher\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/chart-data', [Teacher\DashboardController::class, 'chartData'])->name('dashboard.chartData');
        Route::post('/announcements', [Teacher\DashboardController::class, 'storeAnnouncement'])->name('announcements.store');
        Route::delete('/announcements/{announcementId}', [Teacher\DashboardController::class, 'destroyAnnouncement'])->name('announcements.destroy');

        // Modules & Learning Outcomes
        Route::get('/modules', [Teacher\ModuleController::class, 'index'])->name('modules.index');
        Route::post('/modules', [Teacher\ModuleController::class, 'store'])->name('modules.store');
        Route::get('/modules/{moduleId}', [Teacher\ModuleController::class, 'show'])->name('modules.show');
        Route::put('/modules/{moduleId}', [Teacher\ModuleController::class, 'update'])->name('modules.update');
        Route::delete('/modules/{moduleId}', [Teacher\ModuleController::class, 'destroy'])->name('modules.destroy');

        Route::post('/modules/{moduleId}/outcomes', [Teacher\ModuleController::class, 'storeOutcome'])->name('outcomes.store');
        Route::put('/outcomes/{loId}', [Teacher\ModuleController::class, 'updateOutcome'])->name('outcomes.update');
        Route::delete('/outcomes/{loId}', [Teacher\ModuleController::class, 'destroyOutcome'])->name('outcomes.destroy');

        // Quizzes & Assessments
        Route::get('/quizzes/{quizId}/editor', [Teacher\QuizController::class, 'editor'])->name('quizzes.editor');
        Route::put('/quizzes/{quizId}', [Teacher\QuizController::class, 'updateQuiz'])->name('quizzes.update');
        Route::patch('/quizzes/{quizId}/toggle-lock', [Teacher\QuizController::class, 'toggleLock'])->name('quizzes.toggleLock');
        Route::post('/quizzes/{quizId}/questions', [Teacher\QuizController::class, 'storeQuestion'])->name('quizzes.questions.store');
        Route::put('/questions/{questionId}', [Teacher\QuizController::class, 'updateQuestion'])->name('quizzes.questions.update');
        Route::delete('/questions/{questionId}', [Teacher\QuizController::class, 'destroyQuestion'])->name('quizzes.questions.destroy');

        // Scoreboard & Activities
        Route::get('/scoreboard', [Teacher\ScoreboardController::class, 'index'])->name('scoreboard.index');
        Route::get('/scoreboard/export-pdf', [Teacher\ScoreboardController::class, 'exportPdf'])->name('scoreboard.pdf');
        Route::get('/activities', [Teacher\ActivityController::class, 'index'])->name('activities.index');
        Route::get('/activities/feed', [Teacher\ActivityController::class, 'feed'])->name('activities.feed');

        // Profile & 2FA
        Route::get('/profile', [Teacher\ProfileController::class, 'index'])->name('profile.index');
        Route::post('/profile/info', [Teacher\ProfileController::class, 'updateInfo'])->name('profile.updateInfo');
        Route::post('/profile/password', [Teacher\ProfileController::class, 'updatePassword'])->name('profile.updatePassword');
        Route::post('/profile/2fa/setup', [Teacher\ProfileController::class, 'setupTwoFactor'])->name('profile.2fa.setup');
        Route::post('/profile/2fa/confirm', [Teacher\ProfileController::class, 'confirmTwoFactor'])->name('profile.2fa.confirm');
        Route::post('/profile/2fa/disable', [Teacher\ProfileController::class, 'disableTwoFactor'])->name('profile.2fa.disable');
    });

// Admin Portal Routes (RBAC: admin)
Route::middleware(['auth', 'role:admin', 'can:access-admin-portal'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/chart-data', [Admin\DashboardController::class, 'chartData'])->name('dashboard.chartData');

        // Enrollment
        Route::get('/enrollment', [Admin\EnrollmentController::class, 'index'])->name('enrollment.index');
        Route::post('/enrollment', [Admin\EnrollmentController::class, 'store'])->name('enrollment.store');
        Route::delete('/enrollment/{enrollmentId}', [Admin\EnrollmentController::class, 'destroy'])->name('enrollment.destroy');

        // User Management (Scoped: Students & Teachers only)
        Route::get('/users', [Admin\UserManagementController::class, 'index'])->name('users.index');
        Route::post('/users', [Admin\UserManagementController::class, 'store'])->name('users.store');
        Route::put('/users/{accountId}', [Admin\UserManagementController::class, 'update'])->name('users.update');
        Route::delete('/users/{accountId}', [Admin\UserManagementController::class, 'destroy'])->name('users.destroy');

        // System Backup & Restore
        Route::get('/backups', [Admin\BackupController::class, 'index'])->name('backups.index');
        Route::get('/backups/snapshot', [Admin\BackupController::class, 'downloadSnapshot'])->name('backups.snapshot');
        Route::post('/backups/selected', [Admin\BackupController::class, 'backupSelected'])->name('backups.selected');
        Route::post('/backups/restore-upload', [Admin\BackupController::class, 'restoreUpload'])->name('backups.restoreUpload');
        Route::post('/backups/{backupId}/restore-point', [Admin\BackupController::class, 'restorePoint'])->name('backups.restorePoint');
        Route::get('/backups/{backupId}/download', [Admin\BackupController::class, 'downloadHistoryFile'])->name('backups.download');

        // Access & Transaction Logs
        Route::get('/logs', [Admin\LogController::class, 'index'])->name('logs.index');

        // Profile & 2FA
        Route::get('/profile', [Admin\ProfileController::class, 'index'])->name('profile.index');
        Route::post('/profile/info', [Admin\ProfileController::class, 'updateInfo'])->name('profile.updateInfo');
        Route::post('/profile/password', [Admin\ProfileController::class, 'updatePassword'])->name('profile.updatePassword');
        Route::post('/profile/2fa/setup', [Admin\ProfileController::class, 'setupTwoFactor'])->name('profile.2fa.setup');
        Route::post('/profile/2fa/confirm', [Admin\ProfileController::class, 'confirmTwoFactor'])->name('profile.2fa.confirm');
        Route::post('/profile/2fa/disable', [Admin\ProfileController::class, 'disableTwoFactor'])->name('profile.2fa.disable');
    });

// Superadmin Portal Routes (RBAC: superadmin)
Route::middleware(['auth', 'role:superadmin', 'can:access-superadmin-portal'])
    ->prefix('superadmin')
    ->name('superadmin.')
    ->group(function () {
        Route::get('/dashboard', [Superadmin\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/chart-data', [Superadmin\DashboardController::class, 'chartData'])->name('dashboard.chartData');

        // Enrollment
        Route::get('/enrollment', [Superadmin\EnrollmentController::class, 'index'])->name('enrollment.index');
        Route::post('/enrollment', [Superadmin\EnrollmentController::class, 'store'])->name('enrollment.store');
        Route::delete('/enrollment/{enrollmentId}', [Superadmin\EnrollmentController::class, 'destroy'])->name('enrollment.destroy');

        // User Management (All Roles + 2FA Reset)
        Route::get('/users', [Superadmin\UserManagementController::class, 'index'])->name('users.index');
        Route::post('/users', [Superadmin\UserManagementController::class, 'store'])->name('users.store');
        Route::put('/users/{accountId}', [Superadmin\UserManagementController::class, 'update'])->name('users.update');
        Route::delete('/users/{accountId}', [Superadmin\UserManagementController::class, 'destroy'])->name('users.destroy');
        Route::post('/users/{accountId}/reset-2fa', [Superadmin\UserManagementController::class, 'resetTwoFactor'])->name('users.reset2fa');

        // System Settings (Logo & App Name)
        Route::get('/settings', [Superadmin\SystemSettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [Superadmin\SystemSettingController::class, 'update'])->name('settings.update');

        // System Backup & Restore
        Route::get('/backups', [Superadmin\BackupController::class, 'index'])->name('backups.index');
        Route::get('/backups/snapshot', [Superadmin\BackupController::class, 'downloadSnapshot'])->name('backups.snapshot');
        Route::post('/backups/selected', [Superadmin\BackupController::class, 'backupSelected'])->name('backups.selected');
        Route::post('/backups/restore-upload', [Superadmin\BackupController::class, 'restoreUpload'])->name('backups.restoreUpload');
        Route::post('/backups/{backupId}/restore-point', [Superadmin\BackupController::class, 'restorePoint'])->name('backups.restorePoint');
        Route::get('/backups/{backupId}/download', [Superadmin\BackupController::class, 'downloadHistoryFile'])->name('backups.download');

        // Access, Transaction & Error Logs
        Route::get('/logs', [Superadmin\LogController::class, 'index'])->name('logs.index');
        Route::post('/logs/clear-errors', [Superadmin\LogController::class, 'clearErrors'])->name('logs.clearErrors');

        // Profile & 2FA
        Route::get('/profile', [Superadmin\ProfileController::class, 'index'])->name('profile.index');
        Route::post('/profile/info', [Superadmin\ProfileController::class, 'updateInfo'])->name('profile.updateInfo');
        Route::post('/profile/password', [Superadmin\ProfileController::class, 'updatePassword'])->name('profile.updatePassword');
        Route::post('/profile/2fa/setup', [Superadmin\ProfileController::class, 'setupTwoFactor'])->name('profile.2fa.setup');
        Route::post('/profile/2fa/confirm', [Superadmin\ProfileController::class, 'confirmTwoFactor'])->name('profile.2fa.confirm');
        Route::post('/profile/2fa/disable', [Superadmin\ProfileController::class, 'disableTwoFactor'])->name('profile.2fa.disable');
    });