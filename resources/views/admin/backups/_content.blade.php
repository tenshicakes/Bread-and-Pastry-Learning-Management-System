<div id="backupWorkspaceRoot">
    <!-- Top 3 Action Cards -->
    <div class="row g-4 mb-4">
        <!-- Card 1: Full Database Snapshot -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-bold py-3">
                    <i class="bi bi-database-fill-down text-primary me-1"></i> 1. Full Database Snapshot
                </div>
                <div class="card-body d-flex flex-column justify-content-between">
                    <p class="text-muted small">
                        Generate and download a complete <code>.sql</code> snapshot of all <strong>{{ count($tables) }}</strong> tables in <code>breaddb</code>. Automatically saves a 1-click restore point in your backup history.
                    </p>
                    <button type="button"
                            id="ajaxFullSnapshotBtn"
                            data-url="{{ $isSuperadmin ? route('superadmin.backups.snapshot') : route('admin.backups.snapshot') }}"
                            class="btn btn-primary w-100">
                        <i class="bi bi-cloud-arrow-down-fill me-1"></i> Download Full Snapshot (.sql)
                    </button>
                </div>
            </div>
        </div>

        <!-- Card 2: Backup Selected Tables -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-ui-checks-grid text-info-emphasis me-1"></i> 2. Backup Selected Tables</span>
                    <div class="btn-group btn-group-sm">
                        <button type="button" id="selectAllTablesBtn" class="btn btn-outline-secondary py-0 px-2" style="font-size: 0.72rem;">All</button>
                        <button type="button" id="clearAllTablesBtn" class="btn btn-outline-secondary py-0 px-2" style="font-size: 0.72rem;">Clear</button>
                    </div>
                </div>
                <div class="card-body d-flex flex-column justify-content-between">
                    <form id="ajaxSelectedTablesForm" method="POST" action="{{ $isSuperadmin ? route('superadmin.backups.selected') : route('admin.backups.selected') }}">
                        @csrf
                        <div class="border rounded p-2 mb-3 bg-light" style="max-height: 155px; overflow-y: auto;">
                            @foreach ($tables as $tbl)
                                <div class="form-check form-check-sm">
                                    <input class="form-check-input backup-table-checkbox" type="checkbox" name="tables[]" value="{{ $tbl }}" id="tbl_{{ $tbl }}">
                                    <label class="form-check-label small font-monospace" for="tbl_{{ $tbl }}">{{ $tbl }}</label>
                                </div>
                            @endforeach
                        </div>
                        <button type="submit" class="btn btn-info text-dark fw-semibold w-100">
                            <i class="bi bi-file-earmark-code-fill me-1"></i> Backup Selected Tables
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Card 3: Restore Database via SQL Upload -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-bold py-3">
                    <i class="bi bi-database-fill-up text-warning-emphasis me-1"></i> 3. Restore via .SQL Upload
                </div>
                <div class="card-body d-flex flex-column justify-content-between">
                    <form id="ajaxRestoreUploadForm" method="POST" action="{{ $isSuperadmin ? route('superadmin.backups.restoreUpload') : route('admin.backups.restoreUpload') }}" enctype="multipart/form-data">
                        @csrf
                        <p class="text-muted small mb-2">
                            Upload a valid <code>.sql</code> dump file to restore tables and records into <code>breaddb</code>.
                        </p>
                        <div class="mb-3">
                            <input type="file" name="sql_file" accept=".sql,application/sql,text/plain" class="form-control form-control-sm" required>
                        </div>
                        <button type="submit" class="btn btn-warning text-dark fw-semibold w-100">
                            <i class="bi bi-arrow-repeat me-1"></i> Upload & Restore Database
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Backup & Restore History Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
            <span><i class="bi bi-clock-history text-success me-1"></i> Backup & Restore History (Restore Points)</span>
            <span id="backupHistoryCountBadge" class="badge bg-dark">{{ $histories->count() }} Records</span>
        </div>
        <div id="backupHistoryContainer">
            @include('admin.backups._history_table')
        </div>
    </div>
</div>