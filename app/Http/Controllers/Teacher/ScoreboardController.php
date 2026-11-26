<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Models\QuizAttempt;
use App\Models\SystemSetting;
use App\Models\TeacherStudent;
use App\Models\TransactionLog;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ScoreboardController extends Controller
{
    public function index(Request $request)
    {
        $data = $this->buildScoreboardData($request);

        if ($request->ajax()) {
            return response()->json([
                'html' => view('teacher.scoreboard._table', $data)->render(),
                'module_title' => $data['selectedModule']?->title ?? 'No Module Selected',
                'count' => count($data['rows']),
                'pdf_url' => route('teacher.scoreboard.pdf', $request->query()),
            ]);
        }

        return view('teacher.scoreboard.index', $data);
    }

    public function exportPdf(Request $request)
    {
        $data = $this->buildScoreboardData($request);
        $data['setting'] = SystemSetting::current();
        $data['teacher'] = Auth::user();
        $data['exportedAt'] = now()->format('M d, Y h:i A');

        TransactionLog::create([
            'account_id' => Auth::id(),
            'role' => 'teacher',
            'action' => 'exported',
            'target_model' => 'Scoreboard',
            'description' => 'Exported filtered student scoreboard PDF (' . count($data['rows']) . ' records).',
        ]);

        $pdf = Pdf::loadView('teacher.scoreboard.pdf', $data)
            ->setPaper('a4', 'landscape');

        return $pdf->download('student-scoreboard-' . now()->format('Ymd-His') . '.pdf');
    }

    private function buildScoreboardData(Request $request): array
    {
        $teacher = Auth::user();

        $modules = Module::where('teacher_id', $teacher->account_id)
            ->with(['learningOutcomes.quiz', 'assessment'])
            ->orderBy('sort_order')
            ->orderBy('module_id')
            ->get();

        $selectedModule = $request->filled('module_id')
            ? $modules->firstWhere('module_id', $request->query('module_id'))
            : $modules->first();

        $batches = TeacherStudent::where('teacher_id', $teacher->account_id)
            ->whereNotNull('batch_name')
            ->distinct()
            ->pluck('batch_name');

        // Base query for enrolled students with non-overriding filters
        $studentsQuery = $teacher->students();

        if ($request->filled('search')) {
            $term = '%' . trim($request->query('search')) . '%';
            $studentsQuery->where(function ($q) use ($term) {
                $q->where('accounts.name', 'like', $term)
                  ->orWhere('accounts.username', 'like', $term)
                  ->orWhere('accounts.email', 'like', $term);
            });
        }

        if ($request->filled('batch')) {
            $studentsQuery->wherePivot('batch_name', $request->query('batch'));
        }

        $students = $studentsQuery->orderBy('accounts.name')->get();

        $rows = [];
        $learningOutcomes = $selectedModule ? $selectedModule->learningOutcomes : collect();
        $assessment = $selectedModule ? $selectedModule->assessment : null;

        $quizIds = $learningOutcomes->pluck('quiz.quiz_id')->filter()->toArray();
        if ($assessment) {
            $quizIds[] = $assessment->quiz_id;
        }

        $attemptsQuery = QuizAttempt::whereIn('quiz_id', $quizIds)
            ->whereIn('student_id', $students->pluck('account_id'));

        if ($request->filled('date_from')) {
            $attemptsQuery->where('submitted_at', '>=', $request->query('date_from'));
        }
        if ($request->filled('date_to')) {
            $attemptsQuery->where('submitted_at', '<=', $request->query('date_to'));
        }

        $attempts = $attemptsQuery->get();

        foreach ($students as $student) {
            $studentAttempts = $attempts->where('student_id', $student->account_id);

            $loScores = [];
            $loNumericValues = [];

            foreach ($learningOutcomes as $lo) {
                if ($lo->quiz) {
                    $bestAttempt = $studentAttempts->where('quiz_id', $lo->quiz->quiz_id)->sortByDesc('percentage')->first();
                    $score = $bestAttempt ? (float) $bestAttempt->percentage : null;
                    $loScores[$lo->lo_id] = $score;
                    $loNumericValues[] = $score ?? 0;
                } else {
                    $loScores[$lo->lo_id] = null;
                }
            }

            $loAverage = count($loNumericValues) > 0
                ? round(array_sum($loNumericValues) / count($loNumericValues), 2)
                : null;

            $assessmentScore = null;
            if ($assessment) {
                $assessAttempt = $studentAttempts->where('quiz_id', $assessment->quiz_id)->first();
                $assessmentScore = $assessAttempt ? (float) $assessAttempt->percentage : null;
            }

            // Standard Competency Grading: 40% LO Formative Average + 60% Summative Module Assessment
            if ($loAverage !== null && $assessment !== null) {
                $finalGrade = round(($loAverage * 0.40) + (($assessmentScore ?? 0) * 0.60), 2);
            } elseif ($assessment !== null) {
                $finalGrade = round($assessmentScore ?? 0, 2);
            } elseif ($loAverage !== null) {
                $finalGrade = $loAverage;
            } else {
                $finalGrade = 0.00;
            }

            $passed = $finalGrade >= 75;

            $statusFilter = $request->query('status');
            if ($statusFilter === 'passed' && ! $passed) {
                continue;
            }
            if ($statusFilter === 'failed' && $passed) {
                continue;
            }

            $rows[] = [
                'student' => $student,
                'batch' => $student->pivot->batch_name ?? 'Default',
                'lo_scores' => $loScores,
                'lo_average' => $loAverage,
                'assessment_score' => $assessmentScore,
                'final_grade' => $finalGrade,
                'passed' => $passed,
            ];
        }

        return [
            'modules' => $modules,
            'selectedModule' => $selectedModule,
            'learningOutcomes' => $learningOutcomes,
            'batches' => $batches,
            'rows' => $rows,
            'filters' => [
                'search' => $request->query('search', ''),
                'module_id' => $selectedModule?->module_id ?? '',
                'batch' => $request->query('batch', ''),
                'status' => $request->query('status', ''),
                'date_from' => $request->query('date_from', ''),
                'date_to' => $request->query('date_to', ''),
            ],
        ];
    }
}