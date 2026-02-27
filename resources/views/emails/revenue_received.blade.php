<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 0; }
        .wrapper { max-width: 600px; margin: 32px auto; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
        .header { background: #065f46; color: #fff; padding: 28px 32px; }
        .header h1 { margin: 0; font-size: 20px; }
        .header p  { margin: 6px 0 0; font-size: 13px; opacity: 0.75; }
        .body   { padding: 28px 32px; color: #333; font-size: 14px; line-height: 1.6; }
        .amount-box { background: #ecfdf5; border: 1px solid #6ee7b7; border-radius: 8px; padding: 20px; text-align: center; margin: 20px 0; }
        .amount-box .label { font-size: 12px; color: #065f46; text-transform: uppercase; letter-spacing: 0.5px; }
        .amount-box .amount { font-size: 32px; font-weight: bold; color: #065f46; }
        table { width: 100%; border-collapse: collapse; margin: 16px 0; font-size: 13px; }
        thead tr { background: #f0fdf4; }
        th { padding: 8px 12px; text-align: left; color: #065f46; font-weight: 600; border-bottom: 1px solid #d1fae5; }
        td { padding: 8px 12px; border-bottom: 1px solid #f0f0f0; }
        td.right { text-align: right; font-family: monospace; }
        .btn  { display: inline-block; margin: 20px 0; background: #059669; color: #fff; padding: 12px 28px; border-radius: 6px; text-decoration: none; font-weight: bold; font-size: 14px; }
        .footer { background: #f7fafc; padding: 16px 32px; font-size: 11px; color: #718096; text-align: center; border-top: 1px solid #e2e8f0; }
        .code { font-family: monospace; background: #f0fdf4; padding: 2px 8px; border-radius: 4px; color: #059669; font-size: 13px; }
    </style>
</head>
<body>
<div class="wrapper">
    <div class="header">
        <h1>💰 Revenue Received</h1>
        <p>{{ $appName }}</p>
    </div>
    <div class="body">
        <p>Hello,</p>
        <p>A postback has been received and revenue has been distributed successfully.</p>

        <div class="amount-box">
            <div class="label">Gross Revenue</div>
            <div class="amount">€{{ number_format((float) $log->revenue_amount_eur, 2) }}</div>
            <div style="font-size:12px; color:#059669; margin-top:4px;">
                Original: {{ $log->revenue_amount }} {{ $log->currency }}
                &nbsp;|&nbsp; Tracking Code: <span class="code">{{ $log->trackingCode?->code ?? 'N/A' }}</span>
            </div>
        </div>

        <p><strong>Distribution Breakdown:</strong></p>
        <table>
            <thead>
                <tr>
                    <th>Payee</th>
                    <th>Role</th>
                    <th class="right">Share (EUR)</th>
                    <th class="right">%</th>
                </tr>
            </thead>
            <tbody>
                @foreach($dists as $dist)
                <tr>
                    <td>{{ $dist['payee_name'] ?? 'User #' . $dist['payee_user_id'] }}</td>
                    <td style="text-transform:capitalize">{{ $dist['payee_role'] }}</td>
                    <td class="right">€{{ number_format((float) $dist['share_amount_eur'], 2) }}</td>
                    <td class="right">{{ number_format((float) $dist['share_percentage'], 1) }}%</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <a href="{{ $appUrl }}" class="btn">Open Dashboard →</a>

        <p style="color:#718096; font-size:12px; margin-top: 24px;">
            Received: {{ now()->format('Y-m-d H:i') }} UTC &nbsp;|&nbsp; IP: {{ $log->ip_address }}
        </p>
    </div>
    <div class="footer">
        © {{ date('Y') }} {{ $appName }} — Confidential
    </div>
</div>
</body>
</html>
