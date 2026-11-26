@extends('layouts.student')

@section('title', $module->title)
@section('page-title', $module->title)

@section('content')
<div class="mb-3">
    <a href="{{ route('student.modules.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Back to Modules
    </a>
</div>

<div class="row g-4" id="netacadWorkspace">
    <!-- Left Cisco NetAcad Navigation Sidebar -->
    <div class="col-lg-4 col-xl-3">
        <div class="netacad-sidebar shadow-sm border">
            <div class="p-3 border-bottom bg-light">
                <div class="fw-bold small text-uppercase text-muted">Course Outline</div>
                <div class="fw-bold text-dark text-truncate">{{ $module->title }}</div>
            </div>

            <div class="list-group list-group-flush">
                @foreach ($module->learningOutcomes as $lo)
                    <div class="px-3 py-2 bg-light border-bottom small fw-bold text-dark">
                        LO {{ $lo->code }}: {{ $lo->title }}
                    </div>

                    <!-- Lesson PDF Item -->
                    <div class="list-group-item netacad-nav-item py-2 ps-4"
                         data-pane="pdf"
                         data-lo-id="{{ $lo->lo_id }}"
                         data-title="LO {{ $lo->code }}: {{ $lo->title }}"
                         data-pdf-url="{{ $lo->pdf_path ? asset('storage/' . $lo->pdf_path) : '' }}">
                        <i class="bi bi-file-earmark-pdf text-danger me-2"></i> Read Lesson PDF
                    </div>

                    <!-- Learning Outcome Quiz Item -->
                    @if ($lo->quiz)
                        @php
                            $loAttempts = $attemptsByQuiz->get($lo->quiz->quiz_id);
                            $quizJson = [
                                'quiz_id' => $lo->quiz->quiz_id,
                                'title' => $lo->quiz->title,
                                'type' => $lo->quiz->type,
                                'is_locked' => $lo->quiz->is_locked,
                                'existing_attempt' => $loAttempts ? $loAttempts->first() : null,
                                'questions' => $lo->quiz->questions->map(fn($q) => [
                                    'question_id' => $q->question_id,
                                    'question_text' => $q->question_text,
                                    'media_type' => $q->media_type,
                                    'media_url' => $q->media_path ? asset('storage/' . $q->media_path) : null,
                                    'options' => $q->options->map(fn($o) => [
                                        'option_id' => $o->option_id,
                                        'option_text' => $o->option_text,
                                    ])->values(),
                                ])->values(),
                            ];
                        @endphp
                        <div class="list-group-item netacad-nav-item py-2 ps-4 d-flex justify-content-between align-items-center"
                             data-pane="quiz"
                             data-quiz='@json($quizJson)'>
                            <span>
                                <i class="bi {{ $lo->quiz->is_locked ? 'bi-lock-fill text-warning' : 'bi-ui-checks text-primary' }} me-2"></i>
                                LO {{ $lo->code }} Quiz
                            </span>
                            @if ($loAttempts && $loAttempts->isNotEmpty())
                                <span class="badge bg-success">{{ $loAttempts->max('percentage') }}%</span>
                            @endif
                        </div>
                    @endif
                @endforeach

                <!-- End-of-Module Assessment Item -->
                @if ($module->assessment)
                    @php
                        $assessAttempts = $attemptsByQuiz->get($module->assessment->quiz_id);
                        $assessJson = [
                            'quiz_id' => $module->assessment->quiz_id,
                            'title' => $module->assessment->title,
                            'type' => 'module_assessment',
                            'is_locked' => $module->assessment->is_locked,
                            'existing_attempt' => $assessAttempts ? $assessAttempts->first() : null,
                            'questions' => $module->assessment->questions->map(fn($q) => [
                                'question_id' => $q->question_id,
                                'question_text' => $q->question_text,
                                'media_type' => $q->media_type,
                                'media_url' => $q->media_path ? asset('storage/' . $q->media_path) : null,
                                'options' => $q->options->map(fn($o) => [
                                    'option_id' => $o->option_id,
                                    'option_text' => $o->option_text,
                                ])->values(),
                            ])->values(),
                        ];
                    @endphp
                    <div class="px-3 py-2 bg-warning-subtle border-top border-bottom small fw-bold text-dark">
                        FINAL MODULE ASSESSMENT
                    </div>
                    <div class="list-group-item netacad-nav-item py-3 ps-3 d-flex justify-content-between align-items-center"
                         data-pane="quiz"
                         data-quiz='@json($assessJson)'>
                        <span class="fw-semibold">
                            <i class="bi {{ $module->assessment->is_locked ? 'bi-lock-fill text-danger' : 'bi-trophy-fill text-warning-emphasis' }} me-2"></i>
                            Start Module Assessment
                        </span>
                        @if ($assessAttempts && $assessAttempts->isNotEmpty())
                            <span class="badge bg-dark">{{ $assessAttempts->first()->percentage }}%</span>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Main Right Content Pane -->
    <div class="col-lg-8 col-xl-9">
        <!-- Pane 1: Scrollable PDF Reader -->
        <div id="pdfViewerPane" class="workspace-pane card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold" id="pdfPaneTitle">Lesson Reader</h6>
                <a href="#" id="pdfNewTabBtn" target="_blank" class="btn btn-outline-secondary btn-sm d-none">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Fullscreen PDF
                </a>
            </div>
            <div class="card-body p-0">
                <iframe id="pdfIframe" src="" class="w-100 border-0 d-none" style="height: 75vh;"></iframe>
                <div id="pdfEmptyNotice" class="text-center py-5 text-muted d-none">
                    <i class="bi bi-file-earmark-x display-4"></i>
                    <p class="mt-2 mb-0">No PDF document has been uploaded for this Learning Outcome yet.</p>
                </div>
            </div>
        </div>

        <!-- Pane 2: One-Question-at-a-Time Card Quiz & Assessment Player -->
        <div id="quizPlayerPane" class="workspace-pane card border-0 shadow-sm d-none">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold" id="quizTitleHeading">Quiz</h5>
            </div>

            <div class="card-body p-4">
                <!-- Locked Notice -->
                <div id="quizLockedAlert" class="alert alert-warning d-none">
                    <i class="bi bi-lock-fill me-1"></i> <strong>Locked:</strong> Your instructor has locked this quiz/assessment. Check back later once unlocked.
                </div>

                <!-- Single-Attempt Completed Notice -->
                <div id="quizAlreadyTakenAlert" class="alert alert-info d-none">
                    <h6 class="fw-bold"><i class="bi bi-check-circle-fill me-1"></i> Module Assessment Already Completed</h6>
                    <p class="mb-1 small">Per assessment policy, you can only answer a Module Assessment once.</p>
                    <div class="fw-bold">Recorded Score: <span id="alreadyTakenScore" class="badge bg-dark fs-6"></span></div>
                </div>

                <!-- Empty Quiz Notice -->
                <div id="quizNoQuestionsAlert" class="alert alert-secondary d-none">
                    No questions have been added to this quiz yet.
                </div>

                <!-- Active 1-by-1 Question Stage -->
                <div id="quizActiveStage" class="d-none">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge bg-dark px-3 py-2" id="questionCounterBadge">Question 1 of 1</span>
                    </div>
                    <div class="progress mb-4" style="height: 6px;">
                        <div id="quizProgressBar" class="progress-bar bg-success" style="width: 0%;"></div>
                    </div>

                    <div id="questionMediaContainer" class="text-center"></div>

                    <h5 class="fw-bold text-dark mb-4" id="questionPromptText"></h5>

                    <!-- Clickable Answer Cards Grid -->
                    <div class="row g-3 mb-4" id="studentOptionCards"></div>

                    <!-- Back / Next / Submit Controls -->
                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <button type="button" id="prevQuestionBtn" class="btn btn-outline-secondary px-4">
                            <i class="bi bi-arrow-left me-1"></i> Back
                        </button>

                        <button type="button" id="nextQuestionBtn" class="btn btn-bakery px-4">
                            Next <i class="bi bi-arrow-right ms-1"></i>
                        </button>

                        <button type="button" id="submitQuizBtn" class="btn btn-success px-4 d-none">
                            <i class="bi bi-check2-circle me-1"></i> Submit Answers
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Score Result Modal -->
<div class="modal fade" id="quizScoreModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-award-fill text-warning me-2"></i> Assessment Results</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center p-4">
                <div class="text-muted small mb-1" id="modalQuizTitle"></div>
                <div class="display-4 fw-bold text-dark my-2" id="modalScorePercentage">0%</div>
                <div class="mb-3"><span id="modalStatusBadge" class="badge bg-success">PASSED</span></div>

                <div class="row g-2 bg-light rounded p-3 border text-center">
                    <div class="col-4">
                        <div class="small text-muted">Correct</div>
                        <div class="fw-bold text-success fs-5" id="modalCorrectCount">0</div>
                    </div>
                    <div class="col-4 border-start border-end">
                        <div class="small text-muted">Wrong</div>
                        <div class="fw-bold text-danger fs-5" id="modalWrongCount">0</div>
                    </div>
                    <div class="col-4">
                        <div class="small text-muted">Total Items</div>
                        <div class="fw-bold text-dark fs-5" id="modalTotalCount">0</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-bakery px-4" data-bs-dismiss="modal">Continue Learning</button>
            </div>
        </div>
    </div>
</div>
@endsection