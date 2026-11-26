<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Module extends Model
{
    protected $table = 'modules';
    protected $primaryKey = 'module_id';

    protected $fillable = ['teacher_id', 'title', 'description', 'sort_order', 'is_published'];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'teacher_id', 'account_id');
    }

    public function learningOutcomes(): HasMany
    {
        return $this->hasMany(LearningOutcome::class, 'module_id', 'module_id')->orderBy('sort_order');
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class, 'module_id', 'module_id');
    }

    public function assessment(): HasOne
    {
        return $this->hasOne(Quiz::class, 'module_id', 'module_id')->where('type', 'module_assessment');
    }
}