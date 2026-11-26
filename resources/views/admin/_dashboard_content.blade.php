<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-semibold">Registered Students</div>
                    <div class="fs-3 fw-bold">{{ $stats['total_students'] }}</div>
                </div>
                <span class="badge bg-primary-subtle text-primary p-3 rounded-circle"><i class="bi bi-mortarboard-fill fs-4"></i></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-semibold">Registered Teachers</div>
                    <div class="fs-3 fw-bold">{{ $stats['total_teachers'] }}</div>
                </div>
                <span class="badge bg-warning-subtle text-warning-emphasis p-3 rounded-circle"><i class="bi bi-person-workspace fs-4"></i></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-semibold">Active Class Enrollments</div>
                    <div class="fs-3 fw-bold">{{ $stats['total_enrollments'] }}</div>
                </div>
                <span class="badge bg-success-subtle text-success p-3 rounded-circle"><i class="bi bi-diagram-3-fill fs-4"></i></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-semibold">Total Course Modules</div>
                    <div class="fs-3 fw-bold">{{ $stats['total_modules'] }}</div>
                </div>
                <span class="badge bg-info-subtle text-info-emphasis p-3 rounded-circle"><i class="bi bi-journal-richtext fs-4"></i></span>
            </div>
        </div>
    </div>
</div>

<div class="row g-4" id="adminChartsRoot"
     data-chart-url="{{ auth()->user()->isSuperadmin() ? route('superadmin.dashboard.chartData') : route('admin.dashboard.chartData') }}"
     data-initial-charts='@json($charts)'>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold small py-3">
                <i class="bi bi-bar-chart-fill text-primary me-1"></i> Enrolled Students per Teacher
            </div>
            <div class="card-body">
                <canvas id="adminBarChart" height="190"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold small py-3">
                <i class="bi bi-graph-up text-success me-1"></i> Daily Quiz & Assessment Submissions (Last 7 Days)
            </div>
            <div class="card-body">
                <canvas id="adminLineChart" height="190"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold small py-3">
                <i class="bi bi-pie-chart-fill text-warning-emphasis me-1"></i> Active Accounts by Role
            </div>
            <div class="card-body d-flex justify-content-center">
                <div style="max-width: 280px; width: 100%;">
                    <canvas id="adminPieChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold small py-3">
                <i class="bi bi-circle-half text-info-emphasis me-1"></i> System-Wide Pass vs. Fail Ratio
            </div>
            <div class="card-body d-flex justify-content-center">
                <div style="max-width: 280px; width: 100%;">
                    <canvas id="adminDoughnutChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>