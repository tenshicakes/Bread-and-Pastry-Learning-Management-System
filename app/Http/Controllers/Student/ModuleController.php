<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\LearningOutcome;
use App\Models\Module;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizAttemptAnswer;
use App\Models\StudentActivity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ModuleController extends Controller
{
    public function index(): View
    {
        $student = Auth::user();
        $teacherIds = $student->teachers()->pluck('accounts.account_id');

        $modules = Module::whereIn('teacher_id', $teacherIds)
            ->where('is_published', true)
            ->with(['teacher', 'learningOutcomes.quiz', 'assessment'])
            ->orderBy('sort_order')
            ->orderBy('module_id')
            ->get();

        $completedQuizIds = QuizAttempt::where('student_id', $student->account_id)
            ->pluck('quiz_id')
            ->unique()
            ->toArray();

        return view('student.modules.index', compact('modules', 'completedQuizIds'));
    }

    public function show(string $moduleId): View
    {
        $student = Auth::user();
        $teacherIds = $student->teachers()->pluck('accounts.account_id');

        $module = Module::whereIn('teacher_id', $teacherIds)
            ->where('is_published', true)
            ->with([
                'teacher',
                'learningOutcomes.quiz.questions.options',
                'assessment.questions.options',
            ])
            ->findOrFail($moduleId);

        // Fetch student's latest/best attempts for quizzes inside this module
        $quizIds = $module->learningOutcomes->pluck('quiz.quiz_id')->filter()->toArray();
        if ($module->assessment) {
            $quizIds[] = $module->assessment->quiz_id;
        }

        $attemptsByQuiz = QuizAttempt::where('student_id', $student->account_id)
            ->whereIn('quiz_id', $quizIds)
            ->orderByDesc('submitted_at')
            ->get()
            ->groupBy('quiz_id');

        return view('student.modules.show', compact('module', 'attemptsByQuiz'));
    }

    public function logOutcomeView(string $loId): JsonResponse
    {
        $student = Auth::user();
        $teacherIds = $student->teachers()->pluck('accounts.account_id');

        $outcome = LearningOutcome::whereHas('module', function ($q) use ($teacherIds) {
            $q->whereIn('teacher_id', $teacherIds)->where('is_published', true);
        })->with('module')->findOrFail($loId);

        StudentActivity::create([
            'student_id' => $student->account_id,
            'teacher_id' => $outcome->module->teacher_id,
            'activity_type' => 'viewed_pdf',
            'reference_title' => "LO {$outcome->code}: {$outcome->title}",
            'score_summary' => null,
        ]);

        return response()->json(['status' => 'logged']);
    }

    public function submitQuiz(Request $request, string $quizId): JsonResponse
    {
        $student = Auth::user();
        $teacherIds = $student->teachers()->pluck('accounts.account_id');

        $quiz = Quiz::whereHas('module', function ($q) use ($teacherIds) {
            $q->whereIn('teacher_id', $teacherIds)->where('is_published', true);
        })->with(['module', 'questions.options'])->findOrFail($quizId);

        if ($quiz->is_locked) {
            return response()->json(['message' => 'This quiz or assessment is currently locked by your instructor.'], 403);
        }

        // Enforce single-attempt rule on Module Assessments
        if ($quiz->type === 'module_assessment') {
            $alreadyTaken = QuizAttempt::where('quiz_id', $quiz->quiz_id)
                ->where('student_id', $student->account_id)
                ->exists();

            if ($alreadyTaken) {
                return response()->json(['message' => 'You have already completed this Module Assessment. Only 1 attempt is allowed.'], 422);
            }
        }

        $totalQuestions = $quiz->questions->count();
        if ($totalQuestions === 0) {
            return response()->json(['message' => 'This quiz has no questions yet.'], 422);
        }

        $submittedAnswers = $request->input('answers', []); // [question_id => option_id]
        $correctCount = 0;
        $answerRows = [];

        foreach ($quiz->questions as $question) {
            $selectedOptionId = $submittedAnswers[$question->question_id] ?? null;
            $correctOption = $question->options->firstWhere('is_correct', true);
            $isCorrect = $correctOption && ((string) $selectedOptionId === (string) $correctOption->option_id);

            if ($isCorrect) {
                $correctCount++;
            }

            $answerRows[] = [
                'question_id' => $question->question_id,
                'selected_option_id' => $selectedOptionId ?: null,
                'is_correct' => $isCorrect,
            ];
        }

        $wrongCount = $totalQuestions - $correctCount;
        $percentage = round(($correctCount / $totalQuestions) * 100, 2);

        $attempt = DB::transaction(function () use ($quiz, $student, $correctCount, $wrongCount, $totalQuestions, $percentage, $answerRows) {
            $attempt = QuizAttempt::create([
                'quiz_id' => $quiz->quiz_id,
                'student_id' => $student->account_id,
                'correct_count' => $correctCount,
                'wrong_count' => $wrongCount,
                'total_questions' => $totalQuestions,
                'percentage' => $percentage,
                'submitted_at' => now(),
            ]);

            foreach ($answerRows as $row) {
                QuizAttemptAnswer::create([
                    'attempt_id' => $attempt->attempt_id,
                    'question_id' => $row['question_id'],
                    'selected_option_id' => $row['selected_option_id'],
                    'is_correct' => $row['is_correct'],
                ]);
            }

            StudentActivity::create([
                'student_id' => $student->account_id,
                'teacher_id' => $quiz->module->teacher_id,
                'activity_type' => $quiz->type === 'module_assessment' ? 'submitted_assessment' : 'submitted_quiz',
                'reference_title' => $quiz->title,
                'score_summary' => "{$correctCount}/{$totalQuestions} ({$percentage}%)",
            ]);

            return $attempt;
        });

        return response()->json([
            'quiz_title' => $quiz->title,
            'quiz_type' => $quiz->type,
            'correct_count' => $correctCount,
            'wrong_count' => $wrongCount,
            'total_questions' => $totalQuestions,
            'percentage' => number_format($percentage, 2),
            'passed' => $percentage >= 75,
        ]);
    }
}