@extends('layouts.teacher')

@section('title', 'Teacher Dashboard')
@section('page-title', 'Instructor Dashboard & Live Analytics')

@section('content')
<!-- KPI Summary Row -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold">Enrolled Students</div>
                    <div class="fs-3 fw-bold text-dark">{{ $stats['enrolled_students'] }}</div>
                </div>
                <span class="badge bg-primary-subtle text-primary p-3 rounded-circle"><i class="bi bi-people-fill fs-4"></i></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold">Active Modules</div>
                    <div class="fs-3 fw-bold text-dark">{{ $stats['total_modules'] }}</div>
                </div>
                <span class="badge bg-warning-subtle text-warning-emphasis p-3 rounded-circle"><i class="bi bi-journal-bookmark-fill fs-4"></i></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold">Total Quiz Submissions</div>
                    <div class="fs-3 fw-bold text-dark">{{ $stats['total_attempts'] }}</div>
                </div>
                <span class="badge bg-info-subtle text-info-emphasis p-3 rounded-circle"><i class="bi bi-check2-square fs-4"></i></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold">Class Average Score</div>
                    <div class="fs-3 fw-bold text-success">{{ $stats['average_score'] }}%</div>
                </div>
                <span class="badge bg-success-subtle text-success p-3 rounded-circle"><i class="bi bi-graph-up-arrow fs-4"></i></span>
            </div>
        </div>
    </div>
</div>

<!-- 4 Real-Time Charts Grid -->
<div class="row g-4 mb-4" id="teacherChartsRoot" data-chart-url="{{ route('teacher.dashboard.chartData') }}" data-initial-charts='@json($charts)'>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold small"><i class="bi bi-bar-chart-fill text-primary me-1"></i> Average Score per Learning Outcome (%)</span>
                <span class="badge bg-light text-muted border">Live</span>
            </div>
            <div class="card-body">
                <canvas id="teacherBarChart" height="190"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold small"><i class="bi bi-graph-up text-success me-1"></i> Quiz & Assessment Submissions (Last 7 Days)</span>
                <span class="badge bg-light text-muted border">Live</span>
            </div>
            <div class="card-body">
                <canvas id="teacherLineChart" height="190"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold small"><i class="bi bi-pie-chart-fill text-warning-emphasis me-1"></i> Module Assessment Completion Status</span>
                <span class="badge bg-light text-muted border">Live</span>
            </div>
            <div class="card-body d-flex justify-content-center">
                <div style="max-width: 280px; width: 100%;">
                    <canvas id="teacherPieChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold small"><i class="bi bi-circle-half text-info-emphasis me-1"></i> Grade Distribution Brackets</span>
                <span class="badge bg-light text-muted border">Live</span>
            </div>
            <div class="card-body d-flex justify-content-center">
                <div style="max-width: 280px; width: 100%;">
                    <canvas id="teacherDoughnutChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Announcement Editor & Synced Feed -->
<div class="row g-4">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold py-3">
                <i class="bi bi-megaphone-fill text-danger me-1"></i> Post Class Announcement
            </div>
            <div class="card-body">
                <form id="ajaxAnnouncementForm" method="POST" action="{{ route('teacher.announcements.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Announcement Title</label>
                        <input type="text" name="title" class="form-control" placeholder="e.g., Baking Lab Schedule & Assessment Reminder" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Message Body</label>
                        <textarea name="body" rows="4" class="form-control" placeholder="Write instructions or updates for your enrolled students..." required></textarea>
                    </div>
                    <button type="submit" class="btn btn-bakery w-100">
                        <i class="bi bi-send-fill me-1"></i> Publish to Students
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-broadcast text-primary me-1"></i> Active Announcements (Synced to Enrolled Students)</span>
                <span id="announcementsCountBadge" class="badge bg-secondary">{{ $announcements->count() }}</span>
            </div>
            <div class="card-body">
                <div id="announcementsListContainer">
                    @include('teacher.dashboard._announcements')
                </div>
            </div>
        </div>
    </div>
</div>
@endsection