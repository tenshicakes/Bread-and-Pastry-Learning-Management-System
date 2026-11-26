<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    protected $table = 'announcements';
    protected $primaryKey = 'announcement_id';

    protected $fillable = ['teacher_id', 'title', 'body'];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'teacher_id', 'account_id');
    }
}