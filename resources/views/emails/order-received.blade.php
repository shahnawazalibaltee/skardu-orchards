<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Confirm Your Order — SKARDU ORCHARDS</title>
</head>
<body style="margin:0;padding:24px 12px;background:#F7F5F0;color:#23201E;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;margin:0 auto;background:#FCFBF8;border:1px solid #DFD7C8;">
        <tr>
            <td style="padding:32px 32px 24px;text-align:center;border-bottom:1px solid #EAE2D7;">
                <div style="font-size:11px;letter-spacing:0.18em;text-transform:uppercase;color:#6B5444;">SKARDU ORCHARDS · BALTISTAN</div>
                <h1 style="margin:10px 0 6px;font-family:Georgia,serif;font-weight:400;font-size:28px;color:#23201E;">
                    Order Received — {{ $order->order_number }}
                </h1>
                <p style="margin:0;font-size:14px;color:#534D47;line-height:1.6;">
                    Assalam-o-Alaikum {{ $order->customer_name }}, thank you for choosing our high-valley harvests.
                </p>
            </td>
        </tr>

        <tr>
            <td style="padding:28px 32px;">
                <div style="background:#F2EDE4;border-left:3px solid #542C2C;padding:16px 18px;margin-bottom:24px;">
                    <div style="font-size:11px;letter-spacing:0.15em;text-transform:uppercase;color:#542C2C;font-weight:600;margin-bottom:6px;">
                        Action Required Before Packing
                    </div>
                    <p style="margin:0 0 14px;font-size:14px;line-height:1.6;color:#23201E;">
                        Please confirm your order with one tap below so our Skardu dispatch desk can hand-grade, pack, and ship your parcel promptly.
                    </p>
                    <a href="{{ $verificationUrl }}" style="display:inline-block;background:#542C2C;color:#F7F5F0;text-decoration:none;padding:12px 24px;font-size:12px;letter-spacing:0.16em;text-transform:uppercase;font-weight:600;">
                        Confirm My Order for Packing
                    </a>
                </div>

                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;font-size:13px;">
                    <thead>
                        <tr>
                            <th align="left" style="padding:8px 0;border-bottom:1px solid #542C2C;font-size:10px;letter-spacing:0.14em;text-transform:uppercase;color:#542C2C;">Harvest Item</th>
                            <th align="center" style="padding:8px 0;border-bottom:1px solid #542C2C;font-size:10px;letter-spacing:0.14em;text-transform:uppercase;color:#542C2C;">Qty</th>
                            <th align="right" style="padding:8px 0;border-bottom:1px solid #542C2C;font-size:10px;letter-spacing:0.14em;text-transform:uppercase;color:#542C2C;">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->items as $item)
                        <tr>
                            <td style="padding:10px 0;border-bottom:1px solid #EAE2D7;">
                                <strong>{{ $item->product_name }}</strong>
                                <div style="font-size:12px;color:#6B5444;">{{ $item->weight_label }}</div>
                                @if (!empty($item->custom_details))
                                <div style="font-size:11px;color:#542C2C;margin-top:3px;">Box Selection: {{ $item->custom_details }}</div>
                                @endif
                            </td>
                            <td align="center" style="padding:10px 0;border-bottom:1px solid #EAE2D7;">{{ $item->quantity }}</td>
                            <td align="right" style="padding:10px 0;border-bottom:1px solid #EAE2D7;">PKR {{ number_format($item->line_total_pkr) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>

                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin-top:16px;font-size:14px;">
                    <tr>
                        <td style="padding:4px 0;color:#534D47;">Subtotal</td>
                        <td align="right" style="padding:4px 0;">PKR {{ number_format($order->subtotal_pkr) }}</td>
                    </tr>
                    @if ($order->discount_pkr > 0)
                    <tr>
                        <td style="padding:4px 0;color:#2f5b3a;">Promo{{ $order->coupon_code ? " ({$order->coupon_code})" : '' }}</td>
                        <td align="right" style="padding:4px 0;color:#2f5b3a;">− PKR {{ number_format($order->discount_pkr) }}</td>
                    </tr>
                    @endif
                    <tr>
                        <td style="padding:4px 0;color:#534D47;">Pakistan Delivery</td>
                        <td align="right" style="padding:4px 0;">{{ $order->shipping_pkr === 0 ? 'Complimentary' : 'PKR ' . number_format($order->shipping_pkr) }}</td>
                    </tr>
                    <tr>
                        <td style="padding:10px 0 0;border-top:1px solid #DFD7C8;font-weight:600;color:#542C2C;">Total ({{ $order->payment_method === 'bank_transfer' ? 'Bank Transfer / IBFT' : 'COD' }})</td>
                        <td align="right" style="padding:10px 0 0;border-top:1px solid #DFD7C8;font-weight:600;color:#542C2C;font-size:16px;">PKR {{ number_format($order->total_pkr) }}</td>
                    </tr>
                </table>

                @if (!empty($order->gift_note))
                <div style="margin-top:16px;padding:12px 14px;background:#F2EDE4;font-size:13px;color:#46352A;line-height:1.55;">
                    <strong style="color:#542C2C;">Included Gift Note:</strong> “{{ $order->gift_note }}”
                </div>
                @endif

                <div style="margin-top:22px;padding-top:16px;border-top:1px solid #EAE2D7;font-size:13px;color:#534D47;line-height:1.6;">
                    <strong style="color:#23201E;">Delivery Address:</strong><br>
                    {{ $order->shipping_address }}, {{ $order->shipping_city }}, {{ $order->shipping_province }}<br>
                    Phone: {{ $order->customer_phone }}
                </div>
            </td>
        </tr>

        @php
            $mailSettings = \App\Services\SettingService::all();
        @endphp
        <tr>
            <td style="padding:18px 32px;background:#2B1717;color:#F7F5F0;text-align:center;font-size:11px;letter-spacing:0.12em;text-transform:uppercase;line-height:1.8;">
                SKARDU ORCHARDS · From the High Valleys of Baltistan<br>
                <span style="opacity:0.78;letter-spacing:0.06em;text-transform:none;">{{ $mailSettings['contact_email'] }}@if (!empty($mailSettings['phone'])) · {{ $mailSettings['phone'] }}@endif</span>
            </td>
        </tr>
    </table>
</body>
</html>
