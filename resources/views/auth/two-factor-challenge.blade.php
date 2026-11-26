@extends('layouts.auth')

@section('title', 'Two-Factor Authentication')

@section('content')
<div class="text-center mb-4">
    <div class="d-inline-flex align-items-center justify-content-center bg-warning-subtle text-warning-emphasis rounded-circle mb-2" style="width: 54px; height: 54px;">
        <i class="bi bi-shield-lock-fill fs-3"></i>
    </div>
    <h5 class="fw-bold mb-1">Two-Factor Verification</h5>
    <p class="text-muted small mb-0">Open <strong>Microsoft Authenticator</strong> and enter the 6-digit verification code for your account.</p>
</div>

<form method="POST" action="{{ route('2fa.verify') }}">
    @csrf

    <div class="mb-3">
        <label class="form-label fw-semibold small">6-Digit Authenticator Code</label>
        <input type="text"
               name="code"
               inputmode="numeric"
               pattern="[0-9]{6}"
               maxlength="6"
               class="form-control form-control-lg text-center fw-bold tracking-widest @error('code') is-invalid @enderror"
               placeholder="000000"
               autofocus
               required>
        @error('code')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <button type="submit" class="btn btn-dark w-100 py-2 fw-semibold">
        <i class="bi bi-check2-circle me-1"></i> Verify & Sign In
    </button>

    <div class="text-center mt-3">
        <a href="{{ route('login') }}" class="small text-muted text-decoration-none">
            <i class="bi bi-arrow-left me-1"></i> Back to Login
        </a>
    </div>
</form>
@endsection