<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\CatalogService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CatalogService $catalog,
        private readonly OrderService $orderService,
    ) {}

    public function index(Request $request): Response
    {
        \App\Services\SeoService::share([
            'title' => 'Checkout | SKARDU ORCHARDS',
            'robots' => 'noindex, nofollow',
        ]);

        $user = $request->user();
        $defaultAddress = $user?->addresses()->first();

        return Inertia::render('Checkout', [
            'shippingZones' => $this->catalog->getShippingZones(),
            'provinces' => config('skardu.shipping.provinces'),
            'paymentMethods' => array_values(config('skardu.payments')),
            'savedAddress' => $defaultAddress ? [
                'recipient_name' => $defaultAddress->recipient_name,
                'phone' => $defaultAddress->phone,
                'address_line' => $defaultAddress->address_line,
                'city' => $defaultAddress->city,
                'province' => $defaultAddress->province,
                'postal_code' => $defaultAddress->postal_code,
            ] : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_email' => ['required', 'email', 'max:150'],
            'customer_phone' => ['required', 'string', 'max:32'],
            'shipping_address' => ['required', 'string', 'max:255'],
            'shipping_city' => ['required', 'string', 'max:100'],
            'shipping_province' => ['required', 'string', Rule::in(config('skardu.shipping.provinces'))],
            'shipping_postal_code' => ['nullable', 'string', 'max:24'],
            'shipping_zone_code' => ['required', 'string', 'exists:shipping_zones,code'],
            'payment_method' => ['required', 'string', Rule::in(array_keys(config('skardu.payments')))],
            'gift_note' => ['nullable', 'string', 'max:240'],
        ]);

        $order = $this->orderService->placeOrder($validated, $request->user());

        // Authorize guest viewing of their freshly placed order confirmation receipt
        $recent = $request->session()->get('recent_order_numbers', []);
        $recent[] = $order->order_number;
        $request->session()->put('recent_order_numbers', array_slice(array_unique($recent), -10));

        return redirect()->route('orders.confirmation', ['orderNumber' => $order->order_number]);
    }

    public function confirmation(Request $request, string $orderNumber): Response
    {
        $order = Order::query()
            ->with(['items', 'statusLogs'])
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        $user = $request->user();
        $recent = $request->session()->get('recent_order_numbers', []);
        $canView = ($user && ($user->is_admin || $order->user_id === $user->id))
            || in_array($order->order_number, $recent, true);

        abort_unless($canView, 403);

        $paymentConfig = config("skardu.payments.{$order->payment_method}", config('skardu.payments.cod'));

        \App\Services\SeoService::share([
            'title' => "Order {$order->order_number} | SKARDU ORCHARDS",
            'robots' => 'noindex, nofollow',
        ]);

        return Inertia::render('OrderConfirmation', [
            'order' => [
                'order_number' => $order->order_number,
                'placed_at' => $order->placed_at?->format('j F Y, g:i A'),
                'order_status' => Order::orderStatusLabels()[$order->order_status] ?? $order->order_status,
                'payment_status' => Order::paymentStatusLabels()[$order->payment_status] ?? $order->payment_status,
                'payment_method_name' => $paymentConfig['name'],
                'payment_instructions' => $paymentConfig['instructions'],
                'customer_name' => $order->customer_name,
                'customer_email' => $order->customer_email,
                'customer_phone' => $order->customer_phone,
                'shipping_address' => $order->shipping_address,
                'shipping_city' => $order->shipping_city,
                'shipping_province' => $order->shipping_province,
                'shipping_zone_label' => $order->shipping_zone_label,
                'courier_name' => $order->courier_name,
                'tracking_number' => $order->tracking_number,
                'paid_at' => $order->paid_at?->format('j F Y, g:i A'),
                'dispatched_at' => $order->dispatched_at?->format('j F Y, g:i A'),
                'delivered_at' => $order->delivered_at?->format('j F Y, g:i A'),
                'status_logs' => $order->statusLogs->map(fn ($l) => [
                    'note' => $l->note,
                    'at' => $l->created_at?->format('d M Y, g:i A'),
                ])->all(),
                'gift_note' => $order->gift_note,
                'subtotal_pkr' => $order->subtotal_pkr,
                'shipping_pkr' => $order->shipping_pkr,
                'total_pkr' => $order->total_pkr,
                'items' => $order->items->map(fn ($i) => [
                    'product_name' => $i->product_name,
                    'product_slug' => $i->product_slug,
                    'sku' => $i->sku,
                    'weight_label' => $i->weight_label,
                    'origin_snapshot' => $i->origin_snapshot,
                    'unit_price_pkr' => $i->unit_price_pkr,
                    'quantity' => $i->quantity,
                    'line_total_pkr' => $i->line_total_pkr,
                ])->all(),
            ],
        ]);
    }
}
