<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Models\QuizAttempt;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PerformanceController extends Controller
{
    public function index(): View
    {
        $student = Auth::user();
        $teacherIds = $student->teachers()->pluck('accounts.account_id');

        $modules = Module::whereIn('teacher_id', $teacherIds)
            ->where('is_published', true)
            ->with(['teacher', 'learningOutcomes.quiz', 'assessment'])
            ->orderBy('sort_order')
            ->get();

        $attempts = QuizAttempt::where('student_id', $student->account_id)
            ->orderByDesc('submitted_at')
            ->get();

        $moduleReports = [];
        $weakOutcomes = [];

        foreach ($modules as $module) {
            $loRows = [];
            $loNumeric = [];
            $completedLoCount = 0;

            foreach ($module->learningOutcomes as $lo) {
                $best = $lo->quiz ? $attempts->where('quiz_id', $lo->quiz->quiz_id)->sortByDesc('percentage')->first() : null;
                $score = $best ? (float) $best->percentage : null;

                if ($score !== null) {
                    $completedLoCount++;
                    if ($score < 75) {
                        $weakOutcomes[] = [
                            'module_id' => $module->module_id,
                            'module_title' => $module->title,
                            'lo_code' => $lo->code,
                            'lo_title' => $lo->title,
                            'score' => $score,
                        ];
                    }
                }

                if ($lo->quiz) {
                    $loNumeric[] = $score ?? 0;
                }

                $loRows[] = [
                    'code' => $lo->code,
                    'title' => $lo->title,
                    'score' => $score,
                    'attempts_count' => $lo->quiz ? $attempts->where('quiz_id', $lo->quiz->quiz_id)->count() : 0,
                ];
            }

            $loAvg = count($loNumeric) > 0 ? round(array_sum($loNumeric) / count($loNumeric), 2) : null;
            $assessAttempt = $module->assessment ? $attempts->where('quiz_id', $module->assessment->quiz_id)->first() : null;
            $assessScore = $assessAttempt ? (float) $assessAttempt->percentage : null;

            if ($loAvg !== null && $module->assessment !== null) {
                $finalGrade = round(($loAvg * 0.40) + (($assessScore ?? 0) * 0.60), 2);
            } elseif ($module->assessment !== null) {
                $finalGrade = round($assessScore ?? 0, 2);
            } else {
                $finalGrade = $loAvg ?? 0;
            }

            $totalLo = max(1, $module->learningOutcomes->count());
            $masteryPct = round(($completedLoCount / $totalLo) * 100);

            $moduleReports[] = [
                'module' => $module,
                'lo_rows' => $loRows,
                'lo_avg' => $loAvg,
                'assess_score' => $assessScore,
                'final_grade' => $finalGrade,
                'mastery_pct' => $masteryPct,
            ];
        }

        return view('student.performance.index', compact('moduleReports', 'weakOutcomes'));
    }
}