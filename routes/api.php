<?php

use App\Http\Controllers\Customer\VoucherController;
use App\Http\Controllers\Public\AvailabilityController;
use App\Http\Controllers\Public\PaymentWebhookController;
use App\Http\Controllers\Public\PriceQuoteController;
use Illuminate\Support\Facades\Route;

/*
| Endpoint JSON (docs/KONTRAK-ROUTING.md §7).
*/

Route::get('/availability', [AvailabilityController::class, 'check'])->name('api.availability');

// Estimasi harga untuk reschedule & pratinjau biaya (memakai PricingService).
Route::get('/price-quote', [PriceQuoteController::class, 'show'])->name('api.price-quote');

// Validasi voucher memakai sesi login milik halaman checkout, jadi
// middleware `web` ditambahkan agar `auth` membaca sesi (bukan token API).
Route::post('/vouchers/validate', [VoucherController::class, 'validate'])
    ->middleware(['web', 'auth'])
    ->name('api.vouchers.validate');

// Webhook gateway: tanpa auth sesi, diverifikasi lewat signature (CSRF dikecualikan).
Route::match(['get', 'post'], '/payments/webhook', [PaymentWebhookController::class, 'handle'])
    ->name('api.payments.webhook');
