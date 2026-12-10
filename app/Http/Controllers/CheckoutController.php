<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\CatalogService;
use App\Services\OrderService;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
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
        $addresses = $user ? $user->addresses()->get() : collect();
        $defaultAddress = $addresses->first();

        return Inertia::render('Checkout', [
            'shippingZones' => $this->catalog->getShippingZones(),
            'provinces' => config('skardu.shipping.provinces'),
            'paymentMethods' => array_values(config('skardu.payments')),
            'savedAddress' => $defaultAddress ? [
                'id' => $defaultAddress->id,
                'label' => $defaultAddress->label,
                'recipient_name' => $defaultAddress->recipient_name,
                'phone' => $defaultAddress->phone,
                'address_line' => $defaultAddress->address_line,
                'city' => $defaultAddress->city,
                'province' => $defaultAddress->province,
                'postal_code' => $defaultAddress->postal_code,
                'is_default' => (bool) $defaultAddress->is_default,
            ] : null,
            'savedAddresses' => $addresses->map(fn ($a) => [
                'id' => $a->id,
                'label' => $a->label,
                'recipient_name' => $a->recipient_name,
                'phone' => $a->phone,
                'address_line' => $a->address_line,
                'city' => $a->city,
                'province' => $a->province,
                'postal_code' => $a->postal_code,
                'is_default' => (bool) $a->is_default,
            ])->values()->all(),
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
            'coupon_code' => ['nullable', 'string', 'max:40'],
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
        $paymentInstructions = $order->payment_method === 'bank_transfer'
            ? SettingService::get('bank_transfer_instructions', $paymentConfig['instructions'])
            : SettingService::get('cod_instructions', $paymentConfig['instructions']);

        \App\Services\SeoService::share([
            'title' => "Order {$order->order_number} | SKARDU ORCHARDS",
            'robots' => 'noindex, nofollow',
        ]);

        return Inertia::render('OrderConfirmation', [
            'order' => [
                'order_number' => $order->order_number,
                'placed_at' => $order->placed_at?->format('j F Y, g:i A'),
                'order_status' => Order::orderStatusLabels()[$order->order_status] ?? $order->order_status,
                'is_pending' => $order->order_status === Order::STATUS_PENDING,
                'verify_url' => $order->verificationUrl(),
                'payment_method' => $order->payment_method,
                'payment_status' => Order::paymentStatusLabels()[$order->payment_status] ?? $order->payment_status,
                'payment_method_name' => $paymentConfig['name'],
                'payment_instructions' => $paymentInstructions,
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
                'coupon_code' => $order->coupon_code,
                'discount_pkr' => (int) $order->discount_pkr,
                'subtotal_pkr' => $order->subtotal_pkr,
                'shipping_pkr' => $order->shipping_pkr,
                'total_pkr' => $order->total_pkr,
                'items' => $order->items->map(fn ($i) => [
                    'product_name' => $i->product_name,
                    'product_slug' => $i->product_slug,
                    'sku' => $i->sku,
                    'weight_label' => $i->weight_label,
                    'origin_snapshot' => $i->origin_snapshot,
                    'custom_details' => $i->custom_details,
                    'unit_price_pkr' => $i->unit_price_pkr,
                    'quantity' => $i->quantity,
                    'line_total_pkr' => $i->line_total_pkr,
                ])->all(),
            ],
        ]);
    }

    public function verifyShow(string $orderNumber): Response
    {
        $order = Order::query()
            ->with(['items', 'statusLogs'])
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        $paymentConfig = config("skardu.payments.{$order->payment_method}", config('skardu.payments.cod'));
        $paymentInstructions = $order->payment_method === 'bank_transfer'
            ? SettingService::get('bank_transfer_instructions', $paymentConfig['instructions'])
            : SettingService::get('cod_instructions', $paymentConfig['instructions']);

        \App\Services\SeoService::share([
            'title' => "Confirm Order {$order->order_number} | SKARDU ORCHARDS",
            'robots' => 'noindex, nofollow',
        ]);

        return Inertia::render('OrderVerify', [
            'order' => [
                'order_number' => $order->order_number,
                'placed_at' => $order->placed_at?->format('j F Y, g:i A'),
                'order_status' => $order->order_status,
                'order_status_label' => Order::orderStatusLabels()[$order->order_status] ?? $order->order_status,
                'is_pending' => $order->order_status === Order::STATUS_PENDING,
                'is_cancelled' => $order->order_status === Order::STATUS_CANCELLED,
                'payment_method_name' => $paymentConfig['name'],
                'payment_status_label' => Order::paymentStatusLabels()[$order->payment_status] ?? $order->payment_status,
                'customer_name' => $order->customer_name,
                'customer_phone' => $order->customer_phone,
                'shipping_address' => $order->shipping_address,
                'shipping_city' => $order->shipping_city,
                'shipping_province' => $order->shipping_province,
                'courier_name' => $order->courier_name,
                'tracking_number' => $order->tracking_number,
                'subtotal_pkr' => $order->subtotal_pkr,
                'coupon_code' => $order->coupon_code,
                'discount_pkr' => (int) $order->discount_pkr,
                'shipping_pkr' => $order->shipping_pkr,
                'total_pkr' => $order->total_pkr,
                'items' => $order->items->map(fn ($i) => [
                    'product_name' => $i->product_name,
                    'sku' => $i->sku,
                    'weight_label' => $i->weight_label,
                    'custom_details' => $i->custom_details,
                    'quantity' => $i->quantity,
                    'line_total_pkr' => $i->line_total_pkr,
                ])->all(),
            ],
            'confirmUrl' => URL::signedRoute('orders.verify.confirm', ['orderNumber' => $order->order_number]),
            'cancelUrl' => URL::signedRoute('orders.verify.cancel', ['orderNumber' => $order->order_number]),
        ]);
    }

    public function trackOrder(Request $request): Response
    {
        \App\Services\SeoService::share([
            'title' => 'Track Your Order — Live Dispatch & Courier Status | SKARDU ORCHARDS',
            'description' => 'Track your SKARDU ORCHARDS dried fruit or linen gift box order across Pakistan using your order number and email or phone number.',
            'canonical' => url('/track-order'),
        ]);

        $orderNumber = strtoupper(trim((string) $request->input('order_number', $request->query('order', ''))));
        $contact = trim((string) $request->input('contact', ''));
        $trackedOrder = null;
        $errorMessage = null;

        if ($request->isMethod('post')) {
            $request->validate([
                'order_number' => ['required', 'string', 'max:40'],
                'contact' => ['required', 'string', 'max:150'],
            ]);

            $order = Order::query()
                ->with(['items', 'statusLogs'])
                ->whereRaw('UPPER(order_number) = ?', [$orderNumber])
                ->first();

            if ($order && $this->contactMatchesOrder($order, $contact)) {
                $stageIndex = match ($order->order_status) {
                    Order::STATUS_PENDING => 1,
                    Order::STATUS_CONFIRMED => 2,
                    Order::STATUS_PACKING => 3,
                    Order::STATUS_DISPATCHED => 4,
                    Order::STATUS_DELIVERED => 5,
                    default => 0,
                };

                $trackedOrder = [
                    'order_number' => $order->order_number,
                    'placed_at' => $order->placed_at?->format('j F Y, g:i A'),
                    'order_status' => $order->order_status,
                    'order_status_label' => Order::orderStatusLabels()[$order->order_status] ?? $order->order_status,
                    'payment_status_label' => Order::paymentStatusLabels()[$order->payment_status] ?? $order->payment_status,
                    'is_cancelled' => $order->order_status === Order::STATUS_CANCELLED,
                    'stage_index' => $stageIndex,
                    'customer_name' => $order->customer_name,
                    'shipping_city' => $order->shipping_city,
                    'shipping_province' => $order->shipping_province,
                    'shipping_zone_label' => $order->shipping_zone_label,
                    'courier_name' => $order->courier_name,
                    'tracking_number' => $order->tracking_number,
                    'dispatched_at' => $order->dispatched_at?->format('j F Y, g:i A'),
                    'delivered_at' => $order->delivered_at?->format('j F Y, g:i A'),
                    'coupon_code' => $order->coupon_code,
                    'discount_pkr' => (int) $order->discount_pkr,
                    'subtotal_pkr' => $order->subtotal_pkr,
                    'shipping_pkr' => $order->shipping_pkr,
                    'total_pkr' => $order->total_pkr,
                    'items' => $order->items->map(fn ($i) => [
                        'product_name' => $i->product_name,
                        'weight_label' => $i->weight_label,
                        'custom_details' => $i->custom_details,
                        'quantity' => $i->quantity,
                        'line_total_pkr' => $i->line_total_pkr,
                    ])->all(),
                    'status_logs' => $order->statusLogs->map(fn ($l) => [
                        'note' => $l->note,
                        'at' => $l->created_at?->format('d M Y, g:i A'),
                    ])->all(),
                ];
            } else {
                $errorMessage = 'We could not find an order matching that order number and email/phone combination. Please check your confirmation email or message our WhatsApp concierge.';
            }
        }

        return Inertia::render('TrackOrder', [
            'trackedOrder' => $trackedOrder,
            'lookup' => [
                'order_number' => $orderNumber,
                'contact' => $contact,
            ],
            'errorMessage' => $errorMessage,
        ]);
    }

    private function contactMatchesOrder(Order $order, string $contact): bool
    {
        $normalized = strtolower(trim($contact));
        if ($normalized !== '' && strtolower(trim((string) $order->customer_email)) === $normalized) {
            return true;
        }

        $inputDigits = preg_replace('/\D+/', '', $contact);
        $orderDigits = preg_replace('/\D+/', '', (string) $order->customer_phone);

        if (strlen($inputDigits) >= 7 && strlen($orderDigits) >= 7) {
            return substr($inputDigits, -9) === substr($orderDigits, -9);
        }

        return false;
    }

    public function verifyConfirm(string $orderNumber): RedirectResponse
    {
        $order = Order::where('order_number', $orderNumber)->firstOrFail();
        $this->orderService->customerConfirm($order);

        return redirect($order->verificationUrl())
            ->with('success', "Thank you! Order {$order->order_number} is confirmed and queued for packing.");
    }

    public function verifyCancel(Request $request, string $orderNumber): RedirectResponse
    {
        $order = Order::where('order_number', $orderNumber)->firstOrFail();
        if ($order->order_status === Order::STATUS_PENDING) {
            $reason = trim((string) $request->input('reason', '')) ?: 'Cancelled by customer via verification link';
            $this->orderService->cancelAndRestock($order, null, $reason, true);
        }

        return redirect($order->verificationUrl())
            ->with('success', "Order {$order->order_number} has been cancelled.");
    }
}
