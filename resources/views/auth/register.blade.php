@extends('layouts.auth')

@section('title', 'Register')
@section('subtitle', 'Create a Student or Instructor Account')

@section('content')
    <!-- Persistent 30-Second Lockout Alert Banner -->
    <div id="registerLockoutBanner" class="alert alert-danger py-2 small {{ ($lockoutRemaining ?? 0) > 0 ? '' : 'd-none' }}">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-shield-lock-fill fs-5"></i>
            <div>
                <div class="fw-bold">Registration Temporarily Locked</div>
                <div>Too many failed attempts (5/5). Please wait <strong id="lockoutCountdownText">{{ $lockoutRemaining ?? 30 }}</strong>s before trying again.</div>
            </div>
        </div>
    </div>

    <!-- Dynamic AJAX Validation Error Box -->
    <div id="registerErrorAlert" class="alert alert-danger py-2 small {{ $errors->any() ? '' : 'd-none' }}">
        <ul id="registerErrorList" class="mb-0 ps-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>

    <form id="ajaxRegisterForm"
          method="POST"
          action="{{ route('register.submit') }}"
          data-captcha-url="{{ route('register.captcha') }}"
          data-lockout-remaining="{{ $lockoutRemaining ?? 0 }}"
          data-attempts-used="{{ $attemptsUsed ?? 0 }}">
        @csrf

        <div class="mb-3">
            <label for="name" class="form-label fw-semibold">Full Name</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}"
                   class="form-control @error('name') is-invalid @enderror"
                   placeholder="e.g., Juan Dela Cruz" required>
        </div>

        <div class="mb-3">
            <label for="username" class="form-label fw-semibold">Username</label>
            <input type="text" id="username" name="username" value="{{ old('username') }}"
                   class="form-control @error('username') is-invalid @enderror"
                   placeholder="e.g., juan_baker" required>
        </div>

        <div class="mb-3">
            <label for="email" class="form-label fw-semibold">Email Address</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}"
                   class="form-control @error('email') is-invalid @enderror"
                   placeholder="name@example.com" required>
        </div>

        <div class="mb-3">
            <label for="role" class="form-label fw-semibold">Account Role</label>
            <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required>
                <option value="student" {{ old('role') === 'student' ? 'selected' : '' }}>Student</option>
                <option value="teacher" {{ old('role') === 'teacher' ? 'selected' : '' }}>Teacher / Instructor</option>
            </select>
        </div>

        <div class="mb-3">
            <label for="reg_password" class="form-label fw-semibold">Password</label>
            <div class="input-group">
                <input type="password" id="reg_password" name="password"
                       class="form-control @error('password') is-invalid @enderror"
                       placeholder="Minimum 8 characters" required>
                <button type="button" class="btn btn-outline-secondary toggle-password" data-target="#reg_password" tabindex="-1">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
        </div>

        <div class="mb-3">
            <label for="password_confirmation" class="form-label fw-semibold">Confirm Password</label>
            <div class="input-group">
                <input type="password" id="password_confirmation" name="password_confirmation"
                       class="form-control" placeholder="Re-enter password" required>
                <button type="button" class="btn btn-outline-secondary toggle-password" data-target="#password_confirmation" tabindex="-1">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
        </div>

        <!-- Math CAPTCHA Verification (1 to 20) -->
        <div class="mb-3 p-3 bg-light border rounded">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <label for="captcha_answer" class="form-label fw-semibold small mb-0">
                    <i class="bi bi-shield-check text-primary me-1"></i> Security Verification
                </label>
                <span id="registerAttemptsBadge" class="badge bg-secondary-subtle text-secondary-emphasis {{ ($attemptsUsed ?? 0) > 0 ? '' : 'd-none' }}">
                    Attempt {{ $attemptsUsed ?? 0 }} / 5
                </span>
            </div>

            <div class="input-group">
                <span class="input-group-text bg-white fw-bold font-monospace px-3" id="captchaQuestionDisplay">
                    {{ $captchaQuestion ?? '5 + 7' }} = ?
                </span>
                <input type="number"
                       id="captcha_answer"
                       name="captcha_answer"
                       class="form-control @error('captcha_answer') is-invalid @enderror"
                       placeholder="Enter sum"
                       required>
                <button type="button" id="refreshCaptchaBtn" class="btn btn-outline-secondary" title="Generate new math question">
                    <i class="bi bi-arrow-clockwise"></i>
                </button>
            </div>
            <div class="form-text small">Solve the math question above (numbers 1–20) to verify you are human.</div>
        </div>

        <button type="submit" id="registerSubmitBtn" class="btn btn-bakery w-100 py-2">
            <i class="bi bi-person-plus me-1"></i> Register Account
        </button>
    </form>

    <div class="text-center mt-3 pt-3 border-top">
        <span class="small text-muted">Already have an account?</span>
        <a href="{{ route('login') }}" class="small fw-semibold text-decoration-none">Sign in here</a>
    </div>
@endsection