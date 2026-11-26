<div class="table-responsive">
    <table class="table table-hover align-middle mb-0 small">
        <thead class="table-light">
            <tr>
                <th>Timestamp</th>
                <th>User Account</th>
                <th>Role</th>
                <th>Event</th>
                <th>IP Address</th>
                <th>Browser / Device</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($accessLogs as $log)
                @php
                    $eventVal = $log->event ?? $log->action ?? 'login';
                    $roleVal = $log->role ?? $log->account?->role;

                    [$badgeClass, $eventLabel] = match ($eventVal) {
                        'login' => ['bg-success', 'Sign In'],
                        'login_2fa' => ['bg-primary', '2FA Verified Sign In'],
                        'logout' => ['bg-secondary', 'Sign Out'],
                        'failed_login' => ['bg-danger', 'Failed Login Attempt'],
                        default => ['bg-info text-dark', ucfirst(str_replace('_', ' ', $eventVal))],
                    };
                @endphp
                <tr>
                    <td class="text-nowrap">
                        <div class="fw-semibold">{{ $log->created_at?->format('M d, Y') }}</div>
                        <div class="text-muted" style="font-size: 0.75rem;">{{ $log->created_at?->format('h:i:s A') }}</div>
                    </td>
                    <td>
                        @if ($log->account)
                            <div class="fw-bold text-dark">{{ $log->account->name }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">{{ '@' . $log->account->username }}</div>
                        @else
                            <span class="text-muted fst-italic">Unknown / Unmatched User</span>
                        @endif
                    </td>
                    <td>
                        @if ($roleVal)
                            <span class="badge bg-light text-dark border text-uppercase">{{ $roleVal }}</span>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td><span class="badge {{ $badgeClass }}">{{ $eventLabel }}</span></td>
                    <td class="font-monospace text-nowrap">{{ $log->ip_address ?? '—' }}</td>
                    <td class="text-muted text-truncate" style="max-width: 260px;" title="{{ $log->user_agent }}">
                        {{ $log->user_agent ?? '—' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">No access logs match your filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>