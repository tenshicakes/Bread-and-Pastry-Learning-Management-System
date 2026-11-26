<div class="table-responsive">
    <table class="table table-hover table-bordered align-middle mb-0 small">
        <thead class="table-light text-center">
            <tr>
                <th class="text-start">Student Name</th>
                <th>Batch</th>
                @foreach ($learningOutcomes as $lo)
                    <th>LO {{ $lo->code }}</th>
                @endforeach
                <th>LO Avg (40%)</th>
                <th>Assessment (60%)</th>
                <th>Final Grade</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr class="text-center">
                    <td class="text-start">
                        <div class="fw-bold text-dark">{{ $row['student']->name }}</div>
                        <div class="text-muted" style="font-size: 0.72rem;">{{ $row['student']->email }}</div>
                    </td>
                    <td><span class="badge bg-light text-dark border">{{ $row['batch'] }}</span></td>
                    @foreach ($learningOutcomes as $lo)
                        @php $val = $row['lo_scores'][$lo->lo_id] ?? null; @endphp
                        <td>
                            @if ($val !== null)
                                <span class="fw-semibold {{ $val >= 75 ? 'text-success' : 'text-danger' }}">{{ number_format($val, 1) }}%</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                    @endforeach
                    <td class="fw-semibold">{{ $row['lo_average'] !== null ? number_format($row['lo_average'], 1) . '%' : '-' }}</td>
                    <td class="fw-semibold">
                        @if ($row['assessment_score'] !== null)
                            <span class="{{ $row['assessment_score'] >= 75 ? 'text-success' : 'text-danger' }}">
                                {{ number_format($row['assessment_score'], 1) }}%
                            </span>
                        @else
                            <span class="text-muted">Not Taken</span>
                        @endif
                    </td>
                    <td class="fw-bold fs-6">{{ number_format($row['final_grade'], 2) }}%</td>
                    <td>
                        @if ($row['passed'])
                            <span class="badge bg-success">PASSED</span>
                        @else
                            <span class="badge bg-danger">FAILED</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 6 + $learningOutcomes->count() }}" class="text-center text-muted py-4">
                        No student records match the current filter criteria.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>