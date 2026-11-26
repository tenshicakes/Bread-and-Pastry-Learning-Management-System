@extends('layouts.teacher')

@section('title', 'Modules & Quizzes')
@section('page-title', 'Module Editor')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <p class="text-muted mb-0 small">Organize your Bread & Pastry Production curriculum into Modules, Learning Outcomes (1.1, 1.2...), PDFs, and Quizzes.</p>
    </div>
    <button class="btn btn-bakery" data-bs-toggle="modal" data-bs-target="#createModuleModal">
        <i class="bi bi-plus-lg me-1"></i> New Module
    </button>
</div>

<div class="row g-4" id="teacherModulesGrid">
    @include('teacher.modules._grid')
</div>

<!-- Create Module Modal -->
<div class="modal fade" id="createModuleModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="ajaxCreateModuleForm" method="POST" action="{{ route('teacher.modules.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Create New Module</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Module Title</label>
                    <input type="text" name="title" class="form-control" placeholder="e.g., Module 1: Prepare and Produce Bakery Products" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Description</label>
                    <textarea name="description" rows="3" class="form-control" placeholder="Brief summary of competencies covered..."></textarea>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_published" value="1" id="pubSwitch" checked>
                    <label class="form-check-label" for="pubSwitch">Publish immediately to enrolled students</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-bakery">Create Module</button>
            </div>
        </form>
    </div>
</div>
@endsection