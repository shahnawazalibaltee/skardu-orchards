<?php

namespace App\Http\Controllers;

use App\Models\CustomerAddress;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function index(Request $request): Response
    {
        \App\Services\SeoService::share([
            'title' => 'Customer Account | SKARDU ORCHARDS',
            'robots' => 'noindex, nofollow',
        ]);

        $user = $request->user();
        $recentGuestNumbers = $request->session()->get('recent_order_numbers', []);

        $orders = $user
            ? Order::with('items')->forCustomer($user->id, $user->email, $user->phone)->latest('placed_at')->get()
            : (!empty($recentGuestNumbers)
                ? Order::with('items')->whereIn('order_number', $recentGuestNumbers)->latest('placed_at')->get()
                : collect());

        $memberStats = $user ? [
            'member_since' => $user->created_at?->format('F Y') ?? '2026',
            'total_orders' => $orders->count(),
            'active_orders' => $orders->whereIn('order_status', [
                Order::STATUS_PENDING,
                Order::STATUS_CONFIRMED,
                Order::STATUS_PACKING,
                Order::STATUS_DISPATCHED,
            ])->count(),
            'delivered_orders' => $orders->where('order_status', Order::STATUS_DELIVERED)->count(),
            'lifetime_spend_pkr' => (int) $orders->where('order_status', '!=', Order::STATUS_CANCELLED)->sum('total_pkr'),
        ] : null;

        return Inertia::render('Account', [
            'provinces' => config('skardu.shipping.provinces'),
            'memberStats' => $memberStats,
            'orders' => $orders->map(fn (Order $o) => [
                'order_number' => $o->order_number,
                'placed_at' => $o->placed_at?->format('j F Y'),
                'order_status' => $o->order_status,
                'status_label' => Order::orderStatusLabels()[$o->order_status] ?? $o->order_status,
                'is_pending' => $o->order_status === Order::STATUS_PENDING,
                'is_cancelled' => $o->order_status === Order::STATUS_CANCELLED,
                'verify_url' => $o->order_status === Order::STATUS_PENDING ? $o->verificationUrl() : null,
                'payment_method_label' => $o->payment_method === 'bank_transfer' ? 'Bank Transfer / IBFT' : 'Cash on Delivery',
                'payment_status' => $o->payment_status,
                'payment_status_label' => Order::paymentStatusLabels()[$o->payment_status] ?? $o->payment_status,
                'shipping_city' => $o->shipping_city,
                'shipping_province' => $o->shipping_province,
                'total_pkr' => $o->total_pkr,
                'courier_name' => $o->courier_name,
                'tracking_number' => $o->tracking_number,
                'items_summary' => $o->items->map(fn ($i) => "{$i->quantity}× {$i->product_name} ({$i->weight_label})")->implode(' · '),
                'items' => $o->items->map(fn ($i) => [
                    'product_name' => $i->product_name,
                    'product_slug' => $i->product_slug,
                    'weight_label' => $i->weight_label,
                    'quantity' => $i->quantity,
                    'line_total_pkr' => $i->line_total_pkr,
                    'image' => $i->image_snapshot ?: '/assets/images/cat-dried-apricots.jpg',
                ])->all(),
            ])->all(),
            'addresses' => $user ? $user->addresses()->get()->map(fn (CustomerAddress $a) => [
                'id' => $a->id,
                'label' => $a->label,
                'recipient_name' => $a->recipient_name,
                'phone' => $a->phone,
                'address_line' => $a->address_line,
                'city' => $a->city,
                'province' => $a->province,
                'postal_code' => $a->postal_code,
                'is_default' => (bool) $a->is_default,
            ])->all() : [],
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user, 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:32'],
        ]);

        $user->update($data);

        return back()->with('success', 'Profile details updated.');
    }

    public function storeAddress(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user, 403);

        $data = $request->validate([
            'label' => ['required', 'string', 'max:64'],
            'recipient_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:32'],
            'address_line' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'province' => ['required', 'string', Rule::in(config('skardu.shipping.provinces'))],
            'postal_code' => ['nullable', 'string', 'max:24'],
        ]);

        $user->addresses()->create([
            ...$data,
            'is_default' => $user->addresses()->count() === 0,
        ]);

        return back()->with('success', 'Delivery address saved.');
    }

    public function setDefaultAddress(Request $request, CustomerAddress $address): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $address->user_id === $user->id, 403);

        $user->addresses()->update(['is_default' => false]);
        $address->update(['is_default' => true]);

        return back()->with('success', "{$address->label} set as your default delivery address.");
    }

    public function destroyAddress(Request $request, CustomerAddress $address): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $address->user_id === $user->id, 403);
        $wasDefault = (bool) $address->is_default;
        $address->delete();

        if ($wasDefault) {
            $next = $user->addresses()->first();
            if ($next) {
                $next->update(['is_default' => true]);
            }
        }

        return back()->with('success', 'Address removed.');
    }
}
