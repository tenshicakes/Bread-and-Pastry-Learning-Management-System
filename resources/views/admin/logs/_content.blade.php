<div id="systemLogsRoot" data-url="{{ $isSuperadmin ? route('superadmin.logs.index') : route('admin.logs.index') }}">
    <!-- Filter Bar -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Live Search Logs</label>
                    <input type="text" id="logSearchInput" class="form-control form-control-sm" placeholder="User, IP, action, target, or error text...">
                </div>

                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Role Filter</label>
                    <select id="logRoleFilter" class="form-select form-select-sm">
                        <option value="">All Roles</option>
                        <option value="student">Student</option>
                        <option value="teacher">Teacher</option>
                        <option value="admin">Admin</option>
                        <option value="superadmin">Superadmin</option>
                    </select>
                </div>

                <div class="col-md-3" id="accessEventFilterCol">
                    <label class="form-label small fw-semibold mb-1">Access Event</label>
                    <select id="logEventFilter" class="form-select form-select-sm">
                        <option value="">All Events</option>
                        <option value="login">Sign In</option>
                        <option value="login_2fa">2FA Sign In</option>
                        <option value="logout">Sign Out</option>
                        <option value="failed_login">Failed Login</option>
                    </select>
                </div>

                @if ($isSuperadmin)
                    <div class="col-md-2 d-none" id="errorLevelFilterCol">
                        <label class="form-label small fw-semibold mb-1">Error Level</label>
                        <select id="logLevelFilter" class="form-select form-select-sm">
                            <option value="">All Levels</option>
                            <option value="ERROR">ERROR</option>
                            <option value="CRITICAL">CRITICAL</option>
                            <option value="WARNING">WARNING</option>
                        </select>
                    </div>
                @endif

                <div class="col-md-auto ms-auto d-flex gap-2">
                    <button type="button" id="refreshLogsBtn" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-arrow-clockwise me-1"></i> Refresh
                    </button>

                    @if ($isSuperadmin)
                        <form id="ajaxClearErrorsForm" method="POST" action="{{ route('superadmin.logs.clearErrors') }}" class="d-none">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                <i class="bi bi-trash me-1"></i> Clear Error Log
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <ul class="nav nav-tabs mb-3" id="logsTabNav">
        <li class="nav-item">
            <button type="button" class="nav-link active fw-semibold log-tab-btn" data-tab="access">
                <i class="bi bi-door-open-fill text-success me-1"></i> Access Logs
                <span id="accessLogsCountBadge" class="badge bg-secondary ms-1">{{ $accessLogs->count() }}</span>
            </button>
        </li>
        <li class="nav-item">
            <button type="button" class="nav-link fw-semibold log-tab-btn" data-tab="transactions">
                <i class="bi bi-activity text-primary me-1"></i> Transaction Logs
                <span id="transactionLogsCountBadge" class="badge bg-secondary ms-1">{{ $transactionLogs->count() }}</span>
            </button>
        </li>
        @if ($isSuperadmin)
            <li class="nav-item">
                <button type="button" class="nav-link fw-semibold log-tab-btn" data-tab="errors">
                    <i class="bi bi-bug-fill text-danger me-1"></i> Error Logs
                    <span id="errorLogsCountBadge" class="badge bg-danger ms-1">{{ count($errorLogs) }}</span>
                </button>
            </li>
        @endif
    </ul>

    <!-- Tab Panels -->
    <div class="card border-0 shadow-sm">
        <div id="accessLogsPane" class="log-pane">
            @include('admin.logs._access_table')
        </div>

        <div id="transactionLogsPane" class="log-pane d-none">
            @include('admin.logs._transaction_table')
        </div>

        @if ($isSuperadmin)
            <div id="errorLogsPane" class="log-pane d-none">
                @include('admin.logs._error_table')
            </div>
        @endif
    </div>
</div>