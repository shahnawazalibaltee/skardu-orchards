<?php

namespace App\Http\Controllers;

use App\Services\CartService;
use App\Services\CatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function __construct(
        private readonly CartService $cart,
        private readonly CatalogService $catalog,
    ) {}

    public function index(): Response
    {
        \App\Services\SeoService::share([
            'title' => 'Shopping Bag | SKARDU ORCHARDS',
            'robots' => 'noindex, nofollow',
        ]);

        return Inertia::render('Cart', [
            'shippingZones' => $this->catalog->getShippingZones(),
            'featuredProducts' => $this->catalog->getFeaturedProducts(),
        ]);
    }

    public function add(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:25'],
            'custom_details' => ['nullable', 'string', 'max:500'],
            'redirect_to_checkout' => ['nullable', 'boolean'],
        ]);

        try {
            $snapshot = $this->cart->add(
                (int) $data['variant_id'],
                (int) ($data['quantity'] ?? 1),
                $data['custom_details'] ?? null
            );
            $added = collect($snapshot['items'])->firstWhere('variant_id', (int) $data['variant_id']);
            $label = $added ? "{$added['name']} ({$added['weight']})" : 'harvest lot';
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        if (!empty($data['redirect_to_checkout'])) {
            return redirect()->route('checkout.index');
        }

        return back()->with('success', "Added {$label} to your bag.");
    }

    public function addCustomBox(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'selections' => ['required', 'array', 'min:4', 'max:6'],
            'selections.*' => ['required', 'string', 'max:120'],
            'gift_note' => ['nullable', 'string', 'max:240'],
            'redirect_to_checkout' => ['nullable', 'boolean'],
        ]);

        $numbered = [];
        foreach (array_values($data['selections']) as $idx => $name) {
            $numbered[] = ($idx + 1) . '. ' . trim($name);
        }
        $details = implode(' · ', $numbered);

        try {
            $this->cart->add((int) $data['variant_id'], 1, $details);
            if (filled($data['gift_note'] ?? null)) {
                $this->cart->setGiftNote($data['gift_note']);
            }
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        if (!empty($data['redirect_to_checkout'])) {
            return redirect()->route('checkout.index');
        }

        return redirect()->route('cart.index')
            ->with('success', 'Your bespoke Baltistan Gift Chest has been added to your bag.');
    }

    public function applyCoupon(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40'],
        ]);

        $result = $this->cart->applyCoupon($data['code']);

        if (!$result['valid']) {
            return back()->with('error', $result['message']);
        }

        return back()->with('success', $result['message']);
    }

    public function removeCoupon(): RedirectResponse
    {
        $this->cart->removeCoupon();

        return back()->with('success', 'Promo code removed.');
    }

    public function update(Request $request, int $variantId): RedirectResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:50'],
        ]);

        $this->cart->updateQuantity($variantId, (int) $data['quantity']);

        return back();
    }

    public function remove(int $variantId): RedirectResponse
    {
        $this->cart->remove($variantId);

        return back();
    }

    public function updateGiftNote(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'gift_note' => ['nullable', 'string', 'max:240'],
        ]);

        $this->cart->setGiftNote($data['gift_note'] ?? '');

        return back()->with('success', 'Gift note updated.');
    }
}
