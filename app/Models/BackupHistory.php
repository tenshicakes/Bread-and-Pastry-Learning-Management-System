<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class BackupHistory extends Model
{
    use HasFactory;

    protected $table = 'backup_histories';

    protected $primaryKey = 'backup_id';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'tables_included' => 'array',
            'tables' => 'array',
        ];
    }

    public function account(): BelongsTo
    {
        $foreignKey = 'account_id';
        foreach (['account_id', 'performed_by', 'user_id', 'created_by'] as $col) {
            if (Schema::hasColumn('backup_histories', $col)) {
                $foreignKey = $col;
                break;
            }
        }

        return $this->belongsTo(Account::class, $foreignKey, 'account_id');
    }
}