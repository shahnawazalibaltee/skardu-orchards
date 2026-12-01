<?php

namespace App\Http\Controllers;

use App\Services\CatalogService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StorefrontController extends Controller
{
    public function __construct(private readonly CatalogService $catalog) {}

    public function home(): Response
    {
        $products = $this->catalog->getProducts();
        $giftBox = $this->catalog->findProductBySlug('the-baltistan-harvest-box');

        return Inertia::render('Home', [
            'categories' => $this->catalog->getCategories(),
            'featuredProducts' => $this->catalog->getFeaturedProducts(),
            'allProducts' => $products,
            'giftBox' => $giftBox,
        ]);
    }

    public function shop(Request $request): Response
    {
        return Inertia::render('Shop', [
            'categories' => $this->catalog->getCategories(),
            'products' => $this->catalog->getProducts(),
            'initialCategory' => (string) $request->query('cat', 'all'),
            'initialQuery' => (string) $request->query('q', ''),
        ]);
    }

    public function category(string $slug): Response
    {
        $category = $this->catalog->findCategoryBySlug($slug);
        abort_if(!$category, 404);

        return Inertia::render('Category', [
            'category' => $category,
            'categories' => $this->catalog->getCategories(),
            'products' => $this->catalog->getProductsByCategory($slug),
        ]);
    }

    public function product(string $slug): Response
    {
        $product = $this->catalog->findProductBySlug($slug);
        abort_if(!$product, 404);

        return Inertia::render('Product', [
            'product' => $product,
            'relatedProducts' => $this->catalog->getRelatedProducts($product, 4),
        ]);
    }

    public function gifts(): Response
    {
        return Inertia::render('Gifts', [
            'giftProducts' => $this->catalog->getProductsByCategory('gift-collections'),
        ]);
    }

    public function story(): Response
    {
        return Inertia::render('OurStory');
    }

    public function origin(): Response
    {
        return Inertia::render('OurOrigin');
    }

    public function process(): Response
    {
        return Inertia::render('OurProcess');
    }

    public function quality(): Response
    {
        return Inertia::render('QualitySourcing');
    }

    public function wholesale(): Response
    {
        return Inertia::render('Wholesale');
    }

    public function contact(): Response
    {
        return Inertia::render('Contact');
    }

    public function faqs(): Response
    {
        return Inertia::render('Faqs');
    }

    public function shippingReturns(): Response
    {
        return Inertia::render('ShippingReturns', [
            'shippingZones' => $this->catalog->getShippingZones(),
        ]);
    }

    public function privacy(): Response
    {
        return Inertia::render('PrivacyPolicy');
    }

    public function terms(): Response
    {
        return Inertia::render('Terms');
    }

    public function sitemap()
    {
        $categories = $this->catalog->getCategories();
        $products = $this->catalog->getProducts();

        return response()
            ->view('sitemap', compact('categories', 'products'))
            ->header('Content-Type', 'application/xml');
    }
}
