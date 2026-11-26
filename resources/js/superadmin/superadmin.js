$(function () {
    // 1. Select All Checkboxes Toggle
    $('#selectAllStudentsBtn').on('click', function () {
        const $boxes = $('.student-checkbox');
        const allChecked = $boxes.length === $boxes.filter(':checked').length;
        $boxes.prop('checked', !allChecked);
    });

    // 2. Seamless Batch Enrollment Create & Delete
    $('#ajaxEnrollmentForm').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        $.post($form.attr('action'), $form.serialize(), function (res) {
            $('#enrollmentsTableContainer').html(res.html);
            $('#enrollmentsCountBadge').text(`${res.count} Total`);
            $('.student-checkbox').prop('checked', false);
            window.showToast(res.message);
        });
    });

    $(document).on('submit', '.ajax-enrollment-delete', function (e) {
        e.preventDefault();
        if (!confirm('Unenroll this student?')) return;
        const $form = $(this);
        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: $form.serialize(),
            success: function (res) {
                $('#enrollmentsTableContainer').html(res.html);
                $('#enrollmentsCountBadge').text(`${res.count} Total`);
                window.showToast(res.message);
            }
        });
    });

    // 3. Admin & Superadmin 4 Real-Time Charts
    const $root = $('#adminChartsRoot');
    if (!$root.length) return;

    const initial = $root.data('initial-charts');
    const chartUrl = $root.data('chart-url');

    const barChart = new Chart(document.getElementById('adminBarChart'), {
        type: 'bar',
        data: {
            labels: initial.bar.labels,
            datasets: [{ label: 'Enrolled Students', data: initial.bar.values, backgroundColor: '#0d6efd', borderRadius: 6 }]
        },
        options: { responsive: true, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });

    const lineChart = new Chart(document.getElementById('adminLineChart'), {
        type: 'line',
        data: {
            labels: initial.line.labels,
            datasets: [{ label: 'Submissions', data: initial.line.values, borderColor: '#198754', backgroundColor: 'rgba(25,135,84,0.15)', fill: true, tension: 0.35 }]
        },
        options: { responsive: true, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });

    const pieChart = new Chart(document.getElementById('adminPieChart'), {
        type: 'pie',
        data: {
            labels: ['Students', 'Teachers', 'Admins'],
            datasets: [{ data: initial.pie.values, backgroundColor: ['#0dcaf0', '#ffc107', '#0d6efd'] }]
        }
    });

    const doughnutChart = new Chart(document.getElementById('adminDoughnutChart'), {
        type: 'doughnut',
        data: {
            labels: ['Passed (>= 75%)', 'Failed (< 75%)'],
            datasets: [{ data: initial.doughnut.values, backgroundColor: ['#198754', '#dc3545'] }]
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
});

$(function () {
    const $userFilterForm = $('#userManagementFilterForm');
    if (!$userFilterForm.length) return;

    let userSearchTimer = null;

    function fetchUsers() {
        const url = $userFilterForm.data('url') + '?' + $userFilterForm.serialize();
        $.getJSON(url, function (res) {
            $('#usersTableContainer').html(res.html);
            $('#usersCountBadge').text(`${res.count} Users`);
        });
    }

    $('#userSearchInput').on('input', function () {
        clearTimeout(userSearchTimer);
        userSearchTimer = setTimeout(fetchUsers, 300);
    });

    $('#userRoleFilter').on('change', fetchUsers);

    $('#ajaxCreateUserForm').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        $.post($form.attr('action') + '?' + $userFilterForm.serialize(), $form.serialize(), function (res) {
            $('#usersTableContainer').html(res.html);
            $('#usersCountBadge').text(`${res.count} Users`);
            $form[0].reset();
            bootstrap.Modal.getInstance(document.getElementById('createUserModal'))?.hide();
            window.showToast(res.message);
        });
    });

    $(document).on('click', '.edit-user-btn', function () {
        const $btn = $(this);
        const isSelf = String($btn.data('is-self')) === '1';

        $('#ajaxEditUserForm').attr('action', $btn.data('update-url'));
        $('#editUserName').val($btn.data('name'));
        $('#editUserUsername').val($btn.data('username'));
        $('#editUserEmail').val($btn.data('email'));
        $('#editUserRole').val($btn.data('role')).prop('disabled', isSelf);
        $('#selfRoleLockNote').toggleClass('d-none', !isSelf);
        $('#ajaxEditUserForm input[name="password"]').val('');

        new bootstrap.Modal(document.getElementById('editUserModal')).show();
    });

    $('#ajaxEditUserForm').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        $.ajax({
            url: $form.attr('action') + '?' + $userFilterForm.serialize(),
            method: 'POST',
            data: $form.serialize(),
            success: function (res) {
                $('#usersTableContainer').html(res.html);
                $('#usersCountBadge').text(`${res.count} Users`);
                bootstrap.Modal.getInstance(document.getElementById('editUserModal'))?.hide();
                window.showToast(res.message);
            }
        });
    });

    $(document).on('submit', '.ajax-user-delete', function (e) {
        e.preventDefault();
        if (!confirm('Delete this user account permanently?')) return;
        const $form = $(this);
        $.ajax({
            url: $form.attr('action') + '?' + $userFilterForm.serialize(),
            method: 'POST',
            data: $form.serialize(),
            success: function (res) {
                $('#usersTableContainer').html(res.html);
                $('#usersCountBadge').text(`${res.count} Users`);
                window.showToast(res.message);
            }
        });
    });

    $(document).on('submit', '.ajax-user-reset-2fa', function (e) {
        e.preventDefault();
        if (!confirm('Reset Microsoft Authenticator 2FA for this user?')) return;
        const $form = $(this);
        $.post($form.attr('action') + '?' + $userFilterForm.serialize(), $form.serialize(), function (res) {
            $('#usersTableContainer').html(res.html);
            $('#usersCountBadge').text(`${res.count} Users`);
            window.showToast(res.message);
        });
    });
});

$(function () {
    if (!$('#backupWorkspaceRoot').length) return;

    // Select All / Clear Table Checkboxes
    $('#selectAllTablesBtn').on('click', function () {
        $('.backup-table-checkbox').prop('checked', true);
    });

    $('#clearAllTablesBtn').on('click', function () {
        $('.backup-table-checkbox').prop('checked', false);
    });

    // 1. Full Database Snapshot (AJAX + Auto .sql File Download + Live History Update)
    $('#ajaxFullSnapshotBtn').on('click', function () {
        const $btn = $(this);
        const origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Creating Snapshot...');

        $.getJSON($btn.data('url'), function (res) {
            $('#backupHistoryContainer').html(res.html);
            $('#backupHistoryCountBadge').text(`${res.count} Records`);
            window.showToast(res.message);

            if (res.download_url) {
                window.location.assign(res.download_url);
            }
        }).always(function () {
            $btn.prop('disabled', false).html(origHtml);
        });
    });

    // 2. Backup Selected Tables
    $('#ajaxSelectedTablesForm').on('submit', function (e) {
        e.preventDefault();
        if (!$('.backup-table-checkbox:checked').length) {
            window.showToast('Please select at least one database table to back up.', 'warning');
            return;
        }

        const $form = $(this);
        const $btn = $form.find('button[type="submit"]');
        const origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Exporting...');

        $.post($form.attr('action'), $form.serialize(), function (res) {
            $('#backupHistoryContainer').html(res.html);
            $('#backupHistoryCountBadge').text(`${res.count} Records`);
            window.showToast(res.message);

            if (res.download_url) {
                window.location.assign(res.download_url);
            }
        }).always(function () {
            $btn.prop('disabled', false).html(origHtml);
        });
    });

    // 3. Restore via .SQL Upload
    $('#ajaxRestoreUploadForm').on('submit', function (e) {
        e.preventDefault();
        if (!confirm('Restoring a .sql file will overwrite existing table data. Continue?')) {
            return;
        }

        const $form = $(this);
        const $btn = $form.find('button[type="submit"]');
        const origHtml = $btn.html();
        const formData = new FormData(this);

        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Restoring...');

        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (res) {
                $('#backupHistoryContainer').html(res.html);
                $('#backupHistoryCountBadge').text(`${res.count} Records`);
                $form[0].reset();
                window.showToast(res.message);
            },
            complete: function () {
                $btn.prop('disabled', false).html(origHtml);
            }
        });
    });

    // 4. 1-Click Restore Point from History Table
    $(document).on('submit', '.ajax-restore-point-form', function (e) {
        e.preventDefault();
        if (!confirm('Restore the database back to this snapshot point?')) {
            return;
        }

        const $form = $(this);
        const $btn = $form.find('button[type="submit"]');
        const origHtml = $btn.html();

        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

        $.post($form.attr('action'), $form.serialize(), function (res) {
            $('#backupHistoryContainer').html(res.html);
            $('#backupHistoryCountBadge').text(`${res.count} Records`);
            window.showToast(res.message);
        }).always(function () {
            $btn.prop('disabled', false).html(origHtml);
        });
    });
});

$(function () {
    // =========================================================================
    // A. Access, Transaction & Error Logs (Live Tabs & Search Filters)
    // =========================================================================
    const $logsRoot = $('#systemLogsRoot');
    if ($logsRoot.length) {
        let activeTab = 'access';
        let logTimer = null;

        function fetchLogs() {
            const url = $logsRoot.data('url');
            const params = {
                tab: activeTab,
                search: $('#logSearchInput').val(),
                role: $('#logRoleFilter').val(),
                event: $('#logEventFilter').val(),
                level: $('#logLevelFilter').val()
            };

            $.getJSON(url, params, function (res) {
                if (activeTab === 'transactions') {
                    $('#transactionLogsPane').html(res.html);
                    $('#transactionLogsCountBadge').text(res.count);
                } else if (activeTab === 'errors') {
                    $('#errorLogsPane').html(res.html);
                    $('#errorLogsCountBadge').text(res.count);
                } else {
                    $('#accessLogsPane').html(res.html);
                    $('#accessLogsCountBadge').text(res.count);
                }
            });
        }

        $('.log-tab-btn').on('click', function () {
            $('.log-tab-btn').removeClass('active');
            $(this).addClass('active');

            activeTab = $(this).data('tab');
            $('.log-pane').addClass('d-none');

            if (activeTab === 'transactions') {
                $('#transactionLogsPane').removeClass('d-none');
                $('#accessEventFilterCol, #errorLevelFilterCol, #ajaxClearErrorsForm').addClass('d-none');
                $('#logRoleFilter').closest('.col-md-2').removeClass('d-none');
            } else if (activeTab === 'errors') {
                $('#errorLogsPane').removeClass('d-none');
                $('#accessEventFilterCol').addClass('d-none');
                $('#logRoleFilter').closest('.col-md-2').addClass('d-none');
                $('#errorLevelFilterCol, #ajaxClearErrorsForm').removeClass('d-none');
            } else {
                $('#accessLogsPane').removeClass('d-none');
                $('#errorLevelFilterCol, #ajaxClearErrorsForm').addClass('d-none');
                $('#logRoleFilter').closest('.col-md-2').removeClass('d-none');
                $('#accessEventFilterCol').removeClass('d-none');
            }

            fetchLogs();
        });

        $('#logSearchInput').on('input', function () {
            clearTimeout(logTimer);
            logTimer = setTimeout(fetchLogs, 300);
        });

        $('#logRoleFilter, #logEventFilter, #logLevelFilter').on('change', fetchLogs);
        $('#refreshLogsBtn').on('click', fetchLogs);

        $('#ajaxClearErrorsForm').on('submit', function (e) {
            e.preventDefault();
            if (!confirm('Clear all entries in storage/logs/laravel.log?')) return;
            const $form = $(this);
            $.post($form.attr('action'), $form.serialize(), function (res) {
                $('#errorLogsPane').html(res.html);
                $('#errorLogsCountBadge').text(res.count);
                window.showToast(res.message);
            });
        });
    }

    // =========================================================================
    // B. Superadmin System Settings (Live Logo & System Name Update)
    // =========================================================================
    const $settingsRoot = $('#systemSettingsRoot');
    if ($settingsRoot.length) {
        $('#systemNameInput').on('input', function () {
            $('#liveBrandPreviewName').text($(this).val() || 'Bread & Pastry Production LMS');
        });

        $('#systemLogoInput').on('change', function () {
            const file = this.files?.[0];
            if (file) {
                const previewUrl = URL.createObjectURL(file);
                $('#systemLogoPreview, #liveBrandPreviewLogo').attr('src', previewUrl);
                $('#removeSystemLogoCheck').prop('checked', false);
            }
        });

        $('#ajaxSystemSettingsForm').on('submit', function (e) {
            e.preventDefault();
            const formData = new FormData(this);
            $.ajax({
                url: $(this).attr('action'),
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function (res) {
                    const fallback = 'https://ui-avatars.com/api/?name=BP&background=8b4e24&color=fff&size=128';
                    const finalLogo = res.logo_url || fallback;
                    $('#systemLogoPreview, #liveBrandPreviewLogo').attr('src', finalLogo);
                    $('#liveBrandPreviewName').text(res.system_name);
                    $('#portalSidebar .sidebar-brand-title, #portalSidebar .fw-bold').first().text(res.system_name);
                    $('#removeSystemLogoCheck').prop('checked', false);
                    $('#systemLogoInput').val('');
                    window.showToast(res.message);
                }
            });
        });
    }
});