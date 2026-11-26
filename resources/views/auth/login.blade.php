@extends('layouts.auth')

@section('title', 'Sign In')
@section('subtitle', 'Access Your Learning Portal')

@section('content')
    <!-- Persistent 30-Second Lockout Alert Banner -->
    <div id="loginLockoutBanner" class="alert alert-danger py-2 small {{ ($lockoutRemaining ?? 0) > 0 ? '' : 'd-none' }}">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-shield-lock-fill fs-5"></i>
            <div>
                <div class="fw-bold">Sign-In Temporarily Locked</div>
                <div>Too many failed attempts (5/5). Please wait <strong id="loginLockoutCountdownText">{{ $lockoutRemaining ?? 30 }}</strong>s before trying again.</div>
            </div>
        </div>
    </div>

    <!-- Dynamic AJAX Validation Error Box -->
    <div id="loginErrorAlert" class="alert alert-danger py-2 small {{ $errors->any() ? '' : 'd-none' }}">
        <ul id="loginErrorList" class="mb-0 ps-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>

    <form id="ajaxLoginForm"
          method="POST"
          action="{{ route('login.submit') }}"
          data-lockout-remaining="{{ $lockoutRemaining ?? 0 }}"
          data-attempts-used="{{ $attemptsUsed ?? 0 }}">
        @csrf

        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center">
                <label for="login" class="form-label fw-semibold">Email or Username</label>
                <span id="loginAttemptsBadge" class="badge bg-secondary-subtle text-secondary-emphasis {{ ($attemptsUsed ?? 0) > 0 ? '' : 'd-none' }}">
                    Attempt {{ $attemptsUsed ?? 0 }} / 5
                </span>
            </div>
            <input type="text"
                   id="login"
                   name="login"
                   value="{{ old('login') }}"
                   class="form-control @error('login') is-invalid @enderror"
                   placeholder="Enter email or username"
                   required
                   autofocus>
        </div>

        <div class="mb-3">
            <label for="login_password" class="form-label fw-semibold">Password</label>
            <div class="input-group">
                <input type="password"
                       id="login_password"
                       name="password"
                       class="form-control @error('password') is-invalid @enderror"
                       placeholder="Enter password"
                       required>
                <button type="button" class="btn btn-outline-secondary toggle-password" data-target="#login_password" tabindex="-1">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                <label class="form-check-label small" for="remember">Keep me signed in</label>
            </div>
        </div>

        <button type="submit" id="loginSubmitBtn" class="btn btn-bakery w-100 py-2">
            <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
        </button>
    </form>

    <div class="text-center mt-3 pt-3 border-top">
        <span class="small text-muted">Don't have an account?</span>
        <a href="{{ route('register') }}" class="small fw-semibold text-decoration-none">Create an account</a>
    </div>
@endsection