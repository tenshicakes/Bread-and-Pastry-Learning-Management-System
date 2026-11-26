@forelse ($modules as $module)
    <div class="col-md-6 col-xl-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex flex-column">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="badge {{ $module->is_published ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' }}">
                        {{ $module->is_published ? 'Published' : 'Draft' }}
                    </span>
                    <span class="badge bg-light text-dark border">
                        {{ $module->learning_outcomes_count }} Learning Outcomes
                    </span>
                </div>

                <h5 class="fw-bold text-dark mb-2">{{ $module->title }}</h5>
                <p class="text-muted small flex-grow-1">
                    {{ $module->description ?: 'No description provided for this module.' }}
                </p>

                <div class="border-top pt-3 mt-2 d-flex justify-content-between align-items-center">
                    <a href="{{ route('teacher.modules.show', $module->module_id) }}" class="btn btn-bakery btn-sm">
                        <i class="bi bi-folder2-open me-1"></i> Open Container
                    </a>

                    <form method="POST" action="{{ route('teacher.modules.destroy', $module->module_id) }}" class="ajax-module-delete">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger btn-sm">
                            <i class="bi bi-trash"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@empty
    <div class="col-12">
        <div class="card border-0 shadow-sm text-center py-5">
            <div class="card-body">
                <i class="bi bi-journal-plus display-4 text-muted"></i>
                <h5 class="mt-3 fw-bold">No Modules Created Yet</h5>
                <p class="text-muted small">Click "New Module" to create your first Bread & Pastry Production unit.</p>
            </div>
        </div>
    </div>
@endforelse