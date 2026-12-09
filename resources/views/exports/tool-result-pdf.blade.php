<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }} Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: 12px; line-height: 1.5; }
        .header { border-bottom: 2px solid #4f46e5; padding-bottom: 10px; margin-bottom: 18px; }
        .header h1 { margin: 0 0 4px 0; font-size: 18px; color: #312e81; }
        .meta { color: #64748b; font-size: 10px; }
        .section-title { font-size: 13px; font-weight: bold; margin: 16px 0 8px; color: #1e293b; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background-color: #f1f5f9; font-weight: bold; }
        .code-box { background: #f8fafc; border: 1px solid #cbd5e1; padding: 10px; font-family: monospace; font-size: 10px; white-space: pre-wrap; word-break: break-all; }
        .note { background: #eef2ff; border-left: 3px solid #4f46e5; padding: 8px 10px; margin-bottom: 8px; font-size: 11px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $title }}</h1>
        <div class="meta">Generated on {{ $generatedAt }} &bull; 100% Free Export from Every Days Tool (everydaystool.com)</div>
    </div>

    @if(! empty($formatted['summary']))
        <div class="section-title">Summary</div>
        <table>
            <thead>
                <tr><th>Metric</th><th>Value</th></tr>
            </thead>
            <tbody>
                @foreach($formatted['summary'] as $item)
                    <tr>
                        <td>{{ $item['label'] ?? '' }}</td>
                        <td><strong>{{ $item['value'] ?? '' }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if(! empty($formatted['table']['headers']))
        <div class="section-title">{{ $formatted['table']['title'] ?? 'Detailed Breakdown' }}</div>
        <table>
            <thead>
                <tr>
                    @foreach($formatted['table']['headers'] as $header)
                        <th>{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($formatted['table']['rows'] ?? [] as $row)
                    <tr>
                        @foreach($row as $cell)
                            <td>{{ is_scalar($cell) ? $cell : json_encode($cell) }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if(! empty($formatted['code_output']['content']))
        <div class="section-title">{{ $formatted['code_output']['label'] ?? 'Output' }}</div>
        <div class="code-box">{{ $formatted['code_output']['content'] }}</div>
    @endif

    @foreach($formatted['notes'] ?? [] as $note)
        <div class="note">{{ $note }}</div>
    @endforeach
</body>
</html>
