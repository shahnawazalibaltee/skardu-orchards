<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Order Delivered — SKARDU ORCHARDS</title>
</head>
<body style="margin:0;padding:24px 12px;background:#F7F5F0;color:#23201E;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;">
    @php $s = \App\Services\SettingService::all(); @endphp
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;margin:0 auto;background:#FCFBF8;border:1px solid #DFD7C8;">
        <tr>
            <td style="padding:32px 32px 24px;text-align:center;border-bottom:1px solid #EAE2D7;">
                <div style="font-size:11px;letter-spacing:0.18em;text-transform:uppercase;color:#6B5444;">DELIVERED · {{ $order->order_number }}</div>
                <h1 style="margin:10px 0 6px;font-family:Georgia,serif;font-weight:400;font-size:28px;color:#23201E;">May Your Table Enjoy the Harvest</h1>
            </td>
        </tr>
        <tr>
            <td style="padding:28px 32px;">
                <p style="margin:0 0 16px;font-size:14px;line-height:1.7;color:#23201E;">
                    Assalam-o-Alaikum {{ $order->customer_name }}, your SKARDU ORCHARDS parcel ({{ $order->order_number }}) has been marked delivered. Because our harvests are 100% pure and unsulfured, we recommend sealing opened pouches tightly and storing cool in warm weather.
                </p>
                <p style="margin:0 0 22px;font-size:14px;line-height:1.7;color:#534D47;">
                    We would be honoured to hear your tasting impressions — your verified review helps fellow households discover genuine Baltistan harvests.
                </p>
                <div style="text-align:center;margin:20px 0;">
                    <a href="{{ $firstProductUrl }}" style="display:inline-block;background:#542C2C;color:#F7F5F0;text-decoration:none;padding:12px 26px;font-size:12px;letter-spacing:0.16em;text-transform:uppercase;font-weight:600;">
                        Share Your Tasting Review
                    </a>
                </div>
            </td>
        </tr>
        <tr>
            <td style="padding:18px 32px;background:#2B1717;color:#F7F5F0;text-align:center;font-size:11px;letter-spacing:0.12em;text-transform:uppercase;line-height:1.8;">
                SKARDU ORCHARDS · From the High Valleys of Baltistan<br>
                <span style="opacity:0.78;letter-spacing:0.06em;text-transform:none;">{{ $s['contact_email'] }}@if (!empty($s['phone'])) · {{ $s['phone'] }}@endif</span>
            </td>
        </tr>
    </table>
</body>
</html>
