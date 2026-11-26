<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Account extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'accounts';

    protected $primaryKey = 'account_id';

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'avatar_path',
        'google2fa_secret',
        'two_factor_enabled',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'google2fa_secret',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'two_factor_enabled' => 'boolean',
        ];
    }

    public function isSuperadmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isTeacher(): bool
    {
        return $this->role === 'teacher';
    }

    public function isStudent(): bool
    {
        return $this->role === 'student';
    }

    public function dashboardRoute(): string
    {
        return match ($this->role) {
            'superadmin' => 'superadmin.dashboard',
            'admin' => 'admin.dashboard',
            'teacher' => 'teacher.dashboard',
            default => 'student.dashboard',
        };
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(
            Account::class,
            'teacher_student',
            'teacher_id',
            'student_id'
        )->withPivot(['enrollment_id', 'batch_name', 'enrolled_by'])->withTimestamps();
    }

    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(
            Account::class,
            'teacher_student',
            'student_id',
            'teacher_id'
        )->withPivot(['enrollment_id', 'batch_name', 'enrolled_by'])->withTimestamps();
    }

    public function modules(): HasMany
    {
        return $this->hasMany(Module::class, 'teacher_id', 'account_id');
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class, 'teacher_id', 'account_id');
    }

    public function quizAttempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class, 'student_id', 'account_id');
    }
}