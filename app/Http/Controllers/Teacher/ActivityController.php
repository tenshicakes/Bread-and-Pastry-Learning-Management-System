<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\StudentActivity;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function index(): View
    {
        $activities = StudentActivity::where('teacher_id', Auth::id())
            ->with('student')
            ->latest()
            ->take(50)
            ->get();

        return view('teacher.activities.index', compact('activities'));
    }

    public function feed(): JsonResponse
    {
        $activities = StudentActivity::where('teacher_id', Auth::id())
            ->with('student')
            ->latest()
            ->take(50)
            ->get()
            ->map(fn ($act) => [
                'activity_id' => $act->activity_id,
                'student_name' => $act->student->name ?? 'Unknown Student',
                'student_username' => $act->student->username ?? '',
                'activity_type' => $act->activity_type,
                'reference_title' => $act->reference_title,
                'score_summary' => $act->score_summary,
                'time_ago' => $act->created_at->diffForHumans(),
                'timestamp' => $act->created_at->format('M d, Y h:i:s A'),
            ]);

        return response()->json(['activities' => $activities]);
    }
}