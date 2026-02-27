<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 0; }
        .wrapper { max-width: 600px; margin: 32px auto; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
        .header { background: #16213e; color: #fff; padding: 28px 32px; }
        .header h1 { margin: 0; font-size: 20px; }
        .header p  { margin: 6px 0 0; font-size: 13px; opacity: 0.75; }
        .body   { padding: 28px 32px; color: #333; font-size: 14px; line-height: 1.6; }
        .stats  { display: flex; gap: 12px; margin: 20px 0; }
        .stat   { flex: 1; background: #f7fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 14px; text-align: center; }
        .stat .label { font-size: 11px; color: #718096; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat .value { font-size: 20px; font-weight: bold; color: #2d3748; margin-top: 4px; }
        .btn    { display: inline-block; margin: 20px 0; background: #4f46e5; color: #fff; padding: 12px 28px; border-radius: 6px; text-decoration: none; font-weight: bold; font-size: 14px; }
        .footer { background: #f7fafc; padding: 16px 32px; font-size: 11px; color: #718096; text-align: center; border-top: 1px solid #e2e8f0; }
    </style>
</head>
<body>
<div class="wrapper">
    <div class="header">
        <h1>📊 Weekly Report Ready</h1>
        <p>{{ $appName }}</p>
    </div>
    <div class="body">
        <p>Hello,</p>
        <p>The weekly revenue distribution report has been generated and is ready for download.</p>

        <div class="stats">
            <div class="stat">
                <div class="label">Period</div>
                <div class="value" style="font-size:14px;">{{ $report->week_start }}</div>
                <div style="font-size:11px; color:#718096;">to {{ $report->week_end }}</div>
            </div>
            <div class="stat">
                <div class="label">File Size</div>
                <div class="value">{{ $report->file_size_kb ?? '–' }} KB</div>
            </div>
            <div class="stat">
                <div class="label">Generated</div>
                <div class="value" style="font-size:14px;">{{ $report->generated_at?->format('d M Y') }}</div>
            </div>
        </div>

        <p>Log in to the dashboard to view and download the full PDF report:</p>
        <a href="{{ $appUrl }}" class="btn">Open Dashboard →</a>

        <p style="color:#718096; font-size:12px; margin-top: 24px;">
            This email was sent automatically by {{ $appName }}. Do not reply.
        </p>
    </div>
    <div class="footer">
        © {{ date('Y') }} {{ $appName }} — Confidential
    </div>
</div>
</body>
</html>
