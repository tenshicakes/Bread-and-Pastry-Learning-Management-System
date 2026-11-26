$(function () {
    // =========================================================================
    // 1. Clickable Multiple-Choice Answer Cards (Delegated for AJAX Swaps)
    // =========================================================================
    function syncCorrectHighlight() {
        const $container = $('#answerCardsContainer');
        if (!$container.length) return;

        const selectedVal = $container.find('input[name="correct_index"]:checked').val();
        $container.find('.answer-builder-card').each(function () {
            const $card = $(this);
            const idx = $card.data('index');
            const isMatch = String(idx) === String(selectedVal);
            $card.toggleClass('is-correct-card', isMatch);
            $card.find('.correct-badge').toggleClass('d-none', !isMatch);
        });
    }

    $(document).on('click', '#answerCardsContainer .answer-builder-card', function (e) {
        if ($(e.target).is('input[type="text"], textarea, .remove-card-btn, .remove-card-btn *')) {
            return;
        }
        $(this).find('input[type="radio"]').prop('checked', true);
        syncCorrectHighlight();
    });

    $(document).on('change', '#answerCardsContainer input[name="correct_index"]', syncCorrectHighlight);

    $(document).on('click', '#addAnswerCardBtn', function () {
        const $container = $('#answerCardsContainer');
        let nextIdx = 0;
        $container.find('.answer-builder-card').each(function () {
            const val = parseInt($(this).data('index'), 10);
            if (val >= nextIdx) nextIdx = val + 1;
        });

        const cardHtml = `
            <div class="col-md-6 answer-card-col">
                <div class="answer-builder-card p-3 h-100" data-index="${nextIdx}">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="radio" name="correct_index" value="${nextIdx}" id="opt_radio_${nextIdx}">
                            <label class="form-check-label small fw-semibold" for="opt_radio_${nextIdx}">Mark as Correct</label>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-success correct-badge d-none"><i class="bi bi-check-lg"></i> Correct</span>
                            <button type="button" class="btn btn-sm btn-outline-danger remove-card-btn py-0 px-1" title="Remove card">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                    </div>
                    <input type="text" name="options[${nextIdx}]" class="form-control" placeholder="Type answer choice here..." required>
                </div>
            </div>
        `;
        $container.append(cardHtml);
        syncCorrectHighlight();
    });

    $(document).on('click', '#answerCardsContainer .remove-card-btn', function () {
        const $container = $('#answerCardsContainer');
        if ($container.find('.answer-card-col').length <= 2) {
            window.showToast('A multiple-choice question requires at least 2 answer cards.', 'warning');
            return;
        }
        $(this).closest('.answer-card-col').remove();
        syncCorrectHighlight();
    });

    syncCorrectHighlight();

    // =========================================================================
    // 2. Teacher Dashboard 4 Real-Time Charts (Bar, Line, Pie, Doughnut)
    // =========================================================================
    const $chartsRoot = $('#teacherChartsRoot');
    if ($chartsRoot.length) {
        const initial = $chartsRoot.data('initial-charts');
        const chartUrl = $chartsRoot.data('chart-url');

        const barChart = new Chart(document.getElementById('teacherBarChart'), {
            type: 'bar',
            data: {
                labels: initial.bar.labels,
                datasets: [{
                    label: 'Average Score (%)',
                    data: initial.bar.values,
                    backgroundColor: '#8b4e24',
                    borderRadius: 6
                }]
            },
            options: { responsive: true, scales: { y: { beginAtZero: true, max: 100 } } }
        });

        const lineChart = new Chart(document.getElementById('teacherLineChart'), {
            type: 'line',
            data: {
                labels: initial.line.labels,
                datasets: [{
                    label: 'Submissions',
                    data: initial.line.values,
                    borderColor: '#198754',
                    backgroundColor: 'rgba(25, 135, 84, 0.15)',
                    fill: true,
                    tension: 0.35
                }]
            },
            options: { responsive: true, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });

        const pieChart = new Chart(document.getElementById('teacherPieChart'), {
            type: 'pie',
            data: {
                labels: ['Passed', 'Failed', 'Not Yet Taken'],
                datasets: [{
                    data: initial.pie.values,
                    backgroundColor: ['#198754', '#dc3545', '#adb5bd']
                }]
            }
        });

        const doughnutChart = new Chart(document.getElementById('teacherDoughnutChart'), {
            type: 'doughnut',
            data: {
                labels: ['90–100% (Outstanding)', '80–89% (Very Good)', '75–79% (Passed)', 'Below 75% (Review)'],
                datasets: [{
                    data: initial.doughnut.values,
                    backgroundColor: ['#198754', '#0d6efd', '#ffc107', '#dc3545']
                }]
            }
        });

        setInterval(function () {
            $.getJSON(chartUrl, function (data) {
                barChart.data.labels = data.bar.labels;
                barChart.data.datasets[0].data = data.bar.values;
                barChart.update();

                lineChart.data.labels = data.line.labels;
                lineChart.data.datasets[0].data = data.line.values;
                lineChart.update();

                pieChart.data.datasets[0].data = data.pie.values;
                pieChart.update();

                doughnutChart.data.datasets[0].data = data.doughnut.values;
                doughnutChart.update();
            });
        }, 15000);
    }

    // =========================================================================
    // 3. Real-Time Student Activity Feed Polling
    // =========================================================================
    const $activityRoot = $('#studentActivityRoot');
    if ($activityRoot.length) {
        const feedUrl = $activityRoot.data('feed-url');
        setInterval(function () {
            $.getJSON(feedUrl, function (res) {
                const $list = $('#activityFeedList');
                if (!res.activities || res.activities.length === 0) return;

                let html = '';
                res.activities.forEach(function (act) {
                    let badgeIcon = '<span class="badge bg-info text-dark p-2 rounded-circle"><i class="bi bi-file-earmark-pdf-fill"></i></span>';
                    let verb = 'opened lesson PDF';
                    if (act.activity_type === 'submitted_assessment') {
                        badgeIcon = '<span class="badge bg-warning text-dark p-2 rounded-circle"><i class="bi bi-trophy-fill"></i></span>';
                        verb = 'submitted Module Assessment';
                    } else if (act.activity_type === 'submitted_quiz') {
                        badgeIcon = '<span class="badge bg-success p-2 rounded-circle"><i class="bi bi-check2-circle"></i></span>';
                        verb = 'submitted Quiz';
                    }

                    const rightBadge = act.score_summary
                        ? `<span class="badge bg-dark fs-6">${act.score_summary}</span>`
                        : `<span class="badge bg-light text-muted border">Reading</span>`;

                    html += `
                        <div class="list-group-item py-3 d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-3">
                                ${badgeIcon}
                                <div>
                                    <div class="fw-bold text-dark small">
                                        ${$('<div>').text(act.student_name).html()}
                                        <span class="text-muted fw-normal">${verb}</span>
                                        <span class="text-primary">${$('<div>').text(act.reference_title).html()}</span>
                                    </div>
                                    <div class="text-muted" style="font-size: 0.75rem;">${act.timestamp} (${act.time_ago})</div>
                                </div>
                            </div>
                            ${rightBadge}
                        </div>
                    `;
                });
                $list.html(html);
            });
        }, 10000);
    }

    // =========================================================================
    // 4. Real-Time Scoreboard Search & Multi-Filters (No Reload + Live PDF URL)
    // =========================================================================
    const $sbForm = $('#scoreboardFilterForm');
    if ($sbForm.length) {
        let sbTimer = null;

        function fetchScoreboard() {
            const query = $sbForm.serialize();
            const url = $sbForm.data('url') + '?' + query;
            $('#scoreboardSyncSpinner').removeClass('d-none');

            $.getJSON(url, function (res) {
                $('#scoreboardTableContainer').html(res.html);
                $('#scoreboardModuleHeading').text(res.module_title);
                $('#scoreboardCountBadge').text(`${res.count} Student(s)`);
                $('#exportFilteredPdfBtn').attr('href', res.pdf_url);
            }).always(function () {
                $('#scoreboardSyncSpinner').addClass('d-none');
            });
        }

        $('#scoreboardSearchInput').on('input', function () {
            clearTimeout(sbTimer);
            sbTimer = setTimeout(fetchScoreboard, 300);
        });

        $('.scoreboard-live-filter').on('change', fetchScoreboard);
    }

    // =========================================================================
    // 5. Seamless Announcements Create & Delete
    // =========================================================================
    $('#ajaxAnnouncementForm').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        $.post($form.attr('action'), $form.serialize(), function (res) {
            $('#announcementsListContainer').html(res.html);
            $('#announcementsCountBadge').text(res.count);
            $form[0].reset();
            window.showToast(res.message);
        });
    });

    $(document).on('submit', '.ajax-announcement-delete', function (e) {
        e.preventDefault();
        if (!confirm('Delete this announcement?')) return;
        const $form = $(this);
        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: $form.serialize(),
            success: function (res) {
                $('#announcementsListContainer').html(res.html);
                $('#announcementsCountBadge').text(res.count);
                window.showToast(res.message);
            }
        });
    });

    // =========================================================================
    // 6. Seamless Modules & Learning Outcomes (Including Multipart PDF Uploads)
    // =========================================================================
    $('#ajaxCreateModuleForm').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        $.post($form.attr('action'), $form.serialize(), function (res) {
            $('#teacherModulesGrid').html(res.html);
            $form[0].reset();
            bootstrap.Modal.getInstance(document.getElementById('createModuleModal'))?.hide();
            window.showToast(res.message);
        });
    });

    $(document).on('submit', '.ajax-module-delete', function (e) {
        e.preventDefault();
        if (!confirm('Delete this module and all its learning outcomes and quizzes?')) return;
        const $form = $(this);
        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: $form.serialize(),
            success: function (res) {
                $('#teacherModulesGrid').html(res.html);
                window.showToast(res.message);
            }
        });
    });

    $('#ajaxModuleUpdateForm').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: $form.serialize(),
            success: function (res) {
                window.showToast(res.message);
            }
        });
    });

    $('#ajaxAddOutcomeForm').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        const formData = new FormData(this);
        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (res) {
                $('#moduleContentContainer').html(res.html);
                $form[0].reset();
                bootstrap.Modal.getInstance(document.getElementById('addOutcomeModal'))?.hide();
                window.showToast(res.message);
            }
        });
    });

    $(document).on('submit', '.ajax-lo-update', function (e) {
        e.preventDefault();
        const $form = $(this);
        const formData = new FormData(this);
        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (res) {
                $('#moduleContentContainer').html(res.html);
                window.showToast(res.message);
            }
        });
    });

    $(document).on('submit', '.ajax-lo-delete', function (e) {
        e.preventDefault();
        if (!confirm('Delete this Learning Outcome?')) return;
        const $form = $(this);
        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: $form.serialize(),
            success: function (res) {
                $('#moduleContentContainer').html(res.html);
                window.showToast(res.message);
            }
        });
    });

    // =========================================================================
    // 7. Seamless Quiz Lock Toggle & Question Editor Actions
    // =========================================================================
    $(document).on('submit', '.ajax-lock-toggle', function (e) {
        e.preventDefault();
        const $form = $(this);
        const $btn = $form.find('button[type="submit"]');
        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: $form.serialize(),
            success: function (res) {
                if (res.is_locked) {
                    $btn.removeClass('btn-outline-secondary btn-outline-success').addClass('btn-warning')
                        .html('<i class="bi bi-lock-fill me-1"></i> Locked');
                } else {
                    $btn.removeClass('btn-warning').addClass('btn-outline-success')
                        .html('<i class="bi bi-unlock-fill me-1"></i> Unlocked');
                }
                window.showToast(res.message);
            }
        });
    });

    $('.ajax-quiz-settings-form').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: $form.serialize(),
            success: function (res) {
                $('#quizLockSwitchLabel').text(res.is_locked ? 'Locked from Students' : 'Unlocked for Students');
                window.showToast(res.message);
            }
        });
    });

    $(document).on('click', '.ajax-question-nav', function (e) {
        e.preventDefault();
        $.getJSON($(this).attr('href'), function (res) {
            $('#quizEditorWorkspace').html(res.html);
            syncCorrectHighlight();
        });
    });

    $(document).on('submit', '.ajax-question-save-form', function (e) {
        e.preventDefault();
        const $form = $(this);
        const formData = new FormData(this);
        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (res) {
                $('#quizEditorWorkspace').html(res.html);
                syncCorrectHighlight();
                window.showToast(res.message);
            }
        });
    });

    $(document).on('submit', '.ajax-question-delete-form', function (e) {
        e.preventDefault();
        if (!confirm('Delete this question?')) return;
        const $form = $(this);
        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: $form.serialize(),
            success: function (res) {
                $('#quizEditorWorkspace').html(res.html);
                syncCorrectHighlight();
                window.showToast(res.message);
            }
        });
    });
});