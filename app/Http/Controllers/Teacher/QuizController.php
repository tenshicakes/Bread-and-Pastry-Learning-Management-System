<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\TransactionLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class QuizController extends Controller
{
    public function editor(Request $request, string $quizId)
    {
        $quiz = Quiz::whereHas('module', fn ($q) => $q->where('teacher_id', Auth::id()))
            ->with(['module', 'learningOutcome', 'questions.options'])
            ->findOrFail($quizId);

        $activeQuestion = null;
        if ($request->filled('question')) {
            $activeQuestion = $quiz->questions->firstWhere('question_id', $request->query('question'));
        }

        if ($request->ajax()) {
            return response()->json([
                'html' => view('teacher.quizzes._workspace', compact('quiz', 'activeQuestion'))->render(),
            ]);
        }

        return view('teacher.quizzes.editor', compact('quiz', 'activeQuestion'));
    }

    public function updateQuiz(Request $request, string $quizId)
    {
        $quiz = Quiz::whereHas('module', fn ($q) => $q->where('teacher_id', Auth::id()))
            ->findOrFail($quizId);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
        ]);

        $quiz->update([
            'title' => $validated['title'],
            'is_locked' => $request->boolean('is_locked'),
        ]);

        if ($request->ajax()) {
            return response()->json([
                'message' => 'Quiz settings updated.',
                'is_locked' => $quiz->is_locked,
            ]);
        }

        return back()->with('success', 'Quiz settings updated.');
    }

    public function toggleLock(Request $request, string $quizId)
    {
        $quiz = Quiz::whereHas('module', fn ($q) => $q->where('teacher_id', Auth::id()))
            ->findOrFail($quizId);

        $quiz->update(['is_locked' => ! $quiz->is_locked]);

        $status = $quiz->is_locked ? 'locked' : 'unlocked';

        if ($request->ajax()) {
            return response()->json([
                'message' => "{$quiz->title} has been {$status}.",
                'is_locked' => $quiz->is_locked,
            ]);
        }

        return back()->with('success', "{$quiz->title} has been {$status}.");
    }

    public function storeQuestion(Request $request, string $quizId)
    {
        $quiz = Quiz::whereHas('module', fn ($q) => $q->where('teacher_id', Auth::id()))
            ->findOrFail($quizId);

        $validated = $request->validate([
            'question_text' => ['required', 'string'],
            'media_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,mp4,webm,mov', 'max:51200'],
            'options' => ['required', 'array', 'min:2'],
            'options.*' => ['required', 'string', 'max:500'],
            'correct_index' => ['required', 'integer'],
        ]);

        if (! array_key_exists($validated['correct_index'], $validated['options'])) {
            if ($request->ajax()) {
                return response()->json(['message' => 'Please mark one answer card as the correct answer.'], 422);
            }
            return back()->withErrors(['correct_index' => 'Please mark one answer card as the correct answer.'])->withInput();
        }

        [$mediaType, $mediaPath] = $this->handleMediaUpload($request);

        $question = DB::transaction(function () use ($quiz, $validated, $mediaType, $mediaPath) {
            $nextOrder = ($quiz->questions()->max('sort_order') ?? 0) + 1;

            $question = Question::create([
                'quiz_id' => $quiz->quiz_id,
                'question_text' => $validated['question_text'],
                'media_type' => $mediaType,
                'media_path' => $mediaPath,
                'sort_order' => $nextOrder,
            ]);

            $order = 1;
            foreach ($validated['options'] as $idx => $text) {
                QuestionOption::create([
                    'question_id' => $question->question_id,
                    'option_text' => $text,
                    'is_correct' => ((int) $idx === (int) $validated['correct_index']),
                    'sort_order' => $order++,
                ]);
            }

            return $question;
        });

        TransactionLog::create([
            'account_id' => Auth::id(),
            'role' => 'teacher',
            'action' => 'created',
            'target_model' => 'Question',
            'description' => "Added question to {$quiz->title}",
        ]);

        if ($request->ajax()) {
            $quiz->load(['module', 'learningOutcome', 'questions.options']);
            $activeQuestion = $quiz->questions->firstWhere('question_id', $question->question_id);

            return response()->json([
                'message' => 'Question and answer cards saved.',
                'html' => view('teacher.quizzes._workspace', compact('quiz', 'activeQuestion'))->render(),
            ]);
        }

        return redirect()->route('teacher.quizzes.editor', ['quizId' => $quiz->quiz_id, 'question' => $question->question_id])
            ->with('success', 'Question and answer cards saved.');
    }

    public function updateQuestion(Request $request, string $questionId)
    {
        $question = Question::whereHas('quiz.module', fn ($q) => $q->where('teacher_id', Auth::id()))
            ->with('quiz')
            ->findOrFail($questionId);

        $validated = $request->validate([
            'question_text' => ['required', 'string'],
            'media_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,mp4,webm,mov', 'max:51200'],
            'remove_media' => ['nullable', 'boolean'],
            'options' => ['required', 'array', 'min:2'],
            'options.*' => ['required', 'string', 'max:500'],
            'correct_index' => ['required', 'integer'],
        ]);

        if (! array_key_exists($validated['correct_index'], $validated['options'])) {
            if ($request->ajax()) {
                return response()->json(['message' => 'Please mark one answer card as the correct answer.'], 422);
            }
            return back()->withErrors(['correct_index' => 'Please mark one answer card as the correct answer.'])->withInput();
        }

        if ($request->boolean('remove_media') && $question->media_path) {
            Storage::disk('public')->delete($question->media_path);
            $question->media_type = 'none';
            $question->media_path = null;
        }

        if ($request->hasFile('media_file')) {
            if ($question->media_path) {
                Storage::disk('public')->delete($question->media_path);
            }
            [$mediaType, $mediaPath] = $this->handleMediaUpload($request);
            $question->media_type = $mediaType;
            $question->media_path = $mediaPath;
        }

        DB::transaction(function () use ($question, $validated) {
            $question->question_text = $validated['question_text'];
            $question->save();

            $question->options()->delete();

            $order = 1;
            foreach ($validated['options'] as $idx => $text) {
                QuestionOption::create([
                    'question_id' => $question->question_id,
                    'option_text' => $text,
                    'is_correct' => ((int) $idx === (int) $validated['correct_index']),
                    'sort_order' => $order++,
                ]);
            }
        });

        if ($request->ajax()) {
            $quiz = Quiz::with(['module', 'learningOutcome', 'questions.options'])->findOrFail($question->quiz_id);
            $activeQuestion = $quiz->questions->firstWhere('question_id', $question->question_id);

            return response()->json([
                'message' => 'Question updated.',
                'html' => view('teacher.quizzes._workspace', compact('quiz', 'activeQuestion'))->render(),
            ]);
        }

        return redirect()->route('teacher.quizzes.editor', ['quizId' => $question->quiz_id, 'question' => $question->question_id])
            ->with('success', 'Question updated.');
    }

    public function destroyQuestion(Request $request, string $questionId)
    {
        $question = Question::whereHas('quiz.module', fn ($q) => $q->where('teacher_id', Auth::id()))
            ->findOrFail($questionId);

        $quizId = $question->quiz_id;

        if ($question->media_path) {
            Storage::disk('public')->delete($question->media_path);
        }

        $question->delete();

        if ($request->ajax()) {
            $quiz = Quiz::with(['module', 'learningOutcome', 'questions.options'])->findOrFail($quizId);
            $activeQuestion = null;

            return response()->json([
                'message' => 'Question deleted.',
                'html' => view('teacher.quizzes._workspace', compact('quiz', 'activeQuestion'))->render(),
            ]);
        }

        return redirect()->route('teacher.quizzes.editor', $quizId)
            ->with('success', 'Question deleted.');
    }

    private function handleMediaUpload(Request $request): array
    {
        if (! $request->hasFile('media_file')) {
            return ['none', null];
        }

        $file = $request->file('media_file');
        $mime = $file->getMimeType() ?? '';
        $mediaType = str_starts_with($mime, 'video/') ? 'video' : 'image';
        $mediaPath = $file->store('quiz_media', 'public');

        return [$mediaType, $mediaPath];
    }
}