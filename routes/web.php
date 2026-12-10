<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Route;

// Storefront & Editorial Pages
Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/shop', [StorefrontController::class, 'shop'])->name('shop');
Route::get('/collections/{slug}', [StorefrontController::class, 'category'])->name('category.show');
Route::get('/products/{slug}', [StorefrontController::class, 'product'])->name('product.show');
Route::post('/products/{slug}/reviews', [StorefrontController::class, 'storeReview'])->middleware('throttle:6,1')->name('product.reviews.store');
Route::post('/stock-alerts', [StorefrontController::class, 'storeStockAlert'])->middleware('throttle:10,1')->name('stock-alerts.store');
Route::get('/gifts', [StorefrontController::class, 'gifts'])->name('gifts');
Route::get('/build-a-box', [StorefrontController::class, 'buildBox'])->name('build-box');
Route::get('/journal', [StorefrontController::class, 'journalIndex'])->name('journal.index');
Route::get('/journal/{slug}', [StorefrontController::class, 'journalShow'])->name('journal.show');

Route::get('/our-story', [StorefrontController::class, 'story'])->name('story');
Route::get('/our-origin', [StorefrontController::class, 'origin'])->name('origin');
Route::get('/our-process', [StorefrontController::class, 'process'])->name('process');
Route::get('/quality-sourcing', [StorefrontController::class, 'quality'])->name('quality');

Route::get('/wholesale', [StorefrontController::class, 'wholesale'])->name('wholesale');
Route::get('/contact', [StorefrontController::class, 'contact'])->name('contact');
Route::get('/faqs', [StorefrontController::class, 'faqs'])->name('faqs');
Route::get('/shipping-returns', [StorefrontController::class, 'shippingReturns'])->name('shipping-returns');
Route::get('/privacy-policy', [StorefrontController::class, 'privacy'])->name('privacy');
Route::get('/terms', [StorefrontController::class, 'terms'])->name('terms');
Route::get('/sitemap.xml', [StorefrontController::class, 'sitemap'])->name('sitemap');

// Server-Side Session Cart
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/items', [CartController::class, 'add'])->name('cart.add');
Route::post('/cart/custom-box', [CartController::class, 'addCustomBox'])->name('cart.custom-box');
Route::post('/cart/coupon', [CartController::class, 'applyCoupon'])->middleware('throttle:20,1')->name('cart.coupon.apply');
Route::delete('/cart/coupon', [CartController::class, 'removeCoupon'])->name('cart.coupon.remove');
Route::patch('/cart/items/{variantId}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/items/{variantId}', [CartController::class, 'remove'])->name('cart.remove');
Route::patch('/cart/gift-note', [CartController::class, 'updateGiftNote'])->name('cart.gift-note');

// Public Self-Service Order Tracking
Route::match(['get', 'post'], '/track-order', [CheckoutController::class, 'trackOrder'])->middleware('throttle:25,1')->name('orders.track');

// Checkout & Order Confirmation
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
Route::get('/orders/{orderNumber}/confirmation', [CheckoutController::class, 'confirmation'])->name('orders.confirmation');
Route::get('/orders/{orderNumber}/verify', [CheckoutController::class, 'verifyShow'])->middleware('signed')->name('orders.verify.show');
Route::post('/orders/{orderNumber}/verify/confirm', [CheckoutController::class, 'verifyConfirm'])->middleware('signed')->name('orders.verify.confirm');
Route::post('/orders/{orderNumber}/verify/cancel', [CheckoutController::class, 'verifyCancel'])->middleware('signed')->name('orders.verify.cancel');

// Customer Account & Authentication
Route::get('/account', [AccountController::class, 'index'])->name('account.index');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1')->name('register.store');
Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:6,1')->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:6,1')->name('password.update');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::patch('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile.update');
    Route::post('/account/addresses', [AccountController::class, 'storeAddress'])->name('account.addresses.store');
    Route::patch('/account/addresses/{address}/default', [AccountController::class, 'setDefaultAddress'])->name('account.addresses.default');
    Route::delete('/account/addresses/{address}', [AccountController::class, 'destroyAddress'])->name('account.addresses.destroy');
});

// Inquiries & Newsletter
Route::post('/inquiries', [InquiryController::class, 'store'])->middleware('throttle:12,1')->name('inquiries.store');
Route::post('/newsletter', [InquiryController::class, 'subscribeNewsletter'])->middleware('throttle:12,1')->name('newsletter.subscribe');

// Admin Printable Dispatch Invoice & Packing Slip
Route::get('/admin/orders/{order}/invoice', function (\App\Models\Order $order) {
    abort_unless(auth()->check() && auth()->user()->is_admin, 403);
    $order->load('items');
    return view('admin.order-invoice', ['order' => $order]);
})->middleware('auth')->name('admin.orders.invoice');
