<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Admin\LogController as AdminLogController;
use App\Models\TransactionLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

class LogController extends AdminLogController
{
    public function clearErrors(): JsonResponse
    {
        $logFile = storage_path('logs/laravel.log');
        if (File::exists($logFile)) {
            File::put($logFile, '');
        }

        TransactionLog::create([
            'account_id' => Auth::id(),
            'role' => 'superadmin',
            'action' => 'cleared_error_logs',
            'target_model' => 'SystemLog',
            'description' => 'Cleared application error log file (laravel.log).',
        ]);

        $errorLogs = [];

        return response()->json([
            'message' => 'System error logs cleared.',
            'count' => 0,
            'html' => view('admin.logs._error_table', compact('errorLogs'))->render(),
        ]);
    }
}