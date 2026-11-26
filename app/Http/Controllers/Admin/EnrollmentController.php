<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\TeacherStudent;
use App\Models\TransactionLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnrollmentController extends Controller
{
    public function index()
    {
        $teachers = Account::where('role', 'teacher')->orderBy('name')->get();
        $students = Account::where('role', 'student')->orderBy('name')->get();
        $enrollments = $this->fetchEnrollments();

        $viewName = Auth::user()->isSuperadmin()
            ? 'superadmin.enrollment.index'
            : 'admin.enrollment.index';

        return view($viewName, compact('teachers', 'students', 'enrollments'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'teacher_id' => ['required', 'exists:accounts,account_id'],
            'batch_name' => ['nullable', 'string', 'max:100'],
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['exists:accounts,account_id'],
        ]);

        $teacher = Account::where('role', 'teacher')->findOrFail($validated['teacher_id']);
        $enrolledCount = 0;

        foreach ($validated['student_ids'] as $studentId) {
            $record = TeacherStudent::firstOrCreate(
                [
                    'teacher_id' => $teacher->account_id,
                    'student_id' => $studentId,
                ],
                [
                    'batch_name' => $validated['batch_name'] ?? 'Default Batch',
                    'enrolled_by' => Auth::id(),
                ]
            );

            if ($record->wasRecentlyCreated) {
                $enrolledCount++;
            }
        }

        TransactionLog::create([
            'account_id' => Auth::id(),
            'role' => Auth::user()->role,
            'action' => 'enrolled',
            'target_model' => 'TeacherStudent',
            'description' => "Enrolled {$enrolledCount} student(s) under Teacher {$teacher->name} (Batch: " . ($validated['batch_name'] ?? 'Default Batch') . ").",
        ]);

        if ($request->ajax()) {
            $enrollments = $this->fetchEnrollments();
            return response()->json([
                'message' => "{$enrolledCount} new student(s) enrolled to {$teacher->name}.",
                'count' => $enrollments->count(),
                'html' => view('admin.enrollment._table', compact('enrollments'))->render(),
            ]);
        }

        return back()->with('success', "{$enrolledCount} new student(s) enrolled to {$teacher->name}.");
    }

    public function destroy(Request $request, string $enrollmentId)
    {
        $enrollment = TeacherStudent::findOrFail($enrollmentId);
        $enrollment->delete();

        TransactionLog::create([
            'account_id' => Auth::id(),
            'role' => Auth::user()->role,
            'action' => 'deleted',
            'target_model' => 'TeacherStudent',
            'description' => "Removed enrollment record #{$enrollmentId}.",
        ]);

        if ($request->ajax()) {
            $enrollments = $this->fetchEnrollments();
            return response()->json([
                'message' => 'Student removed from teacher class.',
                'count' => $enrollments->count(),
                'html' => view('admin.enrollment._table', compact('enrollments'))->render(),
            ]);
        }

        return back()->with('success', 'Student removed from teacher class.');
    }

    private function fetchEnrollments()
    {
        return TeacherStudent::query()
            ->join('accounts as teachers', 'teacher_student.teacher_id', '=', 'teachers.account_id')
            ->join('accounts as students', 'teacher_student.student_id', '=', 'students.account_id')
            ->select(
                'teacher_student.*',
                'teachers.name as teacher_name',
                'teachers.username as teacher_username',
                'students.name as student_name',
                'students.username as student_username',
                'students.email as student_email'
            )
            ->orderByDesc('teacher_student.created_at')
            ->get();
    }
}