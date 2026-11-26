<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Module;
use App\Models\QuizAttempt;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $student = Auth::user();
        $teacherIds = $student->teachers()->pluck('accounts.account_id');

        $enrolledModulesCount = Module::whereIn('teacher_id', $teacherIds)
            ->where('is_published', true)
            ->count();

        $attempts = QuizAttempt::where('student_id', $student->account_id)
            ->with('quiz.module')
            ->latest('submitted_at')
            ->get();

        $stats = [
            'enrolled_teachers' => $teacherIds->count(),
            'available_modules' => $enrolledModulesCount,
            'quizzes_taken' => $attempts->count(),
            'average_score' => $attempts->isNotEmpty() ? round((float) $attempts->avg('percentage'), 1) : 0,
        ];

        $announcements = Announcement::whereIn('teacher_id', $teacherIds)
            ->with('teacher')
            ->latest()
            ->get();

        $recentAttempts = $attempts->take(5);

        return view('student.dashboard', compact('stats', 'announcements', 'recentAttempts'));
    }
}