<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentActivity extends Model
{
    protected $table = 'student_activities';
    protected $primaryKey = 'activity_id';

    protected $fillable = ['student_id', 'teacher_id', 'activity_type', 'reference_title', 'score_summary'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'student_id', 'account_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'teacher_id', 'account_id');
    }
}