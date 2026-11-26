import jQuery from 'jquery';
import * as bootstrap from 'bootstrap';
import Chart from 'chart.js/auto';

window.$ = window.jQuery = jQuery;
window.bootstrap = bootstrap;
window.Chart = Chart;

window.showToast = function (message, type = 'success') {
    let $container = $('#globalToastContainer');
    if (!$container.length) {
        $('body').append(
            '<div id="globalToastContainer" class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1090;"></div>'
        );
        $container = $('#globalToastContainer');
    }

    const bgClass = type === 'danger' ? 'text-bg-danger' : (type === 'warning' ? 'text-bg-warning' : 'text-bg-success');
    const icon = type === 'danger' ? 'bi-exclamation-triangle-fill' : 'bi-check-circle-fill';
    const toastId = 'toast_' + Date.now();

    const html = `
        <div id="${toastId}" class="toast align-items-center ${bgClass} border-0 shadow" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body small fw-semibold">
                    <i class="bi ${icon} me-1"></i> ${$('<div>').text(message).html()}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    `;

    $container.append(html);
    const el = document.getElementById(toastId);
    const toast = new bootstrap.Toast(el, { delay: 3200 });
    toast.show();
    el.addEventListener('hidden.bs.toast', () => el.remove());
};

$(function () {
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            'X-Requested-With': 'XMLHttpRequest'
        }
    });

    $('#sidebarToggleBtn').on('click', function () {
        $('#portalSidebar').toggleClass('show');
    });

    $(document).ajaxError(function (_event, xhr) {
        if (xhr.status === 422 && xhr.responseJSON?.errors) {
            const firstKey = Object.keys(xhr.responseJSON.errors)[0];
            window.showToast(xhr.responseJSON.errors[firstKey][0], 'danger');
        } else if (xhr.responseJSON?.message && xhr.status !== 200) {
            window.showToast(xhr.responseJSON.message, 'danger');
        }
    });
});

$(function () {
    if (!$('#profileSettingsRoot').length) return;

    // Live local image preview before upload
    $('#profilePhotoInput').on('change', function () {
        const file = this.files?.[0];
        if (file) {
            $('#profileAvatarPreview').attr('src', URL.createObjectURL(file));
        }
    });

    // Save Profile Info + Photo
    $('#ajaxProfileInfoForm').on('submit', function (e) {
        e.preventDefault();
        const formData = new FormData(this);
        $.ajax({
            url: $(this).attr('action'),
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (res) {
                if (res.photo_url) {
                    $('#profileAvatarPreview').attr('src', res.photo_url);
                }
                window.showToast(res.message);
            }
        });
    });

    // Change Password
    $('#ajaxProfilePasswordForm').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        $.post($form.attr('action'), $form.serialize(), function (res) {
            $form[0].reset();
            window.showToast(res.message);
        });
    });

    // Generate Microsoft Authenticator QR Code
    $('#generateTwoFactorQrBtn').on('click', function () {
        const $btn = $(this).prop('disabled', true);
        $.post($(this).data('url'), function (res) {
            $('#twoFactorQrContainer').html(res.qr_svg);
            $('#twoFactorManualSecret').text(res.secret);
            $('#twoFactorSetupArea').removeClass('d-none');
        }).always(function () {
            $btn.prop('disabled', false);
        });
    });

    // Confirm 6-Digit Code & Enable 2FA
    $('#ajaxConfirmTwoFactorForm').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        $.post($form.attr('action'), $form.serialize(), function (res) {
            $form[0].reset();
            $('#twoFactorSetupArea').addClass('d-none');
            $('#twoFactorDisabledBox').addClass('d-none');
            $('#twoFactorEnabledBox').removeClass('d-none');
            $('#twoFactorStatusBadge').removeClass('bg-secondary').addClass('bg-success').text('ENABLED');
            window.showToast(res.message);
        });
    });

    // Disable 2FA
    $('#disableTwoFactorBtn').on('click', function () {
        if (!confirm('Disable Microsoft Authenticator 2FA on your account?')) return;
        $.post($(this).data('url'), function (res) {
            $('#twoFactorEnabledBox').addClass('d-none');
            $('#twoFactorDisabledBox').removeClass('d-none');
            $('#twoFactorStatusBadge').removeClass('bg-success').addClass('bg-secondary').text('DISABLED');
            window.showToast(res.message);
        });
    });
});


window.addEventListener('pageshow', function (event) {
    const navEntries = performance.getEntriesByType ? performance.getEntriesByType('navigation') : [];
    const isBackForward = event.persisted || (navEntries.length > 0 && navEntries[0].type === 'back_forward');

    if (isBackForward) {
        window.location.reload();
    }
});