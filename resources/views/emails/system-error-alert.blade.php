<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>OQARI Error Alert</title>
</head>
<body style="margin:0;padding:24px;background-color:#fbfaf8;font-family:'DM Sans',Arial,sans-serif;color:#111827;">
    <div style="max-width:680px;margin:0 auto;background:#ffffff;border:1px solid #e9ebf0;border-radius:16px;overflow:hidden;">
        <div style="background:#df5826;color:#ffffff;padding:18px 24px;">
            <div style="font-size:11px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;opacity:0.9;">
                OQARI Error Alert &middot; {{ strtoupper((string) ($context['environment'] ?? 'production')) }}
            </div>
            <h1 style="margin:6px 0 0;font-size:18px;font-weight:700;line-height:1.3;">
                {{ class_basename((string) ($context['exception_class'] ?? 'Exception')) }}
            </h1>
        </div>

        <div style="padding:24px;">
            <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:12px;padding:14px 16px;margin-bottom:20px;">
                <div style="font-size:12px;font-weight:700;color:#991b1b;">Pesan Error</div>
                <div style="margin-top:4px;font-size:13px;color:#7f1d1d;word-break:break-word;">
                    {{ $context['message'] ?? '-' }}
                </div>
            </div>

            <table style="width:100%;border-collapse:collapse;font-size:13px;margin-bottom:20px;">
                <tr>
                    <td style="padding:6px 0;color:#7f837e;width:140px;">Lokasi File</td>
                    <td style="padding:6px 0;font-family:monospace;font-weight:600;">{{ $context['file'] ?? '-' }}:{{ $context['line'] ?? 0 }}</td>
                </tr>
                @if(! empty($context['app_frame']))
                    <tr>
                        <td style="padding:6px 0;color:#7f837e;">App Frame</td>
                        <td style="padding:6px 0;font-family:monospace;color:#c94d00;font-weight:600;">{{ $context['app_frame'] }}</td>
                    </tr>
                @endif
                <tr>
                    <td style="padding:6px 0;color:#7f837e;">Toko / Cabang</td>
                    <td style="padding:6px 0;font-weight:600;">
                        {{ $context['shop_name'] ?? 'Platform / Guest' }}
                        @if(! empty($context['shop_id'])) (Shop #{{ $context['shop_id'] }}) @endif
                        @if(! empty($context['branch_id'])) &middot; Branch #{{ $context['branch_id'] }} @endif
                    </td>
                </tr>
                <tr>
                    <td style="padding:6px 0;color:#7f837e;">User / Role</td>
                    <td style="padding:6px 0;">
                        {{ $context['user_id'] ? 'User #'.$context['user_id'].' ('.$context['user_role'].')' : 'Guest' }}
                    </td>
                </tr>
                <tr>
                    <td style="padding:6px 0;color:#7f837e;">Endpoint</td>
                    <td style="padding:6px 0;font-family:monospace;">
                        {{ $context['method'] ?? 'CLI' }} {{ $context['url'] ?? '-' }}
                        @if(! empty($context['route_name'])) ({{ $context['route_name'] }}) @endif
                    </td>
                </tr>
                <tr>
                    <td style="padding:6px 0;color:#7f837e;">Kejadian</td>
                    <td style="padding:6px 0;">Ke-{{ $context['occurrences'] ?? 1 }} &middot; {{ $context['occurred_at'] ?? '' }}</td>
                </tr>
            </table>

            @if(! empty($context['request_payload']))
                <div style="margin-bottom:20px;">
                    <div style="font-size:12px;font-weight:700;color:#111827;margin-bottom:6px;">Request Payload (Sanitized)</div>
                    <pre style="margin:0;background:#fbfaf8;border:1px solid #e9ebf0;border-radius:10px;padding:12px;font-size:11px;overflow-x:auto;white-space:pre-wrap;">{{ json_encode($context['request_payload'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                </div>
            @endif

            @if(! empty($context['trace_excerpt']))
                <div>
                    <div style="font-size:12px;font-weight:700;color:#111827;margin-bottom:6px;">Stack Trace (Top Frames)</div>
                    <pre style="margin:0;background:#111827;color:#f3f4f6;border-radius:10px;padding:12px;font-size:11px;overflow-x:auto;white-space:pre-wrap;">{{ $context['trace_excerpt'] }}</pre>
                </div>
            @endif
        </div>
    </div>
</body>
</html>
