@php
    $orders = \App\Models\Order::query()
        ->with('items')
        ->forCustomer($order->user_id, $order->customer_email, $order->customer_phone)
        ->latest('placed_at')
        ->get();

    $totalOrders = $orders->count();
    $deliveredCount = $orders->where('order_status', \App\Models\Order::STATUS_DELIVERED)->count();
    $cancelledCount = $orders->where('order_status', \App\Models\Order::STATUS_CANCELLED)->count();
    $lifetimeSpend = $orders->where('order_status', '!=', \App\Models\Order::STATUS_CANCELLED)->sum('total_pkr');

    $matchedUser = $order->user_id
        ? \App\Models\User::find($order->user_id)
        : \App\Models\User::where('email', $order->customer_email)->first();
@endphp

<div style="display:grid;gap:1.25rem;font-size:0.88rem;color:#23201E;">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:0.75rem;padding-bottom:0.9rem;border-bottom:1px solid rgba(84,44,44,0.14);">
        <div>
            <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.5rem;color:#23201E;line-height:1.15;">
                {{ $order->customer_name }}
            </div>
            <div style="font-size:0.8rem;color:#6B5444;margin-top:0.2rem;">
                {{ $order->customer_phone }} · {{ $order->customer_email }}
            </div>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center;">
            @if ($matchedUser)
                <a href="/admin/users/{{ $matchedUser->id }}/edit" style="background:#542C2C;color:#F7F5F0;padding:0.45rem 0.9rem;font-size:0.72rem;letter-spacing:0.12em;text-transform:uppercase;text-decoration:none;">
                    Open Customer Account →
                </a>
            @else
                <span style="background:#F2EDE4;color:#6B5444;border:1px solid rgba(84,44,44,0.2);padding:0.35rem 0.7rem;font-size:0.7rem;letter-spacing:0.1em;text-transform:uppercase;">
                    Guest Checkout Customer
                </span>
            @endif
        </div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:0.75rem;">
        <div style="background:#FCFBF8;border:1px solid rgba(84,44,44,0.14);padding:0.85rem 1rem;">
            <div style="font-size:0.66rem;letter-spacing:0.14em;text-transform:uppercase;color:#6B5444;">Total Orders</div>
            <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.65rem;color:#542C2C;margin-top:0.2rem;">{{ $totalOrders }}</div>
        </div>
        <div style="background:#FCFBF8;border:1px solid rgba(84,44,44,0.14);padding:0.85rem 1rem;">
            <div style="font-size:0.66rem;letter-spacing:0.14em;text-transform:uppercase;color:#4A5A46;">Delivered</div>
            <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.65rem;color:#4A5A46;margin-top:0.2rem;">{{ $deliveredCount }}</div>
        </div>
        <div style="background:#FCFBF8;border:1px solid rgba(84,44,44,0.14);padding:0.85rem 1rem;">
            <div style="font-size:0.66rem;letter-spacing:0.14em;text-transform:uppercase;color:#991B1B;">Cancelled</div>
            <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.65rem;color:#991B1B;margin-top:0.2rem;">{{ $cancelledCount }}</div>
        </div>
        <div style="background:#FCFBF8;border:1px solid rgba(84,44,44,0.14);padding:0.85rem 1rem;">
            <div style="font-size:0.66rem;letter-spacing:0.14em;text-transform:uppercase;color:#6B5444;">Lifetime Spend</div>
            <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.55rem;color:#23201E;margin-top:0.2rem;">PKR {{ number_format($lifetimeSpend) }}</div>
        </div>
    </div>

    <div style="overflow-x:auto;border:1px solid rgba(84,44,44,0.14);background:#FCFBF8;">
        <table style="width:100%;border-collapse:collapse;font-size:0.82rem;">
            <thead>
                <tr style="background:#F2EDE4;text-align:left;">
                    <th style="padding:0.65rem 0.75rem;font-size:0.68rem;letter-spacing:0.12em;text-transform:uppercase;color:#542C2C;">Order #</th>
                    <th style="padding:0.65rem 0.75rem;font-size:0.68rem;letter-spacing:0.12em;text-transform:uppercase;color:#542C2C;">Date</th>
                    <th style="padding:0.65rem 0.75rem;font-size:0.68rem;letter-spacing:0.12em;text-transform:uppercase;color:#542C2C;">Items &amp; City</th>
                    <th style="padding:0.65rem 0.75rem;font-size:0.68rem;letter-spacing:0.12em;text-transform:uppercase;color:#542C2C;">Status</th>
                    <th style="padding:0.65rem 0.75rem;font-size:0.68rem;letter-spacing:0.12em;text-transform:uppercase;color:#542C2C;text-align:right;">Total</th>
                    <th style="padding:0.65rem 0.75rem;"></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($orders as $hist)
                    <tr style="border-top:1px solid rgba(84,44,44,0.1);">
                        <td style="padding:0.7rem 0.75rem;font-weight:600;white-space:nowrap;">
                            {{ $hist->order_number }}
                            @if ($hist->id === $order->id)
                                <span style="font-size:0.65rem;color:#542C2C;display:block;font-weight:400;">Current Order</span>
                            @endif
                        </td>
                        <td style="padding:0.7rem 0.75rem;color:#6B5444;white-space:nowrap;">{{ $hist->placed_at?->format('d M Y, H:i') }}</td>
                        <td style="padding:0.7rem 0.75rem;">
                            <div>{{ $hist->items->map(fn ($i) => "{$i->quantity}× {$i->product_name} ({$i->weight_label})")->implode(', ') }}</div>
                            <div style="font-size:0.74rem;color:#6B5444;">{{ $hist->shipping_city }} · {{ strtoupper($hist->payment_method) }}</div>
                        </td>
                        <td style="padding:0.7rem 0.75rem;white-space:nowrap;">
                            <div>{{ \App\Models\Order::orderStatusLabels()[$hist->order_status] ?? $hist->order_status }}</div>
                            <div style="font-size:0.72rem;color:#6B5444;">{{ \App\Models\Order::paymentStatusLabels()[$hist->payment_status] ?? $hist->payment_status }}</div>
                        </td>
                        <td style="padding:0.7rem 0.75rem;text-align:right;font-weight:600;white-space:nowrap;">PKR {{ number_format($hist->total_pkr) }}</td>
                        <td style="padding:0.7rem 0.75rem;text-align:right;white-space:nowrap;">
                            <a href="/admin/orders/{{ $hist->id }}/edit" style="color:#542C2C;text-decoration:underline;font-size:0.76rem;">Open →</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
