<div class="table-responsive">
    <table class="table table-hover align-middle mb-0 small">
        <thead class="table-light">
            <tr>
                <th>Timestamp</th>
                <th>Actor</th>
                <th>Role</th>
                <th>Action</th>
                <th>Target</th>
                <th>Description</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transactionLogs as $log)
                @php
                    $roleVal = $log->role ?? $log->account?->role ?? 'system';
                @endphp
                <tr>
                    <td class="text-nowrap">
                        <div class="fw-semibold">{{ $log->created_at?->format('M d, Y') }}</div>
                        <div class="text-muted" style="font-size: 0.75rem;">{{ $log->created_at?->format('h:i:s A') }}</div>
                    </td>
                    <td>
                        <div class="fw-bold text-dark">{{ $log->account->name ?? 'System' }}</div>
                        @if ($log->account)
                            <div class="text-muted" style="font-size: 0.75rem;">{{ '@' . $log->account->username }}</div>
                        @endif
                    </td>
                    <td><span class="badge bg-light text-dark border text-uppercase">{{ $roleVal }}</span></td>
                    <td><span class="badge bg-primary-subtle text-primary-emphasis text-uppercase">{{ str_replace('_', ' ', $log->action ?? 'action') }}</span></td>
                    <td class="font-monospace">{{ $log->target_model ?? '—' }}</td>
                    <td class="text-dark">{{ $log->description }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">No transaction logs match your filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>