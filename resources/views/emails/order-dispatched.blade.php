<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Order Dispatched — SKARDU ORCHARDS</title>
</head>
<body style="margin:0;padding:24px 12px;background:#F7F5F0;color:#23201E;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;">
    @php $s = \App\Services\SettingService::all(); @endphp
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;margin:0 auto;background:#FCFBF8;border:1px solid #DFD7C8;">
        <tr>
            <td style="padding:32px 32px 24px;text-align:center;border-bottom:1px solid #EAE2D7;">
                <div style="font-size:11px;letter-spacing:0.18em;text-transform:uppercase;color:#4A5A46;">DISPATCHED FROM SKARDU</div>
                <h1 style="margin:10px 0 6px;font-family:Georgia,serif;font-weight:400;font-size:28px;color:#23201E;">Your Harvest Parcel Is On Its Way</h1>
                <p style="margin:0;font-size:14px;color:#534D47;">Order {{ $order->order_number }} · {{ $order->shipping_city }}</p>
            </td>
        </tr>
        <tr>
            <td style="padding:28px 32px;">
                <p style="margin:0 0 18px;font-size:14px;line-height:1.65;color:#23201E;">
                    Assalam-o-Alaikum {{ $order->customer_name }}, your SKARDU ORCHARDS order has been hand-graded, sealed, and handed over to our courier partner.
                </p>

                <div style="background:#E7ECE5;border-left:3px solid #4A5A46;padding:16px 18px;margin-bottom:22px;">
                    <div style="font-size:11px;letter-spacing:0.14em;text-transform:uppercase;color:#4A5A46;font-weight:600;">Courier &amp; Tracking Reference</div>
                    <div style="margin-top:8px;font-size:15px;color:#23201E;">
                        Courier: <strong>{{ $order->courier_name }}</strong><br>
                        Tracking #: <strong>{{ $order->tracking_number }}</strong>
                    </div>
                </div>

                <div style="text-align:center;margin:22px 0;">
                    <a href="{{ $trackingPageUrl }}" style="display:inline-block;background:#542C2C;color:#F7F5F0;text-decoration:none;padding:12px 26px;font-size:12px;letter-spacing:0.16em;text-transform:uppercase;font-weight:600;">
                        Track Your Parcel Live
                    </a>
                </div>

                <div style="margin-top:18px;padding-top:16px;border-top:1px solid #EAE2D7;font-size:13px;color:#534D47;">
                    <strong>Delivering To:</strong> {{ $order->shipping_address }}, {{ $order->shipping_city }}, {{ $order->shipping_province }}<br>
                    <strong>Total:</strong> PKR {{ number_format($order->total_pkr) }} ({{ $order->payment_method === 'bank_transfer' ? 'Bank Transfer' : 'Cash on Delivery' }})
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
