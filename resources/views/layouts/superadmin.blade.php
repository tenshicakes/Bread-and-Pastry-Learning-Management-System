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
    <title>@yield('title', 'Superadmin Portal') - {{ $setting->system_name }}</title>
    @vite(['resources/css/app.css', 'resources/css/portal.css', 'resources/css/superadmin/superadmin.css', 'resources/js/app.js', 'resources/js/superadmin/superadmin.js'])
</head>
<body class="portal-body">
    <aside id="portalSidebar" class="portal-sidebar">
        <div class="brand-box d-flex align-items-center gap-2">
            @if ($setting->logo_path)
                <img src="{{ asset('storage/' . $setting->logo_path) }}" alt="Logo" width="38" height="38" class="rounded-circle bg-white p-1 object-fit-cover">
            @else
                <span class="badge bg-danger p-2 rounded-circle"><i class="bi bi-stars fs-6"></i></span>
            @endif
            <div class="overflow-hidden">
                <div class="fw-bold text-white text-truncate small">{{ $setting->system_name }}</div>
                <span class="badge bg-danger-subtle text-danger-emphasis" style="font-size: 0.68rem;">SUPERADMIN</span>
            </div>
        </div>

        <nav class="nav flex-column py-3 flex-grow-1">
            <a href="{{ route('superadmin.dashboard') }}" class="nav-link {{ request()->routeIs('superadmin.dashboard') ? 'active' : '' }}">
                <i class="bi bi-grid-1x2"></i> Dashboard
            </a>
            <a href="{{ route('superadmin.enrollment.index') }}" class="nav-link {{ request()->routeIs('superadmin.enrollment.*') ? 'active' : '' }}">
                <i class="bi bi-diagram-3"></i> Batch Enrollment
            </a>
            <a href="{{ route('superadmin.users.index') }}" class="nav-link {{ request()->routeIs('superadmin.users.*') ? 'active' : '' }}">
                <i class="bi bi-people-fill"></i> All Users & 2FA Reset
            </a>
            <a href="{{ route('superadmin.settings.index') }}" class="nav-link {{ request()->routeIs('superadmin.settings.*') ? 'active' : '' }}">
                <i class="bi bi-sliders"></i> System Settings
            </a>
            <a href="{{ route('superadmin.backups.index') }}" class="nav-link {{ request()->routeIs('superadmin.backups.*') ? 'active' : '' }}">
                <i class="bi bi-database-down"></i> System Backup
            </a>
            <a href="{{ route('superadmin.logs.index') }}" class="nav-link {{ request()->routeIs('superadmin.logs.*') ? 'active' : '' }}">
                <i class="bi bi-bug"></i> System & Error Logs
            </a>
            <a href="{{ route('superadmin.profile.index') }}" class="nav-link {{ request()->routeIs('superadmin.profile.*') ? 'active' : '' }}">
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
                <h5 class="mb-0 fw-bold text-dark">@yield('page-title', 'Superadmin Control Center')</h5>
            </div>

            <div class="d-flex align-items-center gap-3">
                <div class="text-end d-none d-sm-block">
                    <div class="fw-semibold small text-dark">{{ $user->name }}</div>
                    <div class="text-muted" style="font-size: 0.75rem;">{{ '@' . $user->username }}</div>
                </div>
                <img src="{{ $user->avatar_path ? asset('storage/' . $user->avatar_path) : 'https://ui-avatars.com/api/?name=' . urlencode($user->name) . '&background=dc3545&color=fff' }}"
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