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
            ? $user->orders()->with('items')->get()
            : (!empty($recentGuestNumbers)
                ? Order::with('items')->whereIn('order_number', $recentGuestNumbers)->latest('placed_at')->get()
                : collect());

        return Inertia::render('Account', [
            'provinces' => config('skardu.shipping.provinces'),
            'orders' => $orders->map(fn (Order $o) => [
                'order_number' => $o->order_number,
                'placed_at' => $o->placed_at?->format('j F Y'),
                'status_label' => Order::orderStatusLabels()[$o->order_status] ?? $o->order_status,
                'payment_status_label' => Order::paymentStatusLabels()[$o->payment_status] ?? $o->payment_status,
                'total_pkr' => $o->total_pkr,
                'tracking_number' => $o->tracking_number,
                'items_summary' => $o->items->map(fn ($i) => "{$i->quantity}× {$i->product_name} ({$i->weight_label})")->implode(' · '),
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

        $user->addresses()->create($data);

        return back()->with('success', 'Delivery address saved.');
    }

    public function destroyAddress(Request $request, CustomerAddress $address): RedirectResponse
    {
        abort_unless($request->user() && $address->user_id === $request->user()->id, 403);
        $address->delete();

        return back()->with('success', 'Address removed.');
    }
}
