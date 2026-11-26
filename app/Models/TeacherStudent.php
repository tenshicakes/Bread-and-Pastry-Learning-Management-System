<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class TeacherStudent extends Pivot
{
    protected $table = 'teacher_student';
    protected $primaryKey = 'enrollment_id';
    public $incrementing = true;

    protected $fillable = [
        'teacher_id',
        'student_id',
        'batch_name',
        'enrolled_by',
    ];
}