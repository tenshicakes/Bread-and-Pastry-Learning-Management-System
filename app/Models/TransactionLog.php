<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class TransactionLog extends Model
{
    use HasFactory;

    protected $table = 'transaction_logs';

    protected $primaryKey = 'transaction_log_id';

    protected $guarded = [];

    protected static ?array $cachedColumns = null;

    protected static function booted(): void
    {
        static::creating(function (TransactionLog $log) {
            $cols = static::getColumns();
            $attrs = $log->getAttributes();
            $filtered = [];

            foreach ($attrs as $key => $val) {
                if (in_array($key, $cols, true)) {
                    $filtered[$key] = $val;
                }
            }

            $log->setRawAttributes($filtered, false);
        });
    }

    public static function getColumns(): array
    {
        if (static::$cachedColumns === null) {
            $rows = DB::select('SHOW COLUMNS FROM `transaction_logs`');
            static::$cachedColumns = array_map(fn ($r) => $r->Field, $rows);
        }

        return static::$cachedColumns;
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id', 'account_id');
    }
}