<div class="accordion mb-4" id="outcomesAccordion">
    @forelse ($module->learningOutcomes as $index => $lo)
        <div class="accordion-item border-0 shadow-sm mb-3 rounded overflow-hidden">
            <h2 class="accordion-header">
                <button class="accordion-button {{ $index > 0 ? 'collapsed' : '' }} fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#collapseLo{{ $lo->lo_id }}">
                    <span class="badge bg-dark me-2">LO {{ $lo->code }}</span>
                    <span>{{ $lo->title }}</span>
                    <span class="ms-auto me-3 badge {{ $lo->pdf_path ? 'bg-info-subtle text-info-emphasis' : 'bg-warning-subtle text-warning-emphasis' }}">
                        {{ $lo->pdf_path ? 'PDF Attached' : 'No PDF' }}
                    </span>
                </button>
            </h2>
            <div id="collapseLo{{ $lo->lo_id }}" class="accordion-collapse collapse {{ $index === 0 ? 'show' : '' }}" data-bs-parent="#outcomesAccordion">
                <div class="accordion-body bg-white">
                    <!-- Edit Outcome & Upload PDF Form -->
                    <form method="POST" action="{{ route('teacher.outcomes.update', $lo->lo_id) }}" enctype="multipart/form-data" class="ajax-lo-update row g-2 align-items-end pb-3 border-bottom mb-3">
                        @csrf
                        @method('PUT')
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">Code</label>
                            <input type="text" name="code" value="{{ $lo->code }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Learning Outcome Title</label>
                            <input type="text" name="title" value="{{ $lo->title }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Upload / Replace PDF Module</label>
                            <input type="file" name="pdf_file" accept="application/pdf" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary btn-sm w-100">Update LO</button>
                        </div>
                    </form>

                    <!-- Scrollable NetAcad-Style PDF Reader Preview -->
                    @if ($lo->pdf_path)
                        <div class="mb-3 border rounded overflow-hidden">
                            <div class="bg-dark text-white px-3 py-2 small d-flex justify-content-between align-items-center">
                                <span><i class="bi bi-file-earmark-pdf-fill text-danger me-1"></i> Scrollable Lesson Document (LO {{ $lo->code }})</span>
                                <a href="{{ asset('storage/' . $lo->pdf_path) }}" target="_blank" class="text-white-50 text-decoration-none">Open in New Tab <i class="bi bi-box-arrow-up-right"></i></a>
                            </div>
                            <iframe src="{{ asset('storage/' . $lo->pdf_path) }}#toolbar=1" class="w-100 border-0" style="height: 460px;"></iframe>
                        </div>
                    @else
                        <div class="alert alert-light border text-center small text-muted py-4 mb-3">
                            No PDF uploaded for Learning Outcome {{ $lo->code }} yet. Upload a PDF above so students can scroll and read it.
                        </div>
                    @endif

                    <!-- Learning Outcome Quiz Controls & Delete -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2">
                        @if ($lo->quiz)
                            <div class="d-flex align-items-center gap-2">
                                <a href="{{ route('teacher.quizzes.editor', $lo->quiz->quiz_id) }}" class="btn btn-bakery btn-sm">
                                    <i class="bi bi-ui-checks-grid me-1"></i> Open Quiz Editor ({{ $lo->quiz->questions->count() }} Questions)
                                </a>

                                <form method="POST" action="{{ route('teacher.quizzes.toggleLock', $lo->quiz->quiz_id) }}" class="ajax-lock-toggle">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm {{ $lo->quiz->is_locked ? 'btn-warning' : 'btn-outline-secondary' }}">
                                        <i class="bi {{ $lo->quiz->is_locked ? 'bi-lock-fill' : 'bi-unlock' }} me-1"></i>
                                        {{ $lo->quiz->is_locked ? 'Locked' : 'Unlocked' }}
                                    </button>
                                </form>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('teacher.outcomes.destroy', $lo->lo_id) }}" class="ajax-lo-delete">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                <i class="bi bi-trash me-1"></i> Delete LO
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="card border-0 shadow-sm text-center py-4">
            <div class="card-body text-muted small">
                No Learning Outcomes inside this module yet. Click <strong>Add Learning Outcome</strong> to create LO 1.1.
            </div>
        </div>
    @endforelse
</div>

<!-- Root Module Assessment Card -->
@if ($module->assessment)
<div class="card border-0 shadow-sm border-start border-4 border-warning">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <span class="badge bg-warning text-dark mb-1">END-OF-MODULE ASSESSMENT</span>
            <h5 class="fw-bold mb-1">{{ $module->assessment->title }}</h5>
            <p class="text-muted small mb-0">
                Comprehensive assessment covering all Learning Outcomes in this module ({{ $module->assessment->questions->count() }} questions). Students may only submit once.
            </p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <form method="POST" action="{{ route('teacher.quizzes.toggleLock', $module->assessment->quiz_id) }}" class="ajax-lock-toggle">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn {{ $module->assessment->is_locked ? 'btn-warning' : 'btn-outline-success' }}">
                    <i class="bi {{ $module->assessment->is_locked ? 'bi-lock-fill' : 'bi-unlock-fill' }} me-1"></i>
                    {{ $module->assessment->is_locked ? 'Locked' : 'Unlocked' }}
                </button>
            </form>

            <a href="{{ route('teacher.quizzes.editor', $module->assessment->quiz_id) }}" class="btn btn-bakery">
                <i class="bi bi-pencil-square me-1"></i> Edit Module Assessment
            </a>
        </div>
    </div>
</div>
@endif