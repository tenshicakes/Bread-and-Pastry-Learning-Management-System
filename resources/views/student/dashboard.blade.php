@extends('layouts.student')

@section('title', 'Student Dashboard')
@section('page-title', 'My Learning Dashboard')

@section('content')
<!-- Performance Summary Metrics -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-semibold">Assigned Instructors</div>
                    <div class="fs-3 fw-bold">{{ $stats['enrolled_teachers'] }}</div>
                </div>
                <span class="badge bg-primary-subtle text-primary p-3 rounded-circle"><i class="bi bi-person-badge fs-4"></i></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-semibold">Available Modules</div>
                    <div class="fs-3 fw-bold">{{ $stats['available_modules'] }}</div>
                </div>
                <span class="badge bg-warning-subtle text-warning-emphasis p-3 rounded-circle"><i class="bi bi-book fs-4"></i></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-semibold">Quizzes Completed</div>
                    <div class="fs-3 fw-bold">{{ $stats['quizzes_taken'] }}</div>
                </div>
                <span class="badge bg-info-subtle text-info-emphasis p-3 rounded-circle"><i class="bi bi-check2-circle fs-4"></i></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-semibold">Overall Average</div>
                    <div class="fs-3 fw-bold text-success">{{ $stats['average_score'] }}%</div>
                </div>
                <span class="badge bg-success-subtle text-success p-3 rounded-circle"><i class="bi bi-award fs-4"></i></span>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Synced Teacher Announcements -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-megaphone-fill text-danger me-1"></i> Instructor Announcements</span>
                <span class="badge bg-secondary">{{ $announcements->count() }}</span>
            </div>
            <div class="card-body">
                @forelse ($announcements as $ann)
                    <div class="border rounded p-3 mb-3 bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <h6 class="fw-bold text-dark mb-0">{{ $ann->title }}</h6>
                            <span class="badge bg-warning-subtle text-warning-emphasis">{{ $ann->teacher->name }}</span>
                        </div>
                        <div class="text-muted mb-2" style="font-size: 0.75rem;">
                            {{ $ann->created_at->format('M d, Y h:i A') }}
                        </div>
                        <p class="mb-0 small text-dark" style="white-space: pre-line;">{{ $ann->body }}</p>
                    </div>
                @empty
                    <p class="text-muted small text-center py-4 mb-0">No announcements from your instructors yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Recent Quiz Scores -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-clock-history text-primary me-1"></i> Recent Quiz Results</span>
                <a href="{{ route('student.performance.index') }}" class="small text-decoration-none">View Full Report</a>
            </div>
            <div class="list-group list-group-flush">
                @forelse ($recentAttempts as $att)
                    <div class="list-group-item py-3 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold small text-dark">{{ $att->quiz->title ?? 'Quiz' }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">{{ $att->submitted_at->format('M d, Y h:i A') }}</div>
                        </div>
                        <span class="badge {{ $att->percentage >= 75 ? 'bg-success' : 'bg-danger' }} fs-6">
                            {{ number_format($att->percentage, 0) }}%
                        </span>
                    </div>
                @empty
                    <div class="text-center text-muted py-4 small">No quizzes taken yet. Head to <strong>My Modules</strong> to start!</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection