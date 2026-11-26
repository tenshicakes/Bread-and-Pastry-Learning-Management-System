<div class="table-responsive">
    <table class="table table-hover align-middle mb-0 small">
        <thead class="table-light">
            <tr>
                <th>Timestamp</th>
                <th>Level</th>
                <th>Exception / Error Message</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($errorLogs as $idx => $err)
                @php
                    $lvlClass = match ($err['level']) {
                        'EMERGENCY', 'ALERT', 'CRITICAL', 'ERROR' => 'bg-danger',
                        'WARNING' => 'bg-warning text-dark',
                        default => 'bg-info text-dark',
                    };
                @endphp
                <tr>
                    <td class="text-nowrap font-monospace">{{ $err['timestamp'] }}</td>
                    <td><span class="badge {{ $lvlClass }}">{{ $err['level'] }}</span></td>
                    <td>
                        <div class="fw-semibold text-dark text-break">{{ $err['message'] }}</div>
                        @if (!empty($err['trace']))
                            <details class="mt-1">
                                <summary class="text-muted small" style="cursor: pointer;">View Stack Trace</summary>
                                <pre class="bg-dark text-light p-2 rounded mt-1 mb-0" style="font-size: 0.72rem; max-height: 180px; overflow-y: auto;">{{ $err['trace'] }}</pre>
                            </details>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="text-center text-muted py-4">
                        <i class="bi bi-check-circle text-success me-1"></i> No system errors recorded in <code>storage/logs/laravel.log</code>.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>