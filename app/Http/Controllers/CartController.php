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
            'redirect_to_checkout' => ['nullable', 'boolean'],
        ]);

        try {
            $snapshot = $this->cart->add((int) $data['variant_id'], (int) ($data['quantity'] ?? 1));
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
