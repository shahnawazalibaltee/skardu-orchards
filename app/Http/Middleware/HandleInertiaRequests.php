<?php

namespace App\Http\Middleware;

use App\Services\CartService;
use App\Services\CatalogService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $cartService = app(CartService::class);
        $catalogService = app(CatalogService::class);
        $user = $request->user();

        return [
            ...parent::share($request),
            'site' => [
                'brandName' => config('skardu.brand_name'),
                'tagline' => config('skardu.tagline'),
                'origin' => config('skardu.origin'),
                'coordinates' => config('skardu.coordinates'),
                'contactEmail' => config('skardu.contact_email'),
                'tradeEmail' => config('skardu.trade_email'),
                'phone' => config('skardu.phone'),
                'hours' => config('skardu.hours'),
                'freeShippingThreshold' => config('skardu.shipping.free_threshold_pkr'),
            ],
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'is_admin' => (bool) $user->is_admin,
                ] : null,
            ],
            'cart' => fn () => $cartService->getSnapshot(),
            'searchCatalog' => fn () => array_map(fn ($p) => [
                'id' => $p['id'],
                'slug' => $p['slug'],
                'name' => $p['name'],
                'local_name' => $p['local_name'],
                'origin' => $p['origin'],
                'tasting_notes' => $p['tasting_notes'],
                'category_slug' => $p['category_slug'],
                'image' => $p['image'],
                'starting_price' => $p['starting_price'],
            ], $catalogService->getProducts()),
            'flash' => [
                'id' => fn () => ($request->session()->has('success') || $request->session()->has('error')) ? uniqid('fl_', true) : null,
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
