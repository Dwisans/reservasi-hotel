<?php

use App\Http\Controllers\Admin\AddonController;
use App\Http\Controllers\Admin\AmenityController;
use App\Http\Controllers\Admin\PricingController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoomController as AdminRoomController;
use App\Http\Controllers\Admin\RoomTypeController;
use App\Http\Controllers\Admin\SeasonRateController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VoucherController;
use App\Http\Controllers\Customer\BookingController;
use App\Http\Controllers\Customer\CustomerBookingController;
use App\Http\Controllers\Customer\PaymentController;
use App\Http\Controllers\Customer\ProfileController;
use App\Http\Controllers\Customer\ReviewController;
use App\Http\Controllers\Public\AuthController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\RoomController;
use App\Http\Controllers\Staff\AdminController;
use App\Http\Controllers\Staff\CancellationController;
use App\Http\Controllers\Staff\FrontDeskController;
use App\Http\Controllers\Staff\HousekeepingController;
use App\Http\Controllers\Staff\PaymentVerificationController;
use App\Http\Controllers\Staff\TapeChartController;
use App\Http\Controllers\Staff\WalkInController;
use Illuminate\Support\Facades\Route;

/*
| Route web (hanya Backend yang mengedit — docs/KONTRAK-ROUTING.md §0).
| Nama route wajib sama dengan kontrak; Blade memakai route('...').
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::post('/reviews', [HomeController::class, 'storeReview'])
    ->middleware('throttle:20,1')
    ->name('reviews.store');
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
Route::middleware('auth')->group(function () {    Route::get('/booking/checkout', [BookingController::class, 'checkout'])->name('booking.checkout');
    Route::post('/booking', [BookingController::class, 'store'])->name('booking.store');

    Route::get('/booking/{code}/payment', [PaymentController::class, 'show'])->name('payment.show');
    Route::get('/booking/{code}/success', [PaymentController::class, 'success'])->name('payment.success');

    // Dasbor tamu (route #18–#25). Kontrol kepemilikan ada di controller (BookingPolicy).
    Route::get('/my/bookings', [CustomerBookingController::class, 'index'])->name('my.bookings.index');
    Route::get('/my/bookings/{code}', [CustomerBookingController::class, 'show'])->name('my.bookings.show');
    Route::get('/my/bookings/{code}/reschedule', [CustomerBookingController::class, 'rescheduleForm'])->name('my.bookings.reschedule.edit');
    Route::post('/my/bookings/{code}/reschedule', [CustomerBookingController::class, 'reschedule'])->name('my.bookings.reschedule.store');
    Route::post('/my/bookings/{code}/cancel', [CustomerBookingController::class, 'cancel'])->name('my.bookings.cancel');
    Route::post('/my/bookings/{code}/refund', [CustomerBookingController::class, 'requestRefund'])->name('my.bookings.refund');
    Route::post('/my/bookings/{code}/review', [ReviewController::class, 'store'])->name('my.bookings.review');
    Route::get('/my/bookings/{code}/invoice', [CustomerBookingController::class, 'invoice'])->name('my.bookings.invoice');

    // Profil tamu (route #26–#28).
    Route::get('/my/profile', [ProfileController::class, 'edit'])->name('my.profile.edit');
    Route::put('/my/profile', [ProfileController::class, 'update'])->name('my.profile.update');
    Route::put('/my/profile/password', [ProfileController::class, 'updatePassword'])->name('my.profile.password');
});

// Panel staf (KONTRAK-ROUTING §5). Semua wajib login + role.
Route::middleware(['auth', 'role:admin|receptionist|housekeeping'])->group(function () {
    Route::get('/dashboard', [AdminController::class, 'index'])->name('admin.dashboard');
});

Route::middleware(['auth', 'role:admin|receptionist'])->prefix('receptionist')->group(function () {
    Route::get('/tape-chart', [TapeChartController::class, 'index'])->name('staff.tape-chart');
    Route::get('/walk-in', [WalkInController::class, 'create'])->name('staff.walk-in.create');
    Route::post('/walk-in', [WalkInController::class, 'store'])->name('staff.walk-in.store');
    Route::get('/front-desk', [FrontDeskController::class, 'index'])->name('staff.front-desk.index');
    Route::post('/front-desk/{code}/check-in', [FrontDeskController::class, 'checkIn'])->name('staff.front-desk.check-in');
    Route::post('/front-desk/{code}/check-out', [FrontDeskController::class, 'checkOut'])->name('staff.front-desk.check-out');
    Route::post('/front-desk/{code}/no-show', [FrontDeskController::class, 'markNoShow'])->name('staff.front-desk.no-show');
    Route::get('/cancellations', [CancellationController::class, 'index'])->name('staff.cancellations.index');
    Route::post('/cancellations/{code}/approve', [CancellationController::class, 'approve'])->name('staff.cancellations.approve');
    Route::post('/cancellations/{code}/reject', [CancellationController::class, 'reject'])->name('staff.cancellations.reject');
    Route::post('/cancellations/{cancellation}/refund', [CancellationController::class, 'completeRefund'])->name('staff.cancellations.refund');
    Route::get('/payments', [PaymentVerificationController::class, 'index'])->name('staff.payments.index');
    Route::get('/payments/{payment}/proof', [PaymentVerificationController::class, 'proof'])->name('staff.payments.proof');
    Route::post('/payments/{payment}/verify', [PaymentVerificationController::class, 'verify'])->name('staff.payments.verify');
    Route::post('/payments/{payment}/sync', [PaymentVerificationController::class, 'sync'])->name('staff.payments.sync');
});

Route::middleware(['auth', 'role:admin|housekeeping|receptionist'])->prefix('housekeeping')->group(function () {
    Route::get('/rooms', [HousekeepingController::class, 'index'])->name('staff.housekeeping.index');
});

Route::middleware(['auth', 'role:admin|housekeeping'])->prefix('housekeeping')->group(function () {
    Route::patch('/rooms/{room}/status', [HousekeepingController::class, 'updateStatus'])->name('staff.housekeeping.status');
});

// Admin: master data, tarif & promo, pengguna, laporan (KONTRAK-ROUTING §6).
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('room-types', RoomTypeController::class)->except('show');
    Route::patch('room-types/{roomType}/images/{image}/primary', [RoomTypeController::class, 'setPrimaryImage'])
        ->name('room-types.images.primary');
    Route::delete('room-types/{roomType}/images/{image}', [RoomTypeController::class, 'destroyImage'])
        ->name('room-types.images.destroy');
    Route::resource('rooms', AdminRoomController::class)->except('show');
    Route::resource('amenities', AmenityController::class)->except('show');
    Route::resource('addons', AddonController::class)->except('show');
    Route::resource('users', UserController::class)->except('show');

    Route::get('pricing', [PricingController::class, 'index'])->name('pricing.index');
    Route::put('pricing', [PricingController::class, 'update'])->name('pricing.update');
    Route::resource('pricing/seasons', SeasonRateController::class)->except('show')->names('pricing.seasons');
    Route::resource('vouchers', VoucherController::class)->except('show');

    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/export/excel', [ReportController::class, 'exportExcel'])->name('reports.export.excel');
    Route::get('reports/export/pdf', [ReportController::class, 'exportPdf'])->name('reports.export.pdf');
});
