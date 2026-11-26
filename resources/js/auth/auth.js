$(function () {
    // 1. Show / Hide Password Toggle (Login & Register)
    $(document).on('click', '.toggle-password', function () {
        const targetSelector = $(this).data('target');
        const $input = $(targetSelector);
        if (!$input.length) return;

        const isPassword = $input.attr('type') === 'password';
        $input.attr('type', isPassword ? 'text' : 'password');
        $(this).find('i').toggleClass('bi-eye bi-eye-slash');
    });

    // Shared Persistent Lockout Manager (survives page refresh & closed tabs)
    function createPersistentLockout(config) {
        const {
            $form,
            storageKey,
            $banner,
            $countdownText,
            $submitBtn,
            $attemptsBadge,
            defaultBtnHtml
        } = config;

        let timerInterval = null;

        function setLockedState(isLocked, remainingSeconds = 0) {
            const $controls = $form.find('input, select, button');

            if (isLocked && remainingSeconds > 0) {
                $banner.removeClass('d-none');
                $countdownText.text(remainingSeconds);
                $controls.prop('disabled', true);
                $submitBtn.html(`<i class="bi bi-lock-fill me-1"></i> Locked (${remainingSeconds}s)`);
            } else {
                $banner.addClass('d-none');
                $controls.prop('disabled', false);
                $submitBtn.html(defaultBtnHtml);
            }
        }

        function startCountdown(seconds) {
            if (seconds <= 0) return;

            const targetTimestampMs = Date.now() + seconds * 1000;
            const existingMs = parseInt(localStorage.getItem(storageKey) || '0', 10);
            const finalTargetMs = Math.max(targetTimestampMs, existingMs);

            localStorage.setItem(storageKey, String(finalTargetMs));

            if (timerInterval) {
                clearInterval(timerInterval);
            }

            function tick() {
                const diffSec = Math.ceil((finalTargetMs - Date.now()) / 1000);
                if (diffSec <= 0) {
                    clearInterval(timerInterval);
                    timerInterval = null;
                    localStorage.removeItem(storageKey);
                    setLockedState(false, 0);
                    $attemptsBadge.addClass('d-none');
                    return;
                }
                setLockedState(true, diffSec);
            }

            tick();
            timerInterval = setInterval(tick, 500);
        }

        function clearLockout() {
            if (timerInterval) {
                clearInterval(timerInterval);
                timerInterval = null;
            }
            localStorage.removeItem(storageKey);
        }

        // Resume active countdown immediately on page load, tab refresh, or tab reopen
        const serverRemaining = parseInt($form.data('lockout-remaining') || '0', 10);
        const storedTargetMs = parseInt(localStorage.getItem(storageKey) || '0', 10);
        const localRemaining = storedTargetMs > Date.now() ? Math.ceil((storedTargetMs - Date.now()) / 1000) : 0;
        const initialRemaining = Math.max(serverRemaining, localRemaining);

        if (initialRemaining > 0) {
            startCountdown(initialRemaining);
        }

        return {
            startCountdown,
            clearLockout
        };
    }

    // =========================================================================
    // 2. Seamless Login with Persistent 5-Attempt / 30s Lockout
    // =========================================================================
    const $loginForm = $('#ajaxLoginForm');
    if ($loginForm.length) {
        const loginDefaultBtnHtml = '<i class="bi bi-box-arrow-in-right me-1"></i> Sign In';
        const loginLockout = createPersistentLockout({
            $form: $loginForm,
            storageKey: 'bpp_login_lockout_until',
            $banner: $('#loginLockoutBanner'),
            $countdownText: $('#loginLockoutCountdownText'),
            $submitBtn: $('#loginSubmitBtn'),
            $attemptsBadge: $('#loginAttemptsBadge'),
            defaultBtnHtml: loginDefaultBtnHtml
        });

        $loginForm.on('submit', function (e) {
            e.preventDefault();

            const $submitBtn = $('#loginSubmitBtn');
            $submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Signing in...');

            $.ajax({
                url: $loginForm.attr('action'),
                method: 'POST',
                data: $loginForm.serialize(),
                success: function (res) {
                    loginLockout.clearLockout();
                    $('#loginErrorAlert').addClass('d-none');
                    if (typeof window.showToast === 'function') {
                        window.showToast(res.message || 'Signed in!', 'success');
                    }
                    setTimeout(function () {
                        window.location.href = res.redirect_url;
                    }, 350);
                },
                error: function (xhr) {
                    const data = xhr.responseJSON || {};
                    $('#login_password').val('');

                    if (typeof data.attempts_used !== 'undefined') {
                        $('#loginAttemptsBadge')
                            .removeClass('d-none')
                            .text(`Attempt ${data.attempts_used} / 5`);
                    }

                    const $errorAlert = $('#loginErrorAlert');
                    const $errorList = $('#loginErrorList').empty();

                    if (data.errors) {
                        Object.values(data.errors).forEach(function (msgs) {
                            msgs.forEach(function (msg) {
                                $errorList.append(`<li>${$('<div>').text(msg).html()}</li>`);
                            });
                        });
                        $errorAlert.removeClass('d-none');
                    } else if (data.message) {
                        $errorList.append(`<li>${$('<div>').text(data.message).html()}</li>`);
                        $errorAlert.removeClass('d-none');
                    }

                    if (xhr.status === 429 || data.locked) {
                        const lockSec = parseInt(data.lockout_remaining || '30', 10);
                        loginLockout.startCountdown(lockSec);
                    } else {
                        $submitBtn.prop('disabled', false).html(loginDefaultBtnHtml);
                    }
                }
            });
        });
    }

    // =========================================================================
    // 3. Seamless Registration with Math CAPTCHA & Persistent 30s Lockout
    // =========================================================================
    const $regForm = $('#ajaxRegisterForm');
    if ($regForm.length) {
        const regDefaultBtnHtml = '<i class="bi bi-person-plus me-1"></i> Register Account';
        const regLockout = createPersistentLockout({
            $form: $regForm,
            storageKey: 'bpp_register_lockout_until',
            $banner: $('#registerLockoutBanner'),
            $countdownText: $('#lockoutCountdownText'),
            $submitBtn: $('#registerSubmitBtn'),
            $attemptsBadge: $('#registerAttemptsBadge'),
            defaultBtnHtml: regDefaultBtnHtml
        });

        $('#refreshCaptchaBtn').on('click', function () {
            const $btn = $(this).prop('disabled', true);
            $.getJSON($regForm.data('captcha-url'), function (res) {
                if (res.captcha_question) {
                    $('#captchaQuestionDisplay').text(`${res.captcha_question} = ?`);
                    $('#captcha_answer').val('').focus();
                }
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        $regForm.on('submit', function (e) {
            e.preventDefault();

            const $submitBtn = $('#registerSubmitBtn');
            $submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Verifying...');

            $.ajax({
                url: $regForm.attr('action'),
                method: 'POST',
                data: $regForm.serialize(),
                success: function (res) {
                    regLockout.clearLockout();
                    $('#registerErrorAlert').addClass('d-none');
                    if (typeof window.showToast === 'function') {
                        window.showToast(res.message || 'Registration successful!', 'success');
                    }
                    setTimeout(function () {
                        window.location.href = res.redirect_url;
                    }, 400);
                },
                error: function (xhr) {
                    const data = xhr.responseJSON || {};

                    if (data.captcha_question) {
                        $('#captchaQuestionDisplay').text(`${data.captcha_question} = ?`);
                    }
                    $('#captcha_answer').val('');

                    if (typeof data.attempts_used !== 'undefined') {
                        $('#registerAttemptsBadge')
                            .removeClass('d-none')
                            .text(`Attempt ${data.attempts_used} / 5`);
                    }

                    const $errorAlert = $('#registerErrorAlert');
                    const $errorList = $('#registerErrorList').empty();

                    if (data.errors) {
                        Object.values(data.errors).forEach(function (msgs) {
                            msgs.forEach(function (msg) {
                                $errorList.append(`<li>${$('<div>').text(msg).html()}</li>`);
                            });
                        });
                        $errorAlert.removeClass('d-none');
                    } else if (data.message) {
                        $errorList.append(`<li>${$('<div>').text(data.message).html()}</li>`);
                        $errorAlert.removeClass('d-none');
                    }

                    if (xhr.status === 429 || data.locked) {
                        const lockSec = parseInt(data.lockout_remaining || '30', 10);
                        regLockout.startCountdown(lockSec);
                    } else {
                        $submitBtn.prop('disabled', false).html(regDefaultBtnHtml);
                    }
                }
            });
        });
    }
});