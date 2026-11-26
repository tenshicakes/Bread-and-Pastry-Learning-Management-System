<!-- Per-Question Navigation Bar -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body d-flex flex-wrap align-items-center gap-2">
        <span class="small fw-bold text-muted me-2">Questions ({{ $quiz->questions->count() }}):</span>

        @foreach ($quiz->questions as $idx => $q)
            <a href="{{ route('teacher.quizzes.editor', ['quizId' => $quiz->quiz_id, 'question' => $q->question_id]) }}"
               class="ajax-question-nav btn btn-sm question-nav-pill {{ $activeQuestion && $activeQuestion->question_id === $q->question_id ? 'btn-bakery' : 'btn-outline-secondary' }}">
                Q{{ $idx + 1 }}
            </a>
        @endforeach

        <a href="{{ route('teacher.quizzes.editor', $quiz->quiz_id) }}"
           class="ajax-question-nav btn btn-sm {{ !$activeQuestion ? 'btn-success' : 'btn-outline-success' }} ms-auto">
            <i class="bi bi-plus-circle me-1"></i> New Question Form
        </a>
    </div>
</div>

<!-- Single Question Builder Form -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold">
            @if ($activeQuestion)
                <i class="bi bi-pencil-square text-primary me-1"></i> Editing Question #{{ $quiz->questions->search(fn($item) => $item->question_id === $activeQuestion->question_id) + 1 }}
            @else
                <i class="bi bi-plus-square text-success me-1"></i> Add New Question (Question #{{ $quiz->questions->count() + 1 }})
            @endif
        </h6>

        @if ($activeQuestion)
            <form method="POST" action="{{ route('teacher.quizzes.questions.destroy', $activeQuestion->question_id) }}" class="ajax-question-delete-form">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-trash me-1"></i> Delete Question
                </button>
            </form>
        @endif
    </div>

    <div class="card-body">
        <form method="POST"
              action="{{ $activeQuestion ? route('teacher.quizzes.questions.update', $activeQuestion->question_id) : route('teacher.quizzes.questions.store', $quiz->quiz_id) }}"
              enctype="multipart/form-data"
              class="ajax-question-save-form">
            @csrf
            @if ($activeQuestion)
                @method('PUT')
            @endif

            <div class="mb-3">
                <label class="form-label fw-semibold">Question Prompt</label>
                <textarea name="question_text" rows="3" class="form-control" placeholder="Enter your bread and pastry question here..." required>{{ old('question_text', $activeQuestion->question_text ?? '') }}</textarea>
            </div>

            <!-- Optional Image or Video Attachment -->
            <div class="row g-3 mb-4 p-3 bg-light rounded border">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold mb-1">Optional Picture or Video (JPG, PNG, MP4, WebM)</label>
                    <input type="file" name="media_file" accept="image/*,video/mp4,video/webm,video/quicktime" class="form-control form-control-sm">
                    <div class="form-text small">Attach a photo of pastry tools/dough or a short baking technique clip.</div>
                </div>

                @if ($activeQuestion && $activeQuestion->media_type !== 'none' && $activeQuestion->media_path)
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small fw-semibold">Current Attachment ({{ strtoupper($activeQuestion->media_type) }})</span>
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" name="remove_media" value="1" id="remMedia">
                                <label class="form-check-label small text-danger" for="remMedia">Remove media</label>
                            </div>
                        </div>
                        @if ($activeQuestion->media_type === 'image')
                            <img src="{{ asset('storage/' . $activeQuestion->media_path) }}" alt="Question Media" class="img-thumbnail" style="max-height: 140px;">
                        @elseif ($activeQuestion->media_type === 'video')
                            <video src="{{ asset('storage/' . $activeQuestion->media_path) }}" controls class="rounded border w-100" style="max-height: 160px;"></video>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Clickable Multiple Choice Answer Cards -->
            <div class="d-flex justify-content-between align-items-center mb-2">
                <label class="form-label fw-bold mb-0">Multiple Choice Answer Cards <span class="text-muted fw-normal small">(Click a card to mark it correct)</span></label>
                <button type="button" id="addAnswerCardBtn" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i> Add Answer Card
                </button>
            </div>

            <div class="row g-3 mb-4" id="answerCardsContainer">
                @php
                    $existingOptions = $activeQuestion ? $activeQuestion->options : collect();
                    $cardCount = max(4, $existingOptions->count());
                @endphp

                @for ($i = 0; $i < $cardCount; $i++)
                    @php
                        $opt = $existingOptions->get($i);
                        $isCorrect = old('correct_index') !== null
                            ? ((int) old('correct_index') === $i)
                            : ($opt ? $opt->is_correct : ($i === 0));
                    @endphp
                    <div class="col-md-6 answer-card-col">
                        <div class="answer-builder-card p-3 h-100 {{ $isCorrect ? 'is-correct-card' : '' }}" data-index="{{ $i }}">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="radio" name="correct_index" value="{{ $i }}" id="opt_radio_{{ $i }}" {{ $isCorrect ? 'checked' : '' }}>
                                    <label class="form-check-label small fw-semibold" for="opt_radio_{{ $i }}">Mark as Correct</label>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-success correct-badge {{ $isCorrect ? '' : 'd-none' }}"><i class="bi bi-check-lg"></i> Correct</span>
                                    <button type="button" class="btn btn-sm btn-outline-danger remove-card-btn py-0 px-1" title="Remove card">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                </div>
                            </div>
                            <input type="text" name="options[{{ $i }}]" value="{{ old("options.$i", $opt->option_text ?? '') }}" class="form-control" placeholder="Type answer choice here..." required>
                        </div>
                    </div>
                @endfor
            </div>

            <div class="d-flex justify-content-end gap-2">
                <button type="submit" class="btn btn-bakery px-4">
                    <i class="bi bi-save me-1"></i> {{ $activeQuestion ? 'Update Question' : 'Save Question' }}
                </button>
            </div>
        </form>
    </div>
</div>