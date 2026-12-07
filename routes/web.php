<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Customer\BookingController;
use App\Http\Controllers\Customer\PaymentController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\RoomController;
use Illuminate\Support\Facades\Route;

/*
| Route web (hanya Backend yang mengedit — docs/KONTRAK-ROUTING.md §0).
| Nama route wajib sama dengan kontrak; Blade memakai route('...').
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');
Route::get('/rooms/{roomType:slug}', [RoomController::class, 'show'])->name('rooms.show');

// Grup tamu: semua route wajib login (KONTRAK-ROUTING §4).
Route::middleware('auth')->group(function () {
    Route::get('/booking/checkout', [BookingController::class, 'checkout'])->name('booking.checkout');
    Route::post('/booking', [BookingController::class, 'store'])->name('booking.store');

    Route::get('/booking/{code}/payment', [PaymentController::class, 'show'])->name('payment.show');
    Route::post('/booking/{code}/payment', [PaymentController::class, 'uploadManual'])->name('payment.upload');
    Route::get('/booking/{code}/success', [PaymentController::class, 'success'])->name('payment.success');
});

Route::get('/dashboard', [AdminController::class, 'index'])->name('admin.dashboard');
