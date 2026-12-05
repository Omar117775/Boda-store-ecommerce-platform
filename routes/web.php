<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\OrderTrackingController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\ShopController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Storefront
|--------------------------------------------------------------------------
*/

Route::get('/', HomeController::class)->name('home');

Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
Route::get('/categories/{category:slug}', [CategoryController::class, 'show'])->name('categories.show');
Route::get('/products/{product:slug}', [ProductController::class, 'show'])->name('products.show');

Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::get('/checkout/confirmation/{order:order_number}', [CheckoutController::class, 'confirmation'])
    ->name('checkout.confirmation');

Route::get('/track', [OrderTrackingController::class, 'form'])->name('orders.track');
Route::post('/track', [OrderTrackingController::class, 'lookup'])
    ->middleware('throttle:10,1')
    ->name('orders.track.lookup');
Route::get('/track/{order:order_number}', [OrderTrackingController::class, 'show'])
    ->middleware('signed')
    ->name('orders.track.show');

Route::get('/contact', [ContactController::class, 'show'])->name('contact');
Route::get('/faq', [PageController::class, 'faq'])->name('faq');

/*
|--------------------------------------------------------------------------
| Localisation
|--------------------------------------------------------------------------
*/

Route::get('/locale/{locale}', LocaleController::class)
    ->whereIn('locale', ['ar', 'en'])
    ->name('locale.switch');

/*
|--------------------------------------------------------------------------
| SEO
|--------------------------------------------------------------------------
*/

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

/*
|--------------------------------------------------------------------------
| Guest authentication
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('login.store');

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('register.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Customer account
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified.optional'])->prefix('account')->name('account.')->group(function () {
    Route::view('/', 'account.overview')->name('index');
    Route::view('/orders', 'account.orders')->name('orders');
    Route::get('/orders/{order:order_number}', [\App\Http\Controllers\AccountOrderController::class, 'show'])->name('orders.show');
    Route::view('/addresses', 'account.addresses')->name('addresses');
    Route::view('/profile', 'account.profile')->name('profile');
});

/*
|--------------------------------------------------------------------------
| Staff documents
|--------------------------------------------------------------------------
*/

Route::get('/invoices/{order:order_number}', \App\Http\Controllers\InvoiceController::class)
    ->middleware('auth')
    ->name('invoices.show');

/*
|--------------------------------------------------------------------------
| CMS pages — last, so it never shadows a named route above
|--------------------------------------------------------------------------
*/

Route::get('/{page:slug}', [PageController::class, 'show'])
    ->where('page', '(?!admin$)[A-Za-z0-9_-]+')
    ->name('pages.show');
