<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\LearningOutcome;
use App\Models\Module;
use App\Models\Quiz;
use App\Models\TransactionLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ModuleController extends Controller
{
    public function index(): View
    {
        $modules = Module::where('teacher_id', Auth::id())
            ->withCount('learningOutcomes')
            ->with('assessment')
            ->orderBy('sort_order')
            ->orderBy('module_id')
            ->get();

        return view('teacher.modules.index', compact('modules'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $nextOrder = (Module::where('teacher_id', Auth::id())->max('sort_order') ?? 0) + 1;

        $module = Module::create([
            'teacher_id' => Auth::id(),
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'sort_order' => $nextOrder,
            'is_published' => $request->boolean('is_published', true),
        ]);

        Quiz::create([
            'module_id' => $module->module_id,
            'lo_id' => null,
            'title' => $module->title . ' - Final Module Assessment',
            'type' => 'module_assessment',
            'is_locked' => true,
        ]);

        TransactionLog::create([
            'account_id' => Auth::id(),
            'role' => 'teacher',
            'action' => 'created',
            'target_model' => 'Module',
            'description' => "Created Module: {$module->title}",
        ]);

        if ($request->ajax()) {
            $modules = Module::where('teacher_id', Auth::id())
                ->withCount('learningOutcomes')
                ->with('assessment')
                ->orderBy('sort_order')
                ->orderBy('module_id')
                ->get();

            return response()->json([
                'message' => 'Module and root Module Assessment created.',
                'html' => view('teacher.modules._grid', compact('modules'))->render(),
            ]);
        }

        return redirect()->route('teacher.modules.show', $module->module_id)
            ->with('success', 'Module and root Module Assessment created.');
    }

    public function show(string $moduleId): View
    {
        $module = Module::where('teacher_id', Auth::id())
            ->with(['learningOutcomes.quiz.questions', 'assessment.questions'])
            ->findOrFail($moduleId);

        return view('teacher.modules.show', compact('module'));
    }

    public function update(Request $request, string $moduleId)
    {
        $module = Module::where('teacher_id', Auth::id())->findOrFail($moduleId);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $module->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'is_published' => $request->boolean('is_published'),
        ]);

        if ($request->ajax()) {
            return response()->json([
                'message' => 'Module details updated.',
                'title' => $module->title,
                'is_published' => $module->is_published,
            ]);
        }

        return back()->with('success', 'Module updated.');
    }

    public function destroy(Request $request, string $moduleId)
    {
        $module = Module::where('teacher_id', Auth::id())->with('learningOutcomes')->findOrFail($moduleId);

        foreach ($module->learningOutcomes as $lo) {
            if ($lo->pdf_path) {
                Storage::disk('public')->delete($lo->pdf_path);
            }
        }

        $module->delete();

        if ($request->ajax()) {
            $modules = Module::where('teacher_id', Auth::id())
                ->withCount('learningOutcomes')
                ->with('assessment')
                ->orderBy('sort_order')
                ->orderBy('module_id')
                ->get();

            return response()->json([
                'message' => 'Module deleted.',
                'html' => view('teacher.modules._grid', compact('modules'))->render(),
            ]);
        }

        return redirect()->route('teacher.modules.index')->with('success', 'Module deleted.');
    }

    public function storeOutcome(Request $request, string $moduleId)
    {
        $module = Module::where('teacher_id', Auth::id())->findOrFail($moduleId);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30'],
            'title' => ['required', 'string', 'max:255'],
            'pdf_file' => ['nullable', 'file', 'mimes:pdf', 'max:25600'],
        ]);

        $pdfPath = $request->hasFile('pdf_file')
            ? $request->file('pdf_file')->store('pdfs/outcomes', 'public')
            : null;

        $nextOrder = ($module->learningOutcomes()->max('sort_order') ?? 0) + 1;

        $outcome = LearningOutcome::create([
            'module_id' => $module->module_id,
            'code' => $validated['code'],
            'title' => $validated['title'],
            'pdf_path' => $pdfPath,
            'sort_order' => $nextOrder,
        ]);

        Quiz::create([
            'module_id' => $module->module_id,
            'lo_id' => $outcome->lo_id,
            'title' => "LO {$outcome->code}: {$outcome->title} - Quiz",
            'type' => 'outcome_quiz',
            'is_locked' => false,
        ]);

        if ($request->ajax()) {
            $module->load(['learningOutcomes.quiz.questions', 'assessment.questions']);
            return response()->json([
                'message' => "Learning Outcome {$outcome->code} added.",
                'html' => view('teacher.modules._outcomes_and_assessment', compact('module'))->render(),
            ]);
        }

        return back()->with('success', "Learning Outcome {$outcome->code} added.");
    }

    public function updateOutcome(Request $request, string $loId)
    {
        $outcome = LearningOutcome::whereHas('module', fn ($q) => $q->where('teacher_id', Auth::id()))
            ->findOrFail($loId);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30'],
            'title' => ['required', 'string', 'max:255'],
            'pdf_file' => ['nullable', 'file', 'mimes:pdf', 'max:25600'],
        ]);

        if ($request->hasFile('pdf_file')) {
            if ($outcome->pdf_path) {
                Storage::disk('public')->delete($outcome->pdf_path);
            }
            $outcome->pdf_path = $request->file('pdf_file')->store('pdfs/outcomes', 'public');
        }

        $outcome->code = $validated['code'];
        $outcome->title = $validated['title'];
        $outcome->save();

        if ($request->ajax()) {
            $module = Module::with(['learningOutcomes.quiz.questions', 'assessment.questions'])
                ->findOrFail($outcome->module_id);
            return response()->json([
                'message' => "Learning Outcome {$outcome->code} updated.",
                'html' => view('teacher.modules._outcomes_and_assessment', compact('module'))->render(),
            ]);
        }

        return back()->with('success', "Learning Outcome {$outcome->code} updated.");
    }

    public function destroyOutcome(Request $request, string $loId)
    {
        $outcome = LearningOutcome::whereHas('module', fn ($q) => $q->where('teacher_id', Auth::id()))
            ->findOrFail($loId);

        $moduleId = $outcome->module_id;

        if ($outcome->pdf_path) {
            Storage::disk('public')->delete($outcome->pdf_path);
        }

        $outcome->delete();

        if ($request->ajax()) {
            $module = Module::with(['learningOutcomes.quiz.questions', 'assessment.questions'])
                ->findOrFail($moduleId);
            return response()->json([
                'message' => 'Learning Outcome removed.',
                'html' => view('teacher.modules._outcomes_and_assessment', compact('module'))->render(),
            ]);
        }

        return back()->with('success', 'Learning Outcome removed.');
    }
}