<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccessLog;
use App\Models\TransactionLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class LogController extends Controller
{
    public function index(Request $request)
    {
        $isSuperadmin = Auth::user()->isSuperadmin();

        $accessLogs = $this->queryAccessLogs($request);
        $transactionLogs = $this->queryTransactionLogs($request);
        $errorLogs = $isSuperadmin ? $this->parseLaravelErrors($request) : [];

        if ($request->ajax()) {
            $tab = $request->query('tab', 'access');

            if ($tab === 'transactions') {
                return response()->json([
                    'count' => $transactionLogs->count(),
                    'html' => view('admin.logs._transaction_table', compact('transactionLogs'))->render(),
                ]);
            }

            if ($tab === 'errors' && $isSuperadmin) {
                return response()->json([
                    'count' => count($errorLogs),
                    'html' => view('admin.logs._error_table', compact('errorLogs'))->render(),
                ]);
            }

            return response()->json([
                'count' => $accessLogs->count(),
                'html' => view('admin.logs._access_table', compact('accessLogs'))->render(),
            ]);
        }

        $viewName = $isSuperadmin ? 'superadmin.logs.index' : 'admin.logs.index';

        return view($viewName, compact('accessLogs', 'transactionLogs', 'errorLogs', 'isSuperadmin'));
    }

    protected function queryAccessLogs(Request $request)
    {
        $cols = Schema::getColumnListing('access_logs');
        $eventCol = in_array('event', $cols, true) ? 'event' : (in_array('action', $cols, true) ? 'action' : null);

        $query = AccessLog::with('account')->orderByDesc('created_at');

        if ($request->filled('search')) {
            $term = '%' . trim((string) $request->query('search')) . '%';
            $query->where(function ($q) use ($term, $cols, $eventCol) {
                if ($eventCol) {
                    $q->orWhere($eventCol, 'like', $term);
                }
                if (in_array('ip_address', $cols, true)) {
                    $q->orWhere('ip_address', 'like', $term);
                }
                if (in_array('role', $cols, true)) {
                    $q->orWhere('role', 'like', $term);
                }
                $q->orWhereHas('account', function ($aq) use ($term) {
                    $aq->where('name', 'like', $term)
                       ->orWhere('username', 'like', $term)
                       ->orWhere('email', 'like', $term);
                });
            });
        }

        if ($request->filled('role')) {
            $role = $request->query('role');
            if (in_array('role', $cols, true)) {
                $query->where('role', $role);
            } else {
                $query->whereHas('account', fn ($aq) => $aq->where('role', $role));
            }
        }

        if ($request->filled('event') && $eventCol) {
            $query->where($eventCol, 'like', '%' . $request->query('event') . '%');
        }

        return $query->limit(100)->get();
    }

    protected function queryTransactionLogs(Request $request)
    {
        $cols = Schema::getColumnListing('transaction_logs');
        $query = TransactionLog::with('account')->orderByDesc('created_at');

        if ($request->filled('search')) {
            $term = '%' . trim((string) $request->query('search')) . '%';
            $query->where(function ($q) use ($term, $cols) {
                foreach (['action', 'target_model', 'description', 'role'] as $col) {
                    if (in_array($col, $cols, true)) {
                        $q->orWhere($col, 'like', $term);
                    }
                }
                $q->orWhereHas('account', function ($aq) use ($term) {
                    $aq->where('name', 'like', $term)
                       ->orWhere('username', 'like', $term);
                });
            });
        }

        if ($request->filled('role')) {
            $role = $request->query('role');
            if (in_array('role', $cols, true)) {
                $query->where('role', $role);
            } else {
                $query->whereHas('account', fn ($aq) => $aq->where('role', $role));
            }
        }

        return $query->limit(100)->get();
    }

    protected function parseLaravelErrors(Request $request): array
    {
        $logFile = storage_path('logs/laravel.log');
        if (! File::exists($logFile)) {
            return [];
        }

        $content = File::get($logFile);
        if (trim($content) === '') {
            return [];
        }

        $rawEntries = preg_split('/(?=\[\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}\])/', $content, -1, PREG_SPLIT_NO_EMPTY);
        $rawEntries = array_reverse($rawEntries);

        $search = strtolower(trim((string) $request->query('search', '')));
        $levelFilter = strtoupper(trim((string) $request->query('level', '')));

        $entries = [];
        foreach ($rawEntries as $chunk) {
            if (! preg_match('/^\[([^\]]+)\]\s+([A-Za-z0-9_-]+)\.([A-Z]+):\s+(.*)$/s', trim($chunk), $m)) {
                continue;
            }

            $timestamp = $m[1];
            $env = $m[2];
            $level = strtoupper($m[3]);
            $fullBody = trim($m[4]);

            $lines = preg_split('/\r\n|\r|\n/', $fullBody);
            $headline = $lines[0] ?? $fullBody;
            $trace = count($lines) > 1 ? implode("\n", array_slice($lines, 1, 12)) : '';

            if ($levelFilter !== '' && $level !== $levelFilter) {
                continue;
            }

            if ($search !== '' && ! str_contains(strtolower($headline . ' ' . $level . ' ' . $timestamp), $search)) {
                continue;
            }

            $entries[] = [
                'timestamp' => $timestamp,
                'env' => $env,
                'level' => $level,
                'message' => $headline,
                'trace' => $trace,
            ];

            if (count($entries) >= 80) {
                break;
            }
        }

        return $entries;
    }
}