$(function () {
    const $workspace = $('#netacadWorkspace');
    if (!$workspace.length) {
        return;
    }

    let currentQuizData = null;
    let currentQuestionIndex = 0;
    let userSelections = {}; // { question_id: option_id }

    // Switch between Lesson PDF pane and Quiz/Assessment pane
    $('.netacad-nav-item').on('click', function () {
        $('.netacad-nav-item').removeClass('active');
        $(this).addClass('active');

        const paneType = $(this).data('pane');
        $('.workspace-pane').addClass('d-none');

        if (paneType === 'pdf') {
            const loId = $(this).data('lo-id');
            const title = $(this).data('title');
            const pdfUrl = $(this).data('pdf-url');

            $('#pdfPaneTitle').text(title);
            if (pdfUrl) {
                $('#pdfIframe').attr('src', pdfUrl).removeClass('d-none');
                $('#pdfEmptyNotice').addClass('d-none');
                $('#pdfNewTabBtn').attr('href', pdfUrl).removeClass('d-none');
            } else {
                $('#pdfIframe').addClass('d-none').attr('src', '');
                $('#pdfEmptyNotice').removeClass('d-none');
                $('#pdfNewTabBtn').addClass('d-none');
            }

            $('#pdfViewerPane').removeClass('d-none');

            // Log PDF reading activity
            if (loId) {
                $.post(`/student/outcomes/${loId}/log-view`);
            }
        } else if (paneType === 'quiz') {
            const quizPayload = $(this).data('quiz');
            openQuizPlayer(quizPayload);
        }
    });

    function openQuizPlayer(quiz) {
        $('#quizPlayerPane').removeClass('d-none');
        $('#quizTitleHeading').text(quiz.title);

        if (quiz.is_locked) {
            $('#quizLockedAlert').removeClass('d-none');
            $('#quizAlreadyTakenAlert, #quizNoQuestionsAlert, #quizActiveStage').addClass('d-none');
            return;
        }

        if (quiz.type === 'module_assessment' && quiz.existing_attempt) {
            $('#quizLockedAlert, #quizNoQuestionsAlert, #quizActiveStage').addClass('d-none');
            $('#alreadyTakenScore').text(
                `${quiz.existing_attempt.correct_count}/${quiz.existing_attempt.total_questions} (${quiz.existing_attempt.percentage}%)`
            );
            $('#quizAlreadyTakenAlert').removeClass('d-none');
            return;
        }

        if (!quiz.questions || quiz.questions.length === 0) {
            $('#quizLockedAlert, #quizAlreadyTakenAlert, #quizActiveStage').addClass('d-none');
            $('#quizNoQuestionsAlert').removeClass('d-none');
            return;
        }

        $('#quizLockedAlert, #quizAlreadyTakenAlert, #quizNoQuestionsAlert').addClass('d-none');
        $('#quizActiveStage').removeClass('d-none');

        currentQuizData = quiz;
        currentQuestionIndex = 0;
        userSelections = {};
        renderCurrentQuestion();
    }

    function renderCurrentQuestion() {
        const total = currentQuizData.questions.length;
        const q = currentQuizData.questions[currentQuestionIndex];

        $('#questionCounterBadge').text(`Question ${currentQuestionIndex + 1} of ${total}`);
        $('#quizProgressBar').css('width', `${((currentQuestionIndex + 1) / total) * 100}%`);
        $('#questionPromptText').text(q.question_text);

        // Media attachment (Image or Video)
        const $mediaBox = $('#questionMediaContainer').empty();
        if (q.media_type === 'image' && q.media_url) {
            $mediaBox.html(`<img src="${q.media_url}" alt="Question Visual" class="img-fluid rounded border mb-3" style="max-height: 280px;">`);
        } else if (q.media_type === 'video' && q.media_url) {
            $mediaBox.html(`<video src="${q.media_url}" controls class="w-100 rounded border mb-3" style="max-height: 320px;"></video>`);
        }

        // Render Clickable Answer Cards
        const $cardsGrid = $('#studentOptionCards').empty();
        const letters = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];

        q.options.forEach((opt, idx) => {
            const isSelected = String(userSelections[q.question_id]) === String(opt.option_id);
            const letter = letters[idx] || (idx + 1);
            $cardsGrid.append(`
                <div class="col-md-6">
                    <div class="student-option-card h-100 d-flex align-items-center gap-3 ${isSelected ? 'selected' : ''}"
                         data-question-id="${q.question_id}"
                         data-option-id="${opt.option_id}">
                        <span class="badge ${isSelected ? 'bg-dark' : 'bg-secondary'} rounded-circle p-2">${letter}</span>
                        <span class="fw-medium">${$('<div>').text(opt.option_text).html()}</span>
                    </div>
                </div>
            `);
        });

        // Next / Back / Submit button visibility
        $('#prevQuestionBtn').prop('disabled', currentQuestionIndex === 0);

        if (currentQuestionIndex === total - 1) {
            $('#nextQuestionBtn').addClass('d-none');
            $('#submitQuizBtn').removeClass('d-none');
        } else {
            $('#nextQuestionBtn').removeClass('d-none');
            $('#submitQuizBtn').addClass('d-none');
        }
    }

    // Select an answer card
    $('#studentOptionCards').on('click', '.student-option-card', function () {
        const qId = $(this).data('question-id');
        const optId = $(this).data('option-id');
        userSelections[qId] = optId;
        renderCurrentQuestion();
    });

    $('#prevQuestionBtn').on('click', function () {
        if (currentQuestionIndex > 0) {
            currentQuestionIndex--;
            renderCurrentQuestion();
        }
    });

    $('#nextQuestionBtn').on('click', function () {
        if (currentQuizData && currentQuestionIndex < currentQuizData.questions.length - 1) {
            currentQuestionIndex++;
            renderCurrentQuestion();
        }
    });

    // Submit Quiz / Assessment & Show Score Modal (Zero Page Reload)
    $('#submitQuizBtn').on('click', function () {
        const total = currentQuizData.questions.length;
        const answeredCount = Object.keys(userSelections).length;

        if (answeredCount < total) {
            if (!confirm(`You have answered ${answeredCount} of ${total} questions. Submit anyway?`)) {
                return;
            }
        }

        const $btn = $(this).prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Grading...');

        $.ajax({
            url: `/student/quizzes/${currentQuizData.quiz_id}/submit`,
            method: 'POST',
            data: { answers: userSelections },
            success: function (res) {
                $('#modalQuizTitle').text(res.quiz_title);
                $('#modalScorePercentage').text(`${res.percentage}%`);
                $('#modalCorrectCount').text(res.correct_count);
                $('#modalWrongCount').text(res.wrong_count);
                $('#modalTotalCount').text(res.total_questions);

                if (res.passed) {
                    $('#modalStatusBadge').attr('class', 'badge bg-success fs-6 px-3 py-2').text('PASSED');
                } else {
                    $('#modalStatusBadge').attr('class', 'badge bg-danger fs-6 px-3 py-2').text('NEEDS REVIEW');
                }

                const scoreModalEl = document.getElementById('quizScoreModal');
                const scoreModal = new bootstrap.Modal(scoreModalEl);
                scoreModal.show();

                // Update sidebar item & lock single-attempt assessment seamlessly
                const $activeNav = $('.netacad-nav-item.active');
                const updatedPayload = $activeNav.data('quiz');
                if (updatedPayload) {
                    updatedPayload.existing_attempt = {
                        correct_count: res.correct_count,
                        total_questions: res.total_questions,
                        percentage: res.percentage
                    };
                    $activeNav.data('quiz', updatedPayload);

                    const badgeColor = res.quiz_type === 'module_assessment' ? 'bg-dark' : 'bg-success';
                    if (!$activeNav.find('.badge').length) {
                        $activeNav.append(`<span class="badge ${badgeColor}">${res.percentage}%</span>`);
                    } else {
                        $activeNav.find('.badge').text(`${res.percentage}%`);
                    }

                    if (res.quiz_type === 'module_assessment') {
                        $(scoreModalEl).one('hidden.bs.modal', function () {
                            openQuizPlayer(updatedPayload);
                        });
                    }
                }
            },
            complete: function () {
                $btn.prop('disabled', false).html('<i class="bi bi-check2-circle me-1"></i> Submit Answers');
            }
        });
    });

    // Auto-select first sidebar item on load
    $('.netacad-nav-item').first().trigger('click');
});