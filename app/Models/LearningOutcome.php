<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LearningOutcome extends Model
{
    protected $table = 'learning_outcomes';
    protected $primaryKey = 'lo_id';

    protected $fillable = ['module_id', 'code', 'title', 'pdf_path', 'sort_order'];

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class, 'module_id', 'module_id');
    }

    public function quiz(): HasOne
    {
        return $this->hasOne(Quiz::class, 'lo_id', 'lo_id')->where('type', 'outcome_quiz');
    }
}