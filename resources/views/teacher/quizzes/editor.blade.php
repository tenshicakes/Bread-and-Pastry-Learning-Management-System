@extends('layouts.teacher')

@section('title', 'Quiz Editor - ' . $quiz->title)
@section('page-title', $quiz->type === 'module_assessment' ? 'Module Assessment Editor' : 'Learning Outcome Quiz Editor')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <a href="{{ route('teacher.modules.show', $quiz->module_id) }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Back to {{ $quiz->module->title }}
    </a>

    <span class="badge {{ $quiz->type === 'module_assessment' ? 'bg-warning text-dark' : 'bg-info text-dark' }} px-3 py-2">
        {{ $quiz->type === 'module_assessment' ? 'ROOT MODULE ASSESSMENT (1 Attempt Limit)' : 'LO ' . ($quiz->learningOutcome->code ?? '') . ' QUIZ' }}
    </span>
</div>

<!-- Quiz Title & Lock Bar -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="POST" action="{{ route('teacher.quizzes.update', $quiz->quiz_id) }}" class="ajax-quiz-settings-form row g-3 align-items-end">
            @csrf
            @method('PUT')
            <div class="col-md-7">
                <label class="form-label small fw-semibold">Quiz / Assessment Title</label>
                <input type="text" name="title" value="{{ $quiz->title }}" class="form-control" required>
            </div>
            <div class="col-md-3">
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="is_locked" value="1" id="quizLockSwitch" {{ $quiz->is_locked ? 'checked' : '' }}>
                    <label class="form-check-label fw-semibold small" id="quizLockSwitchLabel" for="quizLockSwitch">
                        {{ $quiz->is_locked ? 'Locked from Students' : 'Unlocked for Students' }}
                    </label>
                </div>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">Save Settings</button>
            </div>
        </form>
    </div>
</div>

<div id="quizEditorWorkspace">
    @include('teacher.quizzes._workspace')
</div>
@endsection