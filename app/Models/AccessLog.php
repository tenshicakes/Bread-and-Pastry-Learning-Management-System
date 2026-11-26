<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class AccessLog extends Model
{
    use HasFactory;

    protected $table = 'access_logs';

    protected $primaryKey = 'access_log_id';

    protected $guarded = [];

    protected static ?array $cachedColumnTypes = null;

    protected static function booted(): void
    {
        static::creating(function (AccessLog $log) {
            $colMap = static::getColumnTypeMap();
            $attrs = $log->getAttributes();
            $filtered = [];

            $accountId = $attrs['account_id'] ?? $attrs['user_id'] ?? null;
            foreach (['account_id', 'user_id'] as $col) {
                if (isset($colMap[$col])) {
                    $filtered[$col] = $accountId;
                    break;
                }
            }

            if (isset($colMap['email_attempted']) && array_key_exists('email_attempted', $attrs)) {
                $filtered['email_attempted'] = $attrs['email_attempted'];
            }

            $rawEvent = (string) ($attrs['event'] ?? $attrs['action'] ?? 'login');
            foreach (['event', 'action', 'activity'] as $col) {
                if (isset($colMap[$col])) {
                    $filtered[$col] = static::resolveEnumValue($rawEvent, $colMap[$col]);
                    break;
                }
            }

            if (isset($colMap['role']) && isset($attrs['role'])) {
                $filtered['role'] = $attrs['role'];
            }

            if (isset($colMap['ip_address']) && array_key_exists('ip_address', $attrs)) {
                $filtered['ip_address'] = $attrs['ip_address'];
            }

            if (isset($colMap['user_agent']) && array_key_exists('user_agent', $attrs)) {
                $filtered['user_agent'] = $attrs['user_agent'];
            }

            $log->setRawAttributes($filtered, false);
        });
    }

    public static function getColumnTypeMap(): array
    {
        if (static::$cachedColumnTypes === null) {
            $rows = DB::select('SHOW COLUMNS FROM `access_logs`');
            $map = [];
            foreach ($rows as $row) {
                $map[$row->Field] = (string) $row->Type;
            }
            static::$cachedColumnTypes = $map;
        }

        return static::$cachedColumnTypes;
    }

    protected static function resolveEnumValue(string $value, string $columnType): string
    {
        if (! str_starts_with(strtolower($columnType), 'enum(')) {
            return $value;
        }

        preg_match_all("/'([^']+)'/", $columnType, $matches);
        $allowed = $matches[1] ?? [];

        if (empty($allowed) || in_array($value, $allowed, true)) {
            return $value;
        }

        foreach ($allowed as $option) {
            if (str_contains(strtolower($option), strtolower($value)) || str_contains(strtolower($value), strtolower($option))) {
                return $option;
            }
        }

        return $allowed[0];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id', 'account_id');
    }
}