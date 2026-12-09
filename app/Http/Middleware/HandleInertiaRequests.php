<?php

namespace App\Http\Middleware;

use App\Services\CartService;
use App\Services\CatalogService;
use App\Services\SettingService;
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
        $settings = SettingService::all();
        $user = $request->user();

        return [
            ...parent::share($request),
            'site' => [
                'brandName' => $settings['brand_name'],
                'tagline' => $settings['tagline'],
                'origin' => $settings['origin_address'],
                'coordinates' => $settings['coordinates'],
                'contactEmail' => $settings['contact_email'],
                'tradeEmail' => $settings['trade_email'],
                'phone' => $settings['phone'],
                'whatsapp' => $settings['whatsapp_number'] ?: $settings['phone'],
                'whatsappNumber' => $settings['whatsapp_number'] ?: $settings['phone'],
                'hours' => $settings['business_hours'],
                'freeShippingThreshold' => (int) $settings['free_shipping_threshold_pkr'],
                'announcementPrimary' => $settings['announcement_primary'],
                'announcementSecondary' => $settings['announcement_secondary'],
                'instagramUrl' => $settings['instagram_url'],
                'facebookUrl' => $settings['facebook_url'],
                'whatsappConciergeEnabled' => !empty($settings['whatsapp_concierge_enabled']) && $settings['whatsapp_concierge_enabled'] !== '0',
                'whatsappConciergeGreeting' => $settings['whatsapp_concierge_greeting'],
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
