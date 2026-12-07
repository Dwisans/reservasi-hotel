<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Customer\BookingController;
use App\Http\Controllers\Customer\CustomerBookingController;
use App\Http\Controllers\Customer\PaymentController;
use App\Http\Controllers\Customer\ProfileController;
use App\Http\Controllers\Customer\ReviewController;
use App\Http\Controllers\Public\AuthController;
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

// Autentikasi tamu (KONTRAK-ROUTING §3). Hanya untuk pengunjung yang belum login.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');

    Route::get('/forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendReset'])->name('password.email');

    Route::get('/reset-password/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Grup tamu: semua route wajib login (KONTRAK-ROUTING §4).
Route::middleware('auth')->group(function () {
    Route::get('/booking/checkout', [BookingController::class, 'checkout'])->name('booking.checkout');
    Route::post('/booking', [BookingController::class, 'store'])->name('booking.store');

    Route::get('/booking/{code}/payment', [PaymentController::class, 'show'])->name('payment.show');
    Route::post('/booking/{code}/payment', [PaymentController::class, 'uploadManual'])->name('payment.upload');
    Route::get('/booking/{code}/success', [PaymentController::class, 'success'])->name('payment.success');

    // Dasbor tamu (route #18–#25). Kontrol kepemilikan ada di controller (BookingPolicy).
    Route::get('/my/bookings', [CustomerBookingController::class, 'index'])->name('my.bookings.index');
    Route::get('/my/bookings/{code}', [CustomerBookingController::class, 'show'])->name('my.bookings.show');
    Route::get('/my/bookings/{code}/reschedule', [CustomerBookingController::class, 'rescheduleForm'])->name('my.bookings.reschedule.edit');
    Route::post('/my/bookings/{code}/reschedule', [CustomerBookingController::class, 'reschedule'])->name('my.bookings.reschedule.store');
    Route::post('/my/bookings/{code}/cancel', [CustomerBookingController::class, 'cancel'])->name('my.bookings.cancel');
    Route::post('/my/bookings/{code}/review', [ReviewController::class, 'store'])->name('my.bookings.review');
    Route::get('/my/bookings/{code}/voucher', [CustomerBookingController::class, 'voucher'])->name('my.bookings.voucher');
    Route::get('/my/bookings/{code}/invoice', [CustomerBookingController::class, 'invoice'])->name('my.bookings.invoice');

    // Profil tamu (route #26–#28).
    Route::get('/my/profile', [ProfileController::class, 'edit'])->name('my.profile.edit');
    Route::put('/my/profile', [ProfileController::class, 'update'])->name('my.profile.update');
    Route::put('/my/profile/password', [ProfileController::class, 'updatePassword'])->name('my.profile.password');
});

Route::get('/dashboard', [AdminController::class, 'index'])->name('admin.dashboard');
