<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\LearningOutcome;
use App\Models\Module;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\TransactionLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $teacher = Auth::user();
        $studentIds = $teacher->students()->pluck('accounts.account_id');
        $moduleIds = Module::where('teacher_id', $teacher->account_id)->pluck('module_id');
        $quizIds = Quiz::whereIn('module_id', $moduleIds)->pluck('quiz_id');

        $stats = [
            'enrolled_students' => $studentIds->count(),
            'total_modules' => $moduleIds->count(),
            'total_attempts' => QuizAttempt::whereIn('quiz_id', $quizIds)->whereIn('student_id', $studentIds)->count(),
            'average_score' => round((float) QuizAttempt::whereIn('quiz_id', $quizIds)->whereIn('student_id', $studentIds)->avg('percentage'), 1),
        ];

        $announcements = Announcement::where('teacher_id', $teacher->account_id)
            ->latest()
            ->get();

        $charts = $this->buildChartPayload($teacher->account_id);

        return view('teacher.dashboard', compact('stats', 'announcements', 'charts'));
    }

    public function chartData(): JsonResponse
    {
        return response()->json($this->buildChartPayload(Auth::id()));
    }

    public function storeAnnouncement(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $announcement = Announcement::create([
            'teacher_id' => Auth::id(),
            'title' => $validated['title'],
            'body' => $validated['body'],
        ]);

        TransactionLog::create([
            'account_id' => Auth::id(),
            'role' => 'teacher',
            'action' => 'created',
            'target_model' => 'Announcement',
            'description' => "Published announcement: {$announcement->title}",
        ]);

        if ($request->ajax()) {
            $announcements = Announcement::where('teacher_id', Auth::id())->latest()->get();
            return response()->json([
                'message' => 'Announcement posted and synced to enrolled students.',
                'count' => $announcements->count(),
                'html' => view('teacher.dashboard._announcements', compact('announcements'))->render(),
            ]);
        }

        return back()->with('success', 'Announcement posted and synced to your enrolled students.');
    }

    public function destroyAnnouncement(Request $request, string $announcementId)
    {
        $announcement = Announcement::where('teacher_id', Auth::id())->findOrFail($announcementId);
        $announcement->delete();

        if ($request->ajax()) {
            $announcements = Announcement::where('teacher_id', Auth::id())->latest()->get();
            return response()->json([
                'message' => 'Announcement deleted.',
                'count' => $announcements->count(),
                'html' => view('teacher.dashboard._announcements', compact('announcements'))->render(),
            ]);
        }

        return back()->with('success', 'Announcement deleted.');
    }

    private function buildChartPayload(int $teacherId): array
    {
        $teacher = Auth::user();
        $studentIds = $teacher->students()->pluck('accounts.account_id');
        $moduleIds = Module::where('teacher_id', $teacherId)->pluck('module_id');

        // 1. Bar Chart: Average Score per Learning Outcome
        $outcomes = LearningOutcome::whereIn('module_id', $moduleIds)
            ->with('quiz')
            ->orderBy('sort_order')
            ->take(8)
            ->get();

        $barLabels = [];
        $barValues = [];
        foreach ($outcomes as $lo) {
            $barLabels[] = 'LO ' . $lo->code;
            if ($lo->quiz && $studentIds->isNotEmpty()) {
                $avg = QuizAttempt::where('quiz_id', $lo->quiz->quiz_id)
                    ->whereIn('student_id', $studentIds)
                    ->avg('percentage');
                $barValues[] = round((float) $avg, 1);
            } else {
                $barValues[] = 0;
            }
        }

        // 2. Pie Chart: Module Assessment Status
        $assessmentIds = Quiz::whereIn('module_id', $moduleIds)->where('type', 'module_assessment')->pluck('quiz_id');
        $passedAssessments = QuizAttempt::whereIn('quiz_id', $assessmentIds)
            ->whereIn('student_id', $studentIds)
            ->where('percentage', '>=', 75)
            ->count();
        $failedAssessments = QuizAttempt::whereIn('quiz_id', $assessmentIds)
            ->whereIn('student_id', $studentIds)
            ->where('percentage', '<', 75)
            ->count();
        $expectedTotal = max(1, $studentIds->count() * $assessmentIds->count());
        $pendingAssessments = max(0, $expectedTotal - ($passedAssessments + $failedAssessments));

        // 3. Line Chart: Daily Quiz & Assessment Submissions (Last 7 Days)
        $allQuizIds = Quiz::whereIn('module_id', $moduleIds)->pluck('quiz_id');
        $lineLabels = [];
        $lineValues = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $lineLabels[] = $date->format('M d');
            $lineValues[] = QuizAttempt::whereIn('quiz_id', $allQuizIds)
                ->whereIn('student_id', $studentIds)
                ->whereDate('submitted_at', $date)
                ->count();
        }

        // 4. Doughnut Chart: Score Brackets Across All Attempts
        $attempts = QuizAttempt::whereIn('quiz_id', $allQuizIds)
            ->whereIn('student_id', $studentIds)
            ->pluck('percentage');

        $b90 = $attempts->filter(fn ($p) => $p >= 90)->count();
        $b80 = $attempts->filter(fn ($p) => $p >= 80 && $p < 90)->count();
        $b75 = $attempts->filter(fn ($p) => $p >= 75 && $p < 80)->count();
        $bLow = $attempts->filter(fn ($p) => $p < 75)->count();

        return [
            'bar' => ['labels' => $barLabels, 'values' => $barValues],
            'pie' => ['values' => [$passedAssessments, $failedAssessments, $pendingAssessments]],
            'line' => ['labels' => $lineLabels, 'values' => $lineValues],
            'doughnut' => ['values' => [$b90, $b80, $b75, $bLow]],
        ];
    }
}