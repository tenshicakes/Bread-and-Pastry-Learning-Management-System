<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BackupHistory;
use App\Models\TransactionLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupController extends Controller
{
    public function index()
    {
        $tables = $this->getDatabaseTables();
        $histories = $this->fetchHistories();
        $isSuperadmin = Auth::user()->isSuperadmin();

        $viewName = $isSuperadmin ? 'superadmin.backups.index' : 'admin.backups.index';

        return view($viewName, compact('tables', 'histories', 'isSuperadmin'));
    }

    public function downloadSnapshot(Request $request)
    {
        $tables = $this->getDatabaseTables();
        $sql = $this->generateSqlDump($tables, 'Full Database Snapshot');

        $filename = 'breaddb_full_' . now()->format('Ymd_His') . '.sql';
        $relativePath = 'backups/' . $filename;

        Storage::disk('local')->put($relativePath, $sql);

        $history = $this->recordHistory([
            'type' => 'full_snapshot',
            'file_name' => $filename,
            'file_path' => $relativePath,
            'tables_list' => $tables,
            'file_size_bytes' => strlen($sql),
            'notes' => 'Full database snapshot (' . count($tables) . ' tables)',
        ]);

        TransactionLog::create([
            'account_id' => Auth::id(),
            'role' => Auth::user()->role,
            'action' => 'backup_full',
            'target_model' => 'BackupHistory',
            'description' => "Created full database snapshot: {$filename}",
        ]);

        $downloadRoute = Auth::user()->isSuperadmin()
            ? route('superadmin.backups.download', $history->backup_id)
            : route('admin.backups.download', $history->backup_id);

        if ($request->ajax() || $request->wantsJson()) {
            $histories = $this->fetchHistories();
            $isSuperadmin = Auth::user()->isSuperadmin();

            return response()->json([
                'message' => "Full snapshot ({$filename}) created and downloading.",
                'download_url' => $downloadRoute,
                'count' => $histories->count(),
                'html' => view('admin.backups._history_table', compact('histories', 'isSuperadmin'))->render(),
            ]);
        }

        return Storage::disk('local')->download($relativePath, $filename, [
            'Content-Type' => 'application/sql',
        ]);
    }

    public function backupSelected(Request $request): JsonResponse
    {
        $availableTables = $this->getDatabaseTables();

        $validated = $request->validate([
            'tables' => ['required', 'array', 'min:1'],
            'tables.*' => ['string'],
        ]);

        $selectedTables = array_values(array_intersect($availableTables, $validated['tables']));

        if (empty($selectedTables)) {
            return response()->json([
                'message' => 'Please select at least one valid database table.',
            ], 422);
        }

        $sql = $this->generateSqlDump($selectedTables, 'Selected Tables Backup');

        $filename = 'breaddb_selected_' . count($selectedTables) . 'tables_' . now()->format('Ymd_His') . '.sql';
        $relativePath = 'backups/' . $filename;

        Storage::disk('local')->put($relativePath, $sql);

        $history = $this->recordHistory([
            'type' => 'selected_tables',
            'file_name' => $filename,
            'file_path' => $relativePath,
            'tables_list' => $selectedTables,
            'file_size_bytes' => strlen($sql),
            'notes' => 'Selected tables (' . count($selectedTables) . '): ' . implode(', ', $selectedTables),
        ]);

        TransactionLog::create([
            'account_id' => Auth::id(),
            'role' => Auth::user()->role,
            'action' => 'backup_selected',
            'target_model' => 'BackupHistory',
            'description' => 'Backed up ' . count($selectedTables) . " selected table(s): {$filename}",
        ]);

        $downloadRoute = Auth::user()->isSuperadmin()
            ? route('superadmin.backups.download', $history->backup_id)
            : route('admin.backups.download', $history->backup_id);

        $histories = $this->fetchHistories();
        $isSuperadmin = Auth::user()->isSuperadmin();

        return response()->json([
            'message' => 'Selected tables (' . count($selectedTables) . ') backed up and downloading.',
            'download_url' => $downloadRoute,
            'count' => $histories->count(),
            'html' => view('admin.backups._history_table', compact('histories', 'isSuperadmin'))->render(),
        ]);
    }

    public function restoreUpload(Request $request): JsonResponse
    {
        $request->validate([
            'sql_file' => ['required', 'file', 'max:51200'],
        ]);

        $file = $request->file('sql_file');
        $ext = strtolower($file->getClientOriginalExtension());

        if ($ext !== 'sql') {
            return response()->json([
                'message' => 'Only valid .sql backup files are allowed.',
            ], 422);
        }

        $sqlContent = file_get_contents($file->getRealPath());
        if (trim((string) $sqlContent) === '') {
            return response()->json([
                'message' => 'The uploaded .sql file is empty.',
            ], 422);
        }

        $savedFilename = 'uploaded_restore_' . now()->format('Ymd_His') . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
        $relativePath = 'backups/' . $savedFilename;
        Storage::disk('local')->put($relativePath, $sqlContent);

        try {
            $executedCount = $this->executeSqlScript($sqlContent);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'SQL Restore failed: ' . $e->getMessage(),
            ], 422);
        }

        $this->recordHistory([
            'type' => 'restore_upload',
            'file_name' => $savedFilename,
            'file_path' => $relativePath,
            'tables_list' => ['uploaded_sql_script'],
            'file_size_bytes' => strlen($sqlContent),
            'notes' => "Restored from uploaded file ({$executedCount} SQL statements executed)",
        ]);

        TransactionLog::create([
            'account_id' => Auth::id(),
            'role' => Auth::user()->role,
            'action' => 'restore_upload',
            'target_model' => 'BackupHistory',
            'description' => "Restored database from uploaded file: {$file->getClientOriginalName()}",
        ]);

        $histories = $this->fetchHistories();
        $isSuperadmin = Auth::user()->isSuperadmin();

        return response()->json([
            'message' => "Database restored successfully ({$executedCount} statements executed).",
            'count' => $histories->count(),
            'html' => view('admin.backups._history_table', compact('histories', 'isSuperadmin'))->render(),
        ]);
    }

    public function restorePoint(string $backupId): JsonResponse
    {
        $point = BackupHistory::findOrFail($backupId);
        $path = $point->file_path ?? null;

        if (! $path || ! Storage::disk('local')->exists($path)) {
            return response()->json([
                'message' => 'The .sql snapshot file for this restore point could not be found on disk.',
            ], 422);
        }

        $sqlContent = Storage::disk('local')->get($path);

        try {
            $executedCount = $this->executeSqlScript($sqlContent);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Restore point execution failed: ' . $e->getMessage(),
            ], 422);
        }

        $filename = $point->file_name ?? $point->filename ?? basename($path);
        $existingTables = is_array($point->tables_included)
            ? $point->tables_included
            : (is_array($point->tables) ? $point->tables : ['restore_point']);

        $this->recordHistory([
            'type' => 'restore_point',
            'file_name' => $filename,
            'file_path' => $path,
            'tables_list' => $existingTables,
            'file_size_bytes' => strlen($sqlContent),
            'notes' => "Restored to point #{$point->backup_id} ({$executedCount} statements)",
        ]);

        TransactionLog::create([
            'account_id' => Auth::id(),
            'role' => Auth::user()->role,
            'action' => 'restore_point',
            'target_model' => 'BackupHistory',
            'description' => "Restored database to restore point #{$point->backup_id} ({$filename})",
        ]);

        $histories = $this->fetchHistories();
        $isSuperadmin = Auth::user()->isSuperadmin();

        return response()->json([
            'message' => "Database restored to snapshot #{$point->backup_id} ({$filename}).",
            'count' => $histories->count(),
            'html' => view('admin.backups._history_table', compact('histories', 'isSuperadmin'))->render(),
        ]);
    }

    public function downloadHistoryFile(string $backupId): StreamedResponse
    {
        $point = BackupHistory::findOrFail($backupId);
        $path = $point->file_path;

        abort_unless($path && Storage::disk('local')->exists($path), 404, 'Backup file not found.');

        $filename = $point->file_name ?? $point->filename ?? basename($path);

        return Storage::disk('local')->download($path, $filename, [
            'Content-Type' => 'application/sql',
        ]);
    }

    protected function getDatabaseTables(): array
    {
        $rows = DB::select('SHOW TABLES');
        $tables = [];

        foreach ($rows as $row) {
            $arr = (array) $row;
            $tables[] = (string) reset($arr);
        }

        sort($tables);

        return $tables;
    }

    protected function generateSqlDump(array $tables, string $label): string
    {
        $pdo = DB::getPdo();
        $dbName = DB::getDatabaseName();

        $out = [];
        $out[] = '-- ==========================================================================';
        $out[] = '-- Bread and Pastry Production LMS - ' . $label;
        $out[] = '-- Database: `' . $dbName . '`';
        $out[] = '-- Generated: ' . now()->toDateTimeString();
        $out[] = '-- ==========================================================================';
        $out[] = '';
        $out[] = 'SET FOREIGN_KEY_CHECKS=0;';
        $out[] = 'SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";';
        $out[] = 'SET time_zone = "+00:00";';
        $out[] = '';

        foreach ($tables as $table) {
            $safeTable = str_replace('`', '``', $table);
            $createRow = (array) DB::selectOne("SHOW CREATE TABLE `{$safeTable}`");
            $createSql = $createRow['Create Table'] ?? array_values($createRow)[1] ?? '';

            $out[] = '-- --------------------------------------------------------------------------';
            $out[] = "-- Table structure for `{$safeTable}`";
            $out[] = '-- --------------------------------------------------------------------------';
            $out[] = "DROP TABLE IF EXISTS `{$safeTable}`;";
            $out[] = $createSql . ';';
            $out[] = '';

            $rows = DB::table($table)->get();
            if ($rows->isNotEmpty()) {
                $out[] = "-- Dumping data for `{$safeTable}` (" . $rows->count() . ' rows)';
                $firstRow = (array) $rows->first();
                $columns = array_keys($firstRow);
                $colList = implode(', ', array_map(fn ($c) => '`' . str_replace('`', '``', $c) . '`', $columns));

                foreach ($rows as $row) {
                    $values = [];
                    foreach ((array) $row as $val) {
                        if ($val === null) {
                            $values[] = 'NULL';
                        } elseif (is_bool($val)) {
                            $values[] = $val ? '1' : '0';
                        } elseif (is_int($val) || is_float($val)) {
                            $values[] = (string) $val;
                        } else {
                            $values[] = $pdo->quote((string) $val);
                        }
                    }

                    $out[] = "INSERT INTO `{$safeTable}` ({$colList}) VALUES (" . implode(', ', $values) . ');';
                }

                $out[] = '';
            }
        }

        $out[] = 'SET FOREIGN_KEY_CHECKS=1;';
        $out[] = '';

        return implode("\n", $out);
    }

    protected function executeSqlScript(string $sql): int
    {
        $statements = $this->splitSqlStatements($sql);
        $count = 0;

        DB::unprepared('SET FOREIGN_KEY_CHECKS=0;');

        try {
            foreach ($statements as $stmt) {
                $trimmed = trim($stmt);
                if ($trimmed === '') {
                    continue;
                }
                DB::unprepared($trimmed . ';');
                $count++;
            }
        } finally {
            DB::unprepared('SET FOREIGN_KEY_CHECKS=1;');
        }

        return $count;
    }

    protected function splitSqlStatements(string $sql): array
    {
        $statements = [];
        $current = '';
        $len = strlen($sql);
        $inSingle = false;
        $inDouble = false;
        $inBacktick = false;

        for ($i = 0; $i < $len; $i++) {
            $char = $sql[$i];
            $next = $sql[$i + 1] ?? '';

            if (! $inSingle && ! $inDouble && ! $inBacktick && $char === '-' && $next === '-') {
                while ($i < $len && $sql[$i] !== "\n") {
                    $i++;
                }
                continue;
            }

            if (! $inSingle && ! $inDouble && ! $inBacktick && $char === '/' && $next === '*') {
                $i += 2;
                while ($i < $len && ! ($sql[$i] === '*' && ($sql[$i + 1] ?? '') === '/')) {
                    $i++;
                }
                $i++;
                continue;
            }

            if (($inSingle || $inDouble) && $char === '\\') {
                $current .= $char . $next;
                $i++;
                continue;
            }

            if ($char === "'" && ! $inDouble && ! $inBacktick) {
                $inSingle = ! $inSingle;
            } elseif ($char === '"' && ! $inSingle && ! $inBacktick) {
                $inDouble = ! $inDouble;
            } elseif ($char === '`' && ! $inSingle && ! $inDouble) {
                $inBacktick = ! $inBacktick;
            }

            if ($char === ';' && ! $inSingle && ! $inDouble && ! $inBacktick) {
                if (trim($current) !== '') {
                    $statements[] = trim($current);
                }
                $current = '';
                continue;
            }

            $current .= $char;
        }

        if (trim($current) !== '') {
            $statements[] = trim($current);
        }

        return $statements;
    }

    protected function recordHistory(array $meta): BackupHistory
    {
        $colRows = DB::select('SHOW COLUMNS FROM `backup_histories`');
        $colMap = [];
        foreach ($colRows as $col) {
            $colMap[$col->Field] = (string) $col->Type;
        }

        $payload = [];

        foreach (['account_id', 'performed_by', 'user_id', 'created_by'] as $userCol) {
            if (isset($colMap[$userCol])) {
                $payload[$userCol] = Auth::id();
                break;
            }
        }

        foreach (['action_type', 'type'] as $typeCol) {
            if (isset($colMap[$typeCol])) {
                $payload[$typeCol] = $this->resolveActionTypeValue($meta['type'], $colMap[$typeCol]);
            }
        }

        if (isset($colMap['file_name'])) {
            $payload['file_name'] = $meta['file_name'];
        }
        if (isset($colMap['filename'])) {
            $payload['filename'] = $meta['file_name'];
        }
        if (isset($colMap['file_path'])) {
            $payload['file_path'] = $meta['file_path'];
        }
        if (isset($colMap['tables_included'])) {
            $payload['tables_included'] = array_values($meta['tables_list'] ?? []);
        }
        if (isset($colMap['tables'])) {
            $payload['tables'] = array_values($meta['tables_list'] ?? []);
        }
        if (isset($colMap['file_size'])) {
            $colType = strtolower($colMap['file_size']);
            $rawBytes = (int) ($meta['file_size_bytes'] ?? 0);
            if (str_contains($colType, 'int') || str_contains($colType, 'decimal') || str_contains($colType, 'float') || str_contains($colType, 'double')) {
                $payload['file_size'] = $rawBytes;
            } else {
                $payload['file_size'] = $this->formatBytes($rawBytes);
            }
        }
        if (isset($colMap['notes'])) {
            $payload['notes'] = $meta['notes'];
        }
        if (isset($colMap['description'])) {
            $payload['description'] = $meta['notes'];
        }

        return BackupHistory::create($payload);
    }

    protected function resolveActionTypeValue(string $intendedType, string $columnType): string
    {
        if (! str_starts_with(strtolower($columnType), 'enum(')) {
            return $intendedType;
        }

        preg_match_all("/'([^']+)'/", $columnType, $matches);
        $allowed = $matches[1] ?? [];

        if (empty($allowed)) {
            return $intendedType;
        }

        if (in_array($intendedType, $allowed, true)) {
            return $intendedType;
        }

        $keywords = match ($intendedType) {
            'full_snapshot' => ['snapshot', 'full', 'backup'],
            'selected_tables' => ['selected', 'partial', 'table', 'backup'],
            'restore_upload', 'restore_point' => ['restore'],
            default => ['backup'],
        };

        foreach ($keywords as $kw) {
            foreach ($allowed as $option) {
                if (str_contains(strtolower($option), $kw)) {
                    return $option;
                }
            }
        }

        return $allowed[0];
    }

    protected function fetchHistories()
    {
        return BackupHistory::with('account')
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();
    }

    protected function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1048576) {
            return round($bytes / 1024, 1) . ' KB';
        }

        return round($bytes / 1048576, 2) . ' MB';
    }
}