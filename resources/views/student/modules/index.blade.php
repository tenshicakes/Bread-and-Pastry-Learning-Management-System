@extends('layouts.student')

@section('title', 'My Modules')
@section('page-title', 'Bread & Pastry Production Modules')

@section('content')
<div class="row g-4">
    @forelse ($modules as $module)
        @php
            $loCount = $module->learningOutcomes->count();
            $completedLos = $module->learningOutcomes->filter(fn($lo) => $lo->quiz && in_array($lo->quiz->quiz_id, $completedQuizIds))->count();
            $assessmentDone = $module->assessment && in_array($module->assessment->quiz_id, $completedQuizIds);
        @endphp
        <div class="col-md-6 col-xl-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge bg-warning-subtle text-warning-emphasis">
                            <i class="bi bi-person-workspace me-1"></i> {{ $module->teacher->name }}
                        </span>
                        @if ($assessmentDone)
                            <span class="badge bg-success"><i class="bi bi-patch-check-fill me-1"></i> Assessed</span>
                        @endif
                    </div>

                    <h5 class="fw-bold text-dark mb-2">{{ $module->title }}</h5>
                    <p class="text-muted small flex-grow-1">
                        {{ $module->description ?: 'Open this module to read the Learning Outcome PDFs and complete the assessments.' }}
                    </p>

                    <div class="bg-light rounded p-2 mb-3 small d-flex justify-content-between">
                        <span><i class="bi bi-list-check me-1"></i> {{ $loCount }} Learning Outcomes</span>
                        <span class="fw-semibold text-success">{{ $completedLos }}/{{ $loCount }} Quizzes Done</span>
                    </div>

                    <a href="{{ route('student.modules.show', $module->module_id) }}" class="btn btn-bakery w-100">
                        <i class="bi bi-book-half me-1"></i> Launch Course Workspace
                    </a>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="card border-0 shadow-sm text-center py-5">
                <div class="card-body">
                    <i class="bi bi-journal-x display-4 text-muted"></i>
                    <h5 class="mt-3 fw-bold">No Modules Available Yet</h5>
                    <p class="text-muted small mb-0">Once an Admin enrolls you under an instructor and they publish modules, they will appear here.</p>
                </div>
            </div>
        </div>
    @endforelse
</div>
@endsection