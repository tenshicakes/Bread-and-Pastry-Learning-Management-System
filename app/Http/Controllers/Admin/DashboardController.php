<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Module;
use App\Models\QuizAttempt;
use App\Models\TeacherStudent;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_students' => Account::where('role', 'student')->count(),
            'total_teachers' => Account::where('role', 'teacher')->count(),
            'total_enrollments' => TeacherStudent::count(),
            'total_modules' => Module::count(),
        ];

        $charts = $this->buildChartPayload();

        $viewName = Auth::user()->isSuperadmin()
            ? 'superadmin.dashboard'
            : 'admin.dashboard';

        return view($viewName, compact('stats', 'charts'));
    }

    public function chartData(): JsonResponse
    {
        return response()->json($this->buildChartPayload());
    }

    private function buildChartPayload(): array
    {
        // 1. Bar Chart: Enrolled Students per Teacher
        $teachers = Account::where('role', 'teacher')->withCount('students')->get();
        $barLabels = $teachers->pluck('name')->toArray();
        $barValues = $teachers->pluck('students_count')->toArray();

        // 2. Pie Chart: System Accounts by Role
        $pieValues = [
            Account::where('role', 'student')->count(),
            Account::where('role', 'teacher')->count(),
            Account::where('role', 'admin')->count(),
        ];

        // 3. Line Chart: Platform-Wide Quiz Submissions (Last 7 Days)
        $lineLabels = [];
        $lineValues = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $lineLabels[] = $date->format('M d');
            $lineValues[] = QuizAttempt::whereDate('submitted_at', $date)->count();
        }

        // 4. Doughnut Chart: System-Wide Pass vs Fail Ratio
        $passed = QuizAttempt::where('percentage', '>=', 75)->count();
        $failed = QuizAttempt::where('percentage', '<', 75)->count();

        return [
            'bar' => ['labels' => $barLabels, 'values' => $barValues],
            'pie' => ['values' => $pieValues],
            'line' => ['labels' => $lineLabels, 'values' => $lineValues],
            'doughnut' => ['values' => [$passed, $failed]],
        ];
    }
}