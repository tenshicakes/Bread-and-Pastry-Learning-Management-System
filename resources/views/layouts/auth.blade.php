@php
    $setting = \App\Models\SystemSetting::current();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') - {{ $setting->system_name }}</title>
    @vite(['resources/css/app.css', 'resources/css/auth/auth.css', 'resources/js/app.js', 'resources/js/auth/auth.js'])
</head>
<body class="auth-bg">
    <div class="card auth-card">
        <div class="auth-header">
            @if ($setting->logo_path)
                <img src="{{ asset('storage/' . $setting->logo_path) }}" alt="System Logo" class="auth-brand-logo mb-2">
            @else
                <div class="d-inline-flex align-items-center justify-content-center auth-brand-logo mb-2 text-dark">
                    <i class="bi bi-shop fs-3 text-warning-emphasis"></i>
                </div>
            @endif
            <h5 class="mb-0 fw-bold">{{ $setting->system_name }}</h5>
            <small class="text-white-50">@yield('subtitle')</small>
        </div>

        <div class="card-body p-4">
            @yield('content')
        </div>
    </div>
</body>
</html>