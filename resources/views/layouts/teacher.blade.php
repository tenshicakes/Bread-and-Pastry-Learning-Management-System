@php
    $setting = \App\Models\SystemSetting::current();
    $user = auth()->user();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Teacher Portal') - {{ $setting->system_name }}</title>
    @vite(['resources/css/app.css', 'resources/css/portal.css', 'resources/css/teacher/teacher.css', 'resources/js/app.js', 'resources/js/teacher/teacher.js'])
</head>
<body class="portal-body">
    <aside id="portalSidebar" class="portal-sidebar">
        <div class="brand-box d-flex align-items-center gap-2">
            @if ($setting->logo_path)
                <img src="{{ asset('storage/' . $setting->logo_path) }}" alt="Logo" width="38" height="38" class="rounded-circle bg-white p-1 object-fit-cover">
            @else
                <span class="badge bg-warning text-dark p-2 rounded-circle"><i class="bi bi-shop fs-6"></i></span>
            @endif
            <div class="overflow-hidden">
                <div class="fw-bold text-white text-truncate small">{{ $setting->system_name }}</div>
                <span class="badge bg-warning-subtle text-warning-emphasis" style="font-size: 0.68rem;">TEACHER PORTAL</span>
            </div>
        </div>

        <nav class="nav flex-column py-3 flex-grow-1">
            <a href="{{ route('teacher.dashboard') }}" class="nav-link {{ request()->routeIs('teacher.dashboard') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
            <a href="{{ route('teacher.modules.index') }}" class="nav-link {{ request()->routeIs('teacher.modules.*') || request()->routeIs('teacher.quizzes.*') ? 'active' : '' }}">
                <i class="bi bi-journal-bookmark"></i> Modules & Quizzes
            </a>
            <a href="{{ route('teacher.scoreboard.index') }}" class="nav-link {{ request()->routeIs('teacher.scoreboard.*') ? 'active' : '' }}">
                <i class="bi bi-table"></i> Scoreboard
            </a>
            <a href="{{ route('teacher.activities.index') }}" class="nav-link {{ request()->routeIs('teacher.activities.*') ? 'active' : '' }}">
                <i class="bi bi-activity"></i> Student Activity
            </a>
            <a href="{{ route('teacher.profile.index') }}" class="nav-link {{ request()->routeIs('teacher.profile.*') ? 'active' : '' }}">
                <i class="bi bi-person-circle"></i> Profile & 2FA
            </a>
        </nav>

        <div class="p-3 border-top border-secondary border-opacity-25">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-light btn-sm w-100">
                    <i class="bi bi-box-arrow-left me-1"></i> Logout
                </button>
            </form>
        </div>
    </aside>

    <div class="portal-main">
        <header class="portal-topbar d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2">
                <button id="sidebarToggleBtn" class="btn btn-outline-secondary btn-sm d-lg-none" type="button">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h5 class="mb-0 fw-bold text-dark">@yield('page-title', 'Teacher Workspace')</h5>
            </div>

            <div class="d-flex align-items-center gap-3">
                <div class="text-end d-none sm:block">
                    <div class="fw-semibold small text-dark">{{ $user->name }}</div>
                    <div class="text-muted" style="font-size: 0.75rem;">{{ '@' . $user->username }}</div>
                </div>
                <img src="{{ $user->avatar_path ? asset('storage/' . $user->avatar_path) : 'https://ui-avatars.com/api/?name=' . urlencode($user->name) . '&background=8b4e24&color=fff' }}"
                     alt="Avatar" width="38" height="38" class="rounded-circle object-fit-cover border">
            </div>
        </header>

        <main class="p-4 flex-grow-1">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <ul class="mb-0 ps-3 small">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</body>
</html>