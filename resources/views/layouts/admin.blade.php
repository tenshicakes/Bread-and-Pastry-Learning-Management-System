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
    <title>@yield('title', 'Admin Portal') - {{ $setting->system_name }}</title>
    @vite(['resources/css/app.css', 'resources/css/portal.css', 'resources/css/admin/admin.css', 'resources/js/app.js', 'resources/js/admin/admin.js'])
</head>
<body class="portal-body">
    <aside id="portalSidebar" class="portal-sidebar">
        <div class="brand-box d-flex align-items-center gap-2">
            @if ($setting->logo_path)
                <img src="{{ asset('storage/' . $setting->logo_path) }}" alt="Logo" width="38" height="38" class="rounded-circle bg-white p-1 object-fit-cover">
            @else
                <span class="badge bg-primary p-2 rounded-circle"><i class="bi bi-shield-lock fs-6"></i></span>
            @endif
            <div class="overflow-hidden">
                <div class="fw-bold text-white text-truncate small">{{ $setting->system_name }}</div>
                <span class="badge bg-primary-subtle text-primary-emphasis" style="font-size: 0.68rem;">ADMIN PORTAL</span>
            </div>
        </div>

        <nav class="nav flex-column py-3 flex-grow-1">
            <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <i class="bi bi-grid-1x2"></i> Dashboard
            </a>
            <a href="{{ route('admin.enrollment.index') }}" class="nav-link {{ request()->routeIs('admin.enrollment.*') ? 'active' : '' }}">
                <i class="bi bi-diagram-3"></i> Batch Enrollment
            </a>
            <a href="{{ route('admin.users.index') }}" class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                <i class="bi bi-people"></i> User Management
            </a>
            <a href="{{ route('admin.backups.index') }}" class="nav-link {{ request()->routeIs('admin.backups.*') ? 'active' : '' }}">
                <i class="bi bi-database-down"></i> System Backup
            </a>
            <a href="{{ route('admin.logs.index') }}" class="nav-link {{ request()->routeIs('admin.logs.*') ? 'active' : '' }}">
                <i class="bi bi-journal-text"></i> Access & Tx Logs
            </a>
            <a href="{{ route('admin.profile.index') }}" class="nav-link {{ request()->routeIs('admin.profile.*') ? 'active' : '' }}">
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
                <h5 class="mb-0 fw-bold text-dark">@yield('page-title', 'Administration')</h5>
            </div>

            <div class="d-flex align-items-center gap-3">
                <div class="text-end d-none d-sm-block">
                    <div class="fw-semibold small text-dark">{{ $user->name }}</div>
                    <div class="text-muted" style="font-size: 0.75rem;">{{ '@' . $user->username }}</div>
                </div>
                <img src="{{ $user->avatar_path ? asset('storage/' . $user->avatar_path) : 'https://ui-avatars.com/api/?name=' . urlencode($user->name) . '&background=0d6efd&color=fff' }}"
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