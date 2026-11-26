<div class="table-responsive">
    <table class="table table-hover align-middle mb-0 small">
        <thead class="table-light">
            <tr>
                <th>Date & Time</th>
                <th>Operation</th>
                <th>SQL File / Details</th>
                <th>Size</th>
                <th>Performed By</th>
                <th class="text-end">Restore Point Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($histories as $item)
                @php
                    $rawType = strtolower((string) ($item->type ?? $item->action_type ?? 'backup'));
                    $fileName = $item->file_name ?? $item->filename ?? 'snapshot.sql';
                    $rawTables = is_array($item->tables_included)
                        ? implode(', ', $item->tables_included)
                        : ($item->tables_included ?? (is_array($item->tables) ? implode(', ', $item->tables) : ($item->tables ?? '')));
                    $details = $item->notes ?? $item->description ?? $rawTables;
                    $hasFile = !empty($item->file_path) && \Illuminate\Support\Facades\Storage::disk('local')->exists($item->file_path);

                    if (str_contains($rawType, 'restore')) {
                        if (str_starts_with($fileName, 'uploaded_restore_')) {
                            [$badgeClass, $badgeLabel] = ['bg-warning text-dark', 'SQL Upload Restore'];
                        } else {
                            [$badgeClass, $badgeLabel] = ['bg-success', 'Restore Point Applied'];
                        }
                    } elseif (str_starts_with($fileName, 'breaddb_selected_') || str_contains($rawType, 'selected') || str_contains($rawType, 'partial')) {
                        [$badgeClass, $badgeLabel] = ['bg-info text-dark', 'Selected Tables'];
                    } else {
                        [$badgeClass, $badgeLabel] = ['bg-primary', 'Full Snapshot'];
                    }

                    $displaySize = '—';
                    if (is_numeric($item->file_size)) {
                        $bytes = (int) $item->file_size;
                        if ($bytes < 1024) {
                            $displaySize = $bytes . ' B';
                        } elseif ($bytes < 1048576) {
                            $displaySize = round($bytes / 1024, 1) . ' KB';
                        } else {
                            $displaySize = round($bytes / 1048576, 2) . ' MB';
                        }
                    } elseif (!empty($item->file_size)) {
                        $displaySize = $item->file_size;
                    }

                    $downloadUrl = $isSuperadmin
                        ? route('superadmin.backups.download', $item->backup_id)
                        : route('admin.backups.download', $item->backup_id);

                    $restoreUrl = $isSuperadmin
                        ? route('superadmin.backups.restorePoint', $item->backup_id)
                        : route('admin.backups.restorePoint', $item->backup_id);
                @endphp
                <tr>
                    <td class="text-nowrap">
                        <div class="fw-semibold">{{ $item->created_at?->format('M d, Y') }}</div>
                        <div class="text-muted" style="font-size: 0.75rem;">{{ $item->created_at?->format('h:i:s A') }}</div>
                    </td>
                    <td>
                        <span class="badge {{ $badgeClass }}">{{ $badgeLabel }}</span>
                    </td>
                    <td>
                        <div class="fw-bold text-dark">{{ $fileName }}</div>
                        @if ($details)
                            <div class="text-muted text-truncate" style="max-width: 340px; font-size: 0.75rem;" title="{{ $details }}">
                                {{ $details }}
                            </div>
                        @endif
                    </td>
                    <td class="text-nowrap">{{ $displaySize }}</td>
                    <td>{{ $item->account->name ?? 'System' }}</td>
                    <td class="text-end text-nowrap">
                        @if ($hasFile)
                            <div class="d-inline-flex gap-1">
                                <a href="{{ $downloadUrl }}" class="btn btn-outline-secondary btn-sm" title="Download .sql file">
                                    <i class="bi bi-download"></i> .SQL
                                </a>
                                <form method="POST" action="{{ $restoreUrl }}" class="ajax-restore-point-form">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-success btn-sm" title="Restore database to this snapshot">
                                        <i class="bi bi-arrow-counterclockwise me-1"></i> Restore Point
                                    </button>
                                </form>
                            </div>
                        @else
                            <span class="badge bg-light text-muted border">Log Only</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">No database backups or restore points recorded yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>