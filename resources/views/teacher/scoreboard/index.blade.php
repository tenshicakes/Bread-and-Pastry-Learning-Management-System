@extends('layouts.teacher')

@section('title', 'Student Scoreboard')
@section('page-title', 'Student Performance Scoreboard')

@section('content')
<!-- Real-Time Non-Overriding Filter Bar -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form id="scoreboardFilterForm" data-url="{{ route('teacher.scoreboard.index') }}" data-pdf-base="{{ route('teacher.scoreboard.pdf') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Live Search Student</label>
                <input type="text" name="search" id="scoreboardSearchInput" value="{{ $filters['search'] }}" class="form-control form-control-sm" placeholder="Type name, username, or email...">
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Module</label>
                <select name="module_id" class="form-select form-select-sm scoreboard-live-filter">
                    @foreach ($modules as $mod)
                        <option value="{{ $mod->module_id }}" {{ (string) $filters['module_id'] === (string) $mod->module_id ? 'selected' : '' }}>
                            {{ $mod->title }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Batch</label>
                <select name="batch" class="form-select form-select-sm scoreboard-live-filter">
                    <option value="">All Batches</option>
                    @foreach ($batches as $batch)
                        <option value="{{ $batch }}" {{ $filters['batch'] === $batch ? 'selected' : '' }}>{{ $batch }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-1">
                <label class="form-label small fw-semibold mb-1">Status</label>
                <select name="status" class="form-select form-select-sm scoreboard-live-filter">
                    <option value="">All</option>
                    <option value="passed" {{ $filters['status'] === 'passed' ? 'selected' : '' }}>Passed</option>
                    <option value="failed" {{ $filters['status'] === 'failed' ? 'selected' : '' }}>Failed</option>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">From Date/Time</label>
                <input type="datetime-local" name="date_from" value="{{ $filters['date_from'] }}" class="form-control form-control-sm scoreboard-live-filter">
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">To Date/Time</label>
                <input type="datetime-local" name="date_to" value="{{ $filters['date_to'] }}" class="form-control form-control-sm scoreboard-live-filter">
            </div>

            <div class="col-12 d-flex justify-content-between align-items-center pt-2 border-top mt-3">
                <div class="small text-muted">
                    <strong>Grading Formula:</strong> 40% Learning Outcomes Average + 60% Module Assessment (Passing: 75%)
                    <span id="scoreboardSyncSpinner" class="spinner-border spinner-border-sm text-primary ms-2 d-none"></span>
                </div>
                <a id="exportFilteredPdfBtn" href="{{ route('teacher.scoreboard.pdf', request()->query()) }}" class="btn btn-danger btn-sm">
                    <i class="bi bi-file-earmark-pdf-fill me-1"></i> Export Filtered PDF
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Scoreboard Table -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <span class="fw-bold" id="scoreboardModuleHeading">
            {{ $selectedModule ? $selectedModule->title : 'No Module Selected' }}
        </span>
        <span class="badge bg-dark" id="scoreboardCountBadge">{{ count($rows) }} Student(s)</span>
    </div>

    <div id="scoreboardTableContainer">
        @include('teacher.scoreboard._table')
    </div>
</div>
@endsection