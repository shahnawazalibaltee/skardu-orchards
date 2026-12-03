<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Dispatch Invoice &amp; Packing Slip — {{ $order->order_number }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', -apple-system, sans-serif; color: #23201E; background: #F7F5F0; margin: 0; padding: clamp(14px, 3vw, 32px); }
        .sheet { max-width: 820px; margin: 0 auto; background: #FFF; border: 1px solid #D9CFC2; padding: clamp(20px, 4vw, 40px) clamp(18px, 4.5vw, 44px); }
        .top { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 16px; border-bottom: 1px solid #D9CFC2; padding-bottom: 24px; }
        .logo { height: 64px; width: auto; }
        .doc-title { text-align: right; }
        .doc-title h1 { margin: 0; font-family: Georgia, serif; font-size: 24px; color: #542C2C; font-weight: 400; }
        .doc-title p { margin: 4px 0 0; font-size: 12px; color: #6B5444; letter-spacing: 0.08em; text-transform: uppercase; }
        .grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; padding: 22px 0; border-bottom: 1px solid #EAE2D7; font-size: 13px; line-height: 1.55; }
        .label { font-size: 10px; text-transform: uppercase; letter-spacing: 0.14em; color: #6B5444; margin-bottom: 6px; font-weight: 600; }
        .table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        table { width: 100%; border-collapse: collapse; margin-top: 22px; font-size: 13px; min-width: 520px; }
        th { text-align: left; font-size: 10px; letter-spacing: 0.14em; text-transform: uppercase; color: #542C2C; border-bottom: 1px solid #542C2C; padding: 10px 8px 10px 0; }
        td { padding: 12px 8px 12px 0; border-bottom: 1px solid #EAE2D7; vertical-align: top; }
        .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .totals { max-width: 300px; margin: 20px 0 0 auto; font-size: 13px; }
        .totals-row { display: flex; justify-content: space-between; padding: 6px 0; }
        .totals-row.grand { border-top: 1px solid #542C2C; margin-top: 8px; padding-top: 10px; font-size: 16px; font-weight: 600; color: #542C2C; }
        .cod-box { margin-top: 22px; padding: 14px 16px; background: #F7F5F0; border-left: 3px solid #542C2C; font-size: 13px; }
        .actions { max-width: 820px; margin: 0 auto 18px; display: flex; flex-wrap: wrap; justify-content: space-between; gap: 10px; }
        .btn { background: #542C2C; color: #F7F5F0; border: 0; padding: 10px 18px; font-size: 12px; letter-spacing: 0.12em; text-transform: uppercase; cursor: pointer; text-decoration: none; }
        .btn-outline { background: transparent; color: #542C2C; border: 1px solid #542C2C; }
        @media (max-width: 680px) { .grid { grid-template-columns: 1fr; } .doc-title { text-align: left; } }
        @media print { body { background: #FFF; padding: 0; } .sheet { border: 0; padding: 10px; } .actions { display: none; } table { min-width: 0; } }
    </style>
</head>
<body>
    <div class="actions">
        <a href="/admin/orders/{{ $order->id }}/edit" class="btn btn-outline">← Back to Order</a>
        <button onclick="window.print()" class="btn">Print Invoice / Packing Slip</button>
    </div>

    @php
        $storeSettings = \App\Services\SettingService::all();
    @endphp
    <div class="sheet">
        <div class="top">
            <div>
                <img src="{{ asset('assets/brand/logo-primary.png') }}" alt="SKARDU ORCHARDS" class="logo">
                <div style="font-size:12px;color:#6B5444;margin-top:8px;">
                    {{ $storeSettings['origin_address'] }}<br>
                    {{ $storeSettings['contact_email'] }}@if (!empty($storeSettings['phone'])) · {{ $storeSettings['phone'] }}@endif
                </div>
            </div>
            <div class="doc-title">
                <h1>Dispatch Packing Slip &amp; Invoice</h1>
                <p>Order {{ $order->order_number }}</p>
                <p>Placed {{ $order->placed_at?->format('d M Y, g:i A') }}</p>
            </div>
        </div>

        <div class="grid">
            <div>
                <div class="label">Recipient / Ship To</div>
                <strong>{{ $order->customer_name }}</strong><br>
                {{ $order->shipping_address }}<br>
                {{ $order->shipping_city }}, {{ $order->shipping_province }} {{ $order->shipping_postal_code }}<br>
                Tel: {{ $order->customer_phone }}<br>
                {{ $order->customer_email }}
            </div>
            <div>
                <div class="label">Fulfillment &amp; Courier</div>
                Status: <strong>{{ \App\Models\Order::orderStatusLabels()[$order->order_status] ?? $order->order_status }}</strong><br>
                Zone: {{ $order->shipping_zone_label }}<br>
                Courier: {{ $order->courier_name ?: 'Pending Assignment' }}<br>
                Tracking #: {{ $order->tracking_number ?: '—' }}
            </div>
            <div>
                <div class="label">Payment Arrangement</div>
                Method: <strong>{{ $order->payment_method === 'bank_transfer' ? 'Bank Transfer / IBFT / Raast' : 'Cash on Delivery (COD)' }}</strong><br>
                Status: <strong>{{ \App\Models\Order::paymentStatusLabels()[$order->payment_status] ?? $order->payment_status }}</strong><br>
                @if ($order->payment_reference)
                    Ref: {{ $order->payment_reference }}<br>
                @endif
                @if ($order->paid_at)
                    Paid: {{ $order->paid_at->format('d M Y') }}
                @endif
            </div>
        </div>

        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>SKU</th>
                    <th>Harvest Item</th>
                    <th>Pack</th>
                    <th class="num">Qty</th>
                    <th class="num">Unit</th>
                    <th class="num">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                <tr>
                    <td style="color:#6B5444;">{{ $item->sku }}</td>
                    <td>
                        <strong>{{ $item->product_name }}</strong>
                        @if ($item->origin_snapshot)
                            <div style="font-size:11px;color:#6B5444;">{{ $item->origin_snapshot }}</div>
                        @endif
                        @if ($item->custom_details)
                            <div style="font-size:11px;color:#542C2C;margin-top:3px;"><strong>Custom Box Selection:</strong> {{ $item->custom_details }}</div>
                        @endif
                    </td>
                    <td>{{ $item->weight_label }}</td>
                    <td class="num">{{ $item->quantity }}</td>
                    <td class="num">PKR {{ number_format($item->unit_price_pkr) }}</td>
                    <td class="num">PKR {{ number_format($item->line_total_pkr) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        </div>

        <div class="totals">
            <div class="totals-row"><span>Subtotal</span><span>PKR {{ number_format($order->subtotal_pkr) }}</span></div>
            @if ($order->discount_pkr > 0)
            <div class="totals-row" style="color:#4A5A46;"><span>Promo ({{ $order->coupon_code }})</span><span>− PKR {{ number_format($order->discount_pkr) }}</span></div>
            @endif
            <div class="totals-row"><span>Delivery</span><span>{{ $order->shipping_pkr === 0 ? 'Complimentary' : 'PKR ' . number_format($order->shipping_pkr) }}</span></div>
            <div class="totals-row grand"><span>Total</span><span>PKR {{ number_format($order->total_pkr) }}</span></div>
        </div>

        @if ($order->payment_method === 'cod' && $order->payment_status !== 'paid')
        <div class="cod-box">
            <strong>COD Amount to Collect at Delivery:</strong> PKR {{ number_format($order->total_pkr) }}
        </div>
        @endif

        @if ($order->gift_note)
        <div class="cod-box" style="margin-top:12px;">
            <strong>Customer Gift Card Message:</strong> “{{ $order->gift_note }}”
        </div>
        @endif

        @if (!empty($storeSettings['invoice_footer_note']))
        <div style="margin-top:24px;padding-top:14px;border-top:1px solid #EAE2D7;font-size:11.5px;color:#6B5444;line-height:1.55;">
            {{ $storeSettings['invoice_footer_note'] }}
        </div>
        @endif
    </div>
</body>
</html>
