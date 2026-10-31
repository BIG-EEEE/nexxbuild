<?php

use App\Http\Controllers\Public\CartController;
use App\Http\Controllers\Public\CheckoutController;
use App\Http\Controllers\Public\DemoPaymentController;
use App\Http\Controllers\Public\PaymentCallbackController;
use App\Http\Controllers\Public\PaystackWebhookController;
use App\Http\Controllers\Public\ReceiptController;
use App\Http\Controllers\Public\ShopController;
use App\Http\Controllers\Public\StripeWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
Route::get('/shop/{product}', [ShopController::class, 'show'])->name('shop.show');

Route::get('/cart', [CartController::class, 'show'])->name('cart.show');
Route::post('/cart/items/{product}', [CartController::class, 'store'])->name('cart.items.store');
Route::patch('/cart/items/{product}', [CartController::class, 'update'])->name('cart.items.update');
Route::delete('/cart/items/{product}', [CartController::class, 'destroy'])->name('cart.items.destroy');

Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout', [CheckoutController::class, 'store'])
    ->middleware('throttle:10,1,checkout-store')
    ->name('checkout.store');

Route::get('/checkout/callback', PaymentCallbackController::class)->name('checkout.callback');

// M17.2 — demo-mode-only stand-in for a real hosted payment page. Both
// actions 404 outright unless DemoMode::enabled(); a normal customer
// install never links to either.
Route::get('/checkout/demo-pay/{reference}', [DemoPaymentController::class, 'show'])->name('checkout.demo-pay');
Route::get('/checkout/demo-pay/{reference}/cancel', [DemoPaymentController::class, 'cancel'])->name('checkout.demo-pay.cancel');

// No `signed` route-level middleware — ReceiptController itself accepts
// either a valid signature or an authenticated owner/staff member, so a
// signed link and a logged-in "view it again" visit both work (M11 §15).
Route::get('/receipt/{order}', [ReceiptController::class, 'show'])->name('receipt.show');

Route::post('/webhooks/paystack', PaystackWebhookController::class)->name('webhooks.paystack');
Route::post('/webhooks/stripe', StripeWebhookController::class)->name('webhooks.stripe');
