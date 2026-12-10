<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>New Order Alert — {{ $order->order_number }}</title>
</head>
<body style="margin:0;padding:20px 12px;background:#F7F5F0;color:#23201E;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;margin:0 auto;background:#FCFBF8;border:1px solid #DFD7C8;">
        <tr>
            <td style="padding:24px 28px;background:#3B1D1D;color:#F7F5F0;">
                <div style="font-size:11px;letter-spacing:0.16em;text-transform:uppercase;opacity:0.8;">SKARDU ORCHARDS · DISPATCH ALERT</div>
                <h1 style="margin:8px 0 4px;font-family:Georgia,serif;font-weight:400;font-size:24px;color:#F7F5F0;">
                    New Order {{ $order->order_number }} — PKR {{ number_format($order->total_pkr) }}
                </h1>
                <div style="font-size:13px;opacity:0.85;">
                    {{ $order->payment_method === 'bank_transfer' ? 'Direct Bank Transfer / IBFT / Raast' : 'Cash on Delivery (COD)' }} · {{ $order->shipping_city }}, {{ $order->shipping_province }}
                </div>
            </td>
        </tr>
        <tr>
            <td style="padding:24px 28px;font-size:14px;line-height:1.6;">
                <p style="margin:0 0 14px;">
                    <strong>Customer:</strong> {{ $order->customer_name }}<br>
                    <strong>Phone / WhatsApp:</strong> {{ $order->customer_phone }}<br>
                    <strong>Email:</strong> {{ $order->customer_email }}<br>
                    <strong>Address:</strong> {{ $order->shipping_address }}, {{ $order->shipping_city }}, {{ $order->shipping_province }}
                </p>

                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;font-size:13px;margin:16px 0;">
                    <thead>
                        <tr>
                            <th align="left" style="padding:7px 0;border-bottom:1px solid #542C2C;color:#542C2C;font-size:11px;text-transform:uppercase;">Item</th>
                            <th align="center" style="padding:7px 0;border-bottom:1px solid #542C2C;color:#542C2C;font-size:11px;text-transform:uppercase;">Qty</th>
                            <th align="right" style="padding:7px 0;border-bottom:1px solid #542C2C;color:#542C2C;font-size:11px;text-transform:uppercase;">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->items as $item)
                        <tr>
                            <td style="padding:8px 0;border-bottom:1px solid #EAE2D7;">
                                <strong>{{ $item->product_name }}</strong> ({{ $item->weight_label }})
                                @if (!empty($item->custom_details))
                                <div style="font-size:11px;color:#6B5444;">{{ $item->custom_details }}</div>
                                @endif
                            </td>
                            <td align="center" style="padding:8px 0;border-bottom:1px solid #EAE2D7;">{{ $item->quantity }}</td>
                            <td align="right" style="padding:8px 0;border-bottom:1px solid #EAE2D7;">PKR {{ number_format($item->line_total_pkr) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>

                @if ($order->discount_pkr > 0)
                <p style="margin:4px 0;color:#2f5b3a;"><strong>Promo ({{ $order->coupon_code }}):</strong> − PKR {{ number_format($order->discount_pkr) }}</p>
                @endif
                <p style="margin:4px 0;"><strong>Shipping ({{ $order->shipping_zone_label }}):</strong> {{ $order->shipping_pkr === 0 ? 'Complimentary' : 'PKR ' . number_format($order->shipping_pkr) }}</p>
                <p style="margin:8px 0 18px;font-size:16px;color:#542C2C;"><strong>Grand Total: PKR {{ number_format($order->total_pkr) }}</strong></p>

                @if (!empty($order->gift_note))
                <div style="padding:10px 14px;background:#F2EDE4;margin-bottom:18px;font-size:13px;">
                    <strong>Gift Note:</strong> “{{ $order->gift_note }}”
                </div>
                @endif

                <a href="{{ $adminOrderUrl }}" style="display:inline-block;background:#542C2C;color:#F7F5F0;text-decoration:none;padding:11px 22px;font-size:12px;letter-spacing:0.14em;text-transform:uppercase;font-weight:600;">
                    Open Order in Admin Portal →
                </a>
            </td>
        </tr>
    </table>
</body>
</html>
