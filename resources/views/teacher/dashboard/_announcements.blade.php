@forelse ($announcements as $ann)
    <div class="border rounded p-3 mb-3 bg-light">
        <div class="d-flex justify-content-between align-items-start">
            <h6 class="fw-bold mb-1 text-dark">{{ $ann->title }}</h6>
            <form method="POST" action="{{ route('teacher.announcements.destroy', $ann->announcement_id) }}" class="ajax-announcement-delete">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2"><i class="bi bi-trash"></i></button>
            </form>
        </div>
        <div class="text-muted mb-2" style="font-size: 0.75rem;">
            <i class="bi bi-clock me-1"></i> Posted {{ $ann->created_at->format('M d, Y h:i A') }}
        </div>
        <p class="mb-0 small text-dark" style="white-space: pre-line;">{{ $ann->body }}</p>
    </div>
@empty
    <p class="text-muted small text-center py-4 mb-0">No announcements posted yet.</p>
@endforelse