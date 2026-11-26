<div class="row g-4">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold py-3">
                <i class="bi bi-person-plus-fill text-primary me-1"></i> Batch Enroll Students to Teacher
            </div>
            <div class="card-body">
                <form id="ajaxEnrollmentForm" method="POST" action="{{ auth()->user()->isSuperadmin() ? route('superadmin.enrollment.store') : route('admin.enrollment.store') }}">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Select Instructor / Teacher</label>
                        <select name="teacher_id" class="form-select" required>
                            <option value="">-- Choose Teacher --</option>
                            @foreach ($teachers as $teacher)
                                <option value="{{ $teacher->account_id }}">{{ $teacher->name }} ({{ '@' . $teacher->username }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Batch / Section Name</label>
                        <input type="text" name="batch_name" class="form-control" placeholder="e.g., BPP NC II - Batch 2026-A">
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-semibold mb-0">Select Students</label>
                            <button type="button" id="selectAllStudentsBtn" class="btn btn-link btn-sm p-0 text-decoration-none">Select All</button>
                        </div>
                        <div class="border rounded p-2" style="max-height: 240px; overflow-y: auto;">
                            @forelse ($students as $student)
                                <div class="form-check py-1 border-bottom">
                                    <input class="form-check-input student-checkbox" type="checkbox" name="student_ids[]" value="{{ $student->account_id }}" id="stu_{{ $student->account_id }}">
                                    <label class="form-check-label small w-100" for="stu_{{ $student->account_id }}">
                                        <span class="fw-semibold">{{ $student->name }}</span>
                                        <span class="text-muted">({{ $student->email }})</span>
                                    </label>
                                </div>
                            @empty
                                <p class="text-muted small mb-0 p-2">No registered students available.</p>
                            @endforelse
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-check2-circle me-1"></i> Enroll Selected Batch
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-people-fill text-success me-1"></i> Active Class Enrollments</span>
                <span id="enrollmentsCountBadge" class="badge bg-secondary">{{ $enrollments->count() }} Total</span>
            </div>
            <div id="enrollmentsTableContainer">
                @include('admin.enrollment._table')
            </div>
        </div>
    </div>
</div>