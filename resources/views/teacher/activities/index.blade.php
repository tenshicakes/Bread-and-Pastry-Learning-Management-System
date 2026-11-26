@extends('layouts.teacher')

@section('title', 'Student Activity')
@section('page-title', 'Real-Time Student Activity Feed')

@section('content')
<div class="card border-0 shadow-sm" id="studentActivityRoot" data-feed-url="{{ route('teacher.activities.feed') }}">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <span class="fw-bold"><i class="bi bi-broadcast-pin text-success me-1"></i> Live Student Actions & Submissions</span>
        <span class="badge bg-success-subtle text-success-emphasis" id="activitySyncStatus">Auto-updating every 10s</span>
    </div>

    <div class="list-group list-group-flush" id="activityFeedList">
        @forelse ($activities as $act)
            <div class="list-group-item py-3 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-3">
                    @if ($act->activity_type === 'submitted_assessment')
                        <span class="badge bg-warning text-dark p-2 rounded-circle"><i class="bi bi-trophy-fill"></i></span>
                    @elseif ($act->activity_type === 'submitted_quiz')
                        <span class="badge bg-success p-2 rounded-circle"><i class="bi bi-check2-circle"></i></span>
                    @else
                        <span class="badge bg-info text-dark p-2 rounded-circle"><i class="bi bi-file-earmark-pdf-fill"></i></span>
                    @endif

                    <div>
                        <div class="fw-bold text-dark small">
                            {{ $act->student->name ?? 'Student' }}
                            <span class="text-muted fw-normal">
                                {{ $act->activity_type === 'viewed_pdf' ? 'opened lesson PDF' : ($act->activity_type === 'submitted_assessment' ? 'submitted Module Assessment' : 'submitted Quiz') }}
                            </span>
                            <span class="text-primary">{{ $act->reference_title }}</span>
                        </div>
                        <div class="text-muted" style="font-size: 0.75rem;">
                            {{ $act->created_at->format('M d, Y h:i:s A') }} ({{ $act->created_at->diffForHumans() }})
                        </div>
                    </div>
                </div>

                @if ($act->score_summary)
                    <span class="badge bg-dark fs-6">{{ $act->score_summary }}</span>
                @else
                    <span class="badge bg-light text-muted border">Reading</span>
                @endif
            </div>
        @empty
            <div class="text-center text-muted py-5 small">No student activity recorded yet.</div>
        @endforelse
    </div>
</div>
@endsection