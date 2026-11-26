<div class="table-responsive">
    <table class="table table-hover align-middle mb-0 small">
        <thead class="table-light">
            <tr>
                <th>Batch</th>
                <th>Teacher</th>
                <th>Student</th>
                <th class="text-end">Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($enrollments as $row)
                <tr>
                    <td><span class="badge bg-info-subtle text-info-emphasis">{{ $row->batch_name ?? 'Default' }}</span></td>
                    <td class="fw-semibold">{{ $row->teacher_name }}</td>
                    <td>
                        <div>{{ $row->student_name }}</div>
                        <div class="text-muted" style="font-size: 0.75rem;">{{ $row->student_email }}</div>
                    </td>
                    <td class="text-end">
                        <form method="POST" class="ajax-enrollment-delete" action="{{ auth()->user()->isSuperadmin() ? route('superadmin.enrollment.destroy', $row->enrollment_id) : route('admin.enrollment.destroy', $row->enrollment_id) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center text-muted py-4">No students enrolled yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>