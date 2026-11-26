@extends('layouts.student')

@section('title', 'My Performance')
@section('page-title', 'Competency & Grade Performance Report')

@section('content')
<!-- Weakest Topic Review Alert -->
@if (count($weakOutcomes) > 0)
    <div class="card border-0 shadow-sm border-start border-4 border-warning mb-4">
        <div class="card-body">
            <h6 class="fw-bold text-dark mb-2"><i class="bi bi-lightbulb-fill text-warning me-1"></i> Recommended Topics for Review (Below 75%)</h6>
            <div class="d-flex flex-wrap gap-2">
                @foreach ($weakOutcomes as $weak)
                    <a href="{{ route('student.modules.show', $weak['module_id']) }}" class="btn btn-sm btn-outline-dark">
                        Review LO {{ $weak['lo_code'] }}: {{ $weak['lo_title'] }} ({{ $weak['score'] }}%)
                    </a>
                @endforeach
            </div>
        </div>
    </div>
@endif

@forelse ($moduleReports as $report)
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="fw-bold mb-0 text-dark">{{ $report['module']->title }}</h5>
                <small class="text-muted">Instructor: {{ $report['module']->teacher->name }}</small>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="text-end">
                    <div class="small text-muted">Calculated Module Grade</div>
                    <span class="fs-5 fw-bold {{ $report['final_grade'] >= 75 ? 'text-success' : 'text-danger' }}">
                        {{ number_format($report['final_grade'], 2) }}%
                    </span>
                </div>
                <a href="{{ route('student.modules.show', $report['module']->module_id) }}" class="btn btn-bakery btn-sm">Open Module</a>
            </div>
        </div>

        <div class="card-body">
            <!-- Competency Mastery Progress Bar -->
            <div class="mb-3">
                <div class="d-flex justify-content-between small fw-semibold mb-1">
                    <span>Learning Outcome Quiz Completion</span>
                    <span>{{ $report['mastery_pct'] }}%</span>
                </div>
                <div class="progress" style="height: 8px;">
                    <div class="progress-bar bg-success" style="width: {{ $report['mastery_pct'] }}%;"></div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Competency / Assessment</th>
                            <th class="text-center">Attempts</th>
                            <th class="text-center">Best Score</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['lo_rows'] as $loRow)
                            <tr>
                                <td><strong>LO {{ $loRow['code'] }}:</strong> {{ $loRow['title'] }}</td>
                                <td class="text-center">{{ $loRow['attempts_count'] }}</td>
                                <td class="text-center fw-bold">{{ $loRow['score'] !== null ? number_format($loRow['score'], 1) . '%' : 'Not Attempted' }}</td>
                                <td class="text-center">
                                    @if ($loRow['score'] === null)
                                        <span class="badge bg-secondary">Pending</span>
                                    @elseif ($loRow['score'] >= 75)
                                        <span class="badge bg-success">Competent</span>
                                    @else
                                        <span class="badge bg-danger">Needs Review</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        <tr class="table-warning">
                            <td><strong>End-of-Module Final Assessment (60% Weight)</strong></td>
                            <td class="text-center">{{ $report['assess_score'] !== null ? '1 / 1' : '0 / 1' }}</td>
                            <td class="text-center fw-bold">{{ $report['assess_score'] !== null ? number_format($report['assess_score'], 1) . '%' : 'Not Attempted' }}</td>
                            <td class="text-center">
                                @if ($report['assess_score'] === null)
                                    <span class="badge bg-secondary">Pending</span>
                                @elseif ($report['assess_score'] >= 75)
                                    <span class="badge bg-success">PASSED</span>
                                @else
                                    <span class="badge bg-danger">FAILED</span>
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@empty
    <div class="card border-0 shadow-sm text-center py-5">
        <div class="card-body text-muted">No modules enrolled yet.</div>
    </div>
@endforelse
@endsection