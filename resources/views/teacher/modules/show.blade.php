@extends('layouts.teacher')

@section('title', $module->title)
@section('page-title', 'Module Container: ' . $module->title)

@section('content')
<div class="mb-3">
    <a href="{{ route('teacher.modules.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Back to All Modules
    </a>
</div>

<!-- Module Settings Card -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
        <span><i class="bi bi-box-seam me-1 text-warning-emphasis"></i> Module Container Details</span>
        <span class="badge {{ $module->is_published ? 'bg-success' : 'bg-secondary' }}">
            {{ $module->is_published ? 'Published' : 'Hidden Draft' }}
        </span>
    </div>
    <div class="card-body">
        <form id="ajaxModuleUpdateForm" method="POST" action="{{ route('teacher.modules.update', $module->module_id) }}" class="row g-3 align-items-end">
            @csrf
            @method('PUT')
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Module Title</label>
                <input type="text" name="title" value="{{ $module->title }}" class="form-control" required>
            </div>
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Description</label>
                <input type="text" name="description" value="{{ $module->description }}" class="form-control">
            </div>
            <div class="col-md-2 d-flex flex-column gap-2">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_published" value="1" id="modPub" {{ $module->is_published ? 'checked' : '' }}>
                    <label class="form-check-label small" for="modPub">Published</label>
                </div>
                <button type="submit" class="btn btn-bakery btn-sm w-100">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- Learning Outcomes Section -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="fw-bold mb-0"><i class="bi bi-list-nested me-1"></i> Learning Outcomes (1.1, 1.2, 1.3...)</h5>
    <button class="btn btn-bakery btn-sm" data-bs-toggle="modal" data-bs-target="#addOutcomeModal">
        <i class="bi bi-plus-circle me-1"></i> Add Learning Outcome
    </button>
</div>

<div id="moduleContentContainer">
    @include('teacher.modules._outcomes_and_assessment')
</div>

<!-- Add Learning Outcome Modal -->
<div class="modal fade" id="addOutcomeModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="ajaxAddOutcomeForm" method="POST" action="{{ route('teacher.outcomes.store', $module->module_id) }}" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Add Learning Outcome</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Outcome Number / Code</label>
                    <input type="text" name="code" class="form-control" placeholder="e.g., 1.1" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Title</label>
                    <input type="text" name="title" class="form-control" placeholder="e.g., Select, measure and weigh required ingredients" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Lesson PDF File (Optional now, can upload later)</label>
                    <input type="file" name="pdf_file" accept="application/pdf" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-bakery">Add Learning Outcome</button>
            </div>
        </form>
    </div>
</div>
@endsection