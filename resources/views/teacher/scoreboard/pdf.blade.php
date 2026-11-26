<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Student Scoreboard Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; }
        .header { border-bottom: 2px solid #6f3e1d; padding-bottom: 10px; margin-bottom: 15px; }
        .title { font-size: 16px; font-weight: bold; color: #6f3e1d; }
        .meta { font-size: 10px; color: #555; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: center; }
        th { background-color: #f3ece4; font-weight: bold; }
        td.left, th.left { text-align: left; }
        .pass { color: #198754; font-weight: bold; }
        .fail { color: #dc3545; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">{{ $setting->system_name }} — Student Performance Scoreboard</div>
        <div class="meta">
            <strong>Module:</strong> {{ $selectedModule ? $selectedModule->title : 'All' }} |
            <strong>Instructor:</strong> {{ $teacher->name }} |
            <strong>Exported:</strong> {{ $exportedAt }}
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th class="left">Student Name</th>
                <th>Batch</th>
                @foreach ($learningOutcomes as $lo)
                    <th>LO {{ $lo->code }}</th>
                @endforeach
                <th>LO Avg (40%)</th>
                <th>Assessment (60%)</th>
                <th>Final Grade</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td class="left">{{ $row['student']->name }}<br><small>{{ $row['student']->email }}</small></td>
                    <td>{{ $row['batch'] }}</td>
                    @foreach ($learningOutcomes as $lo)
                        @php $val = $row['lo_scores'][$lo->lo_id] ?? null; @endphp
                        <td>{{ $val !== null ? number_format($val, 1) . '%' : '-' }}</td>
                    @endforeach
                    <td>{{ $row['lo_average'] !== null ? number_format($row['lo_average'], 1) . '%' : '-' }}</td>
                    <td>{{ $row['assessment_score'] !== null ? number_format($row['assessment_score'], 1) . '%' : 'Not Taken' }}</td>
                    <td><strong>{{ number_format($row['final_grade'], 2) }}%</strong></td>
                    <td class="{{ $row['passed'] ? 'pass' : 'fail' }}">{{ $row['passed'] ? 'PASSED' : 'FAILED' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 6 + $learningOutcomes->count() }}">No records found for selected filters.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>