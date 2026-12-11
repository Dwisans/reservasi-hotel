# Kontrak Routing — Reservasi Hotel

> **Sumber kebenaran:** `PRD.md`, `PRD-Frontend.md`, `PRD-Backend.md`
> **Versi:** 1.0 · **Berlaku untuk branch:** `main`, `frontend`, `backend`
> **Aturan:** jika dokumen ini berbeda dengan PRD, PRD yang menang. Bagian tanpa rujukan PRD ditandai `[BARU]` beserta alasannya.

Dokumen ini adalah **satu-satunya acuan** penamaan route, URI, dan controller. Frontend dan Backend **wajib** memakai nama route di kolom *Route name* — tidak boleh mengarang nama lain.

---

## 0. Aturan Wajib

1. **Hanya Backend yang mengedit `routes/web.php` dan `routes/api.php`.** Frontend mengajukan penambahan route lewat Pull Request.
2. **Controller wajib memakai namespace** sesuai `PRD-Backend.md` §1: `Public\`, `Customer\`, `Staff\`, `Admin\`. Tidak ada controller di root namespace.
3. **Nama route wajib sama persis** dengan kolom *Route name*. Jika ingin mengubah nama, ubah dokumen ini di PR yang sama.
4. **Blade wajib memakai `route('nama.route')`**, bukan URL hardcoded.
5. **Route yang butuh login wajib memakai middleware `auth`**, bukan pengecekan `Auth::check()` di controller.
6. **Route yang butuh role wajib memakai `role:nama_role`.** Tidak ada pengecekan role di dalam Blade untuk urusan keamanan.
7. **Endpoint JSON sangat terbatas** (lihat §7). Halaman mengembalikan `view` atau `redirect`.

---

## 1. Middleware & Alias

| Alias | Kelas | Fungsi | Sumber |
|-------|-------|--------|--------|
| `auth` | bawaan Laravel | Wajib login | `PRD.md` §2.3.1 |
| `guest` | bawaan Laravel | Hanya untuk yang belum login (halaman auth) | `PRD-Frontend.md` §4.8 |
| `role` | `App\Http\Middleware\RoleMiddleware` | Cek `users.role` ∈ `admin`, `receptionist`, `housekeeping` | `PRD-Backend.md` §4 |
| `can:view,booking` | Policy `BookingPolicy` | Tamu hanya boleh melihat booking miliknya | `PRD-Backend.md` §4 |

**Registrasi alias** (Backend, Laravel 12) — di `bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->alias([
        'role' => \App\Http\Middleware\RoleMiddleware::class,
    ]);
    $middleware->validateCsrfTokens(except: [
        'api/payments/webhook',
    ]);
})
```

> `validateCsrfTokens(except:)` hanya untuk webhook. Route lain **tidak boleh** dikecualikan dari CSRF. Sumber: `PRD-Backend.md` §6.1.

**Matriks akses per role** (sumber: `PRD-Backend.md` §4 dan `PRD-Frontend.md` §5):

| Area | guest | tamu (login) | receptionist | housekeeping | admin |
|------|:-----:|:------------:|:------------:|:------------:|:-----:|
| Publik (`/`, `/rooms`) | ✓ | ✓ | ✓ | ✓ | ✓ |
| Checkout & pembayaran | – | ✓ | – | – | – |
| Dasbor tamu (`/my/*`) | – | ✓ | – | – | – |
| Tape chart, walk-in, front desk, verifikasi bayar | – | – | ✓ | – | ✓ |
| Papan status kamar | – | – | – | ✓ | ✓ |
| Master data, tarif, pengguna, laporan | – | – | – | – | ✓ |

---

## 2. Route Publik

**Pemilik:** Backend (controller) + Frontend (view)

| # | Method | URI | Route name | Controller@method | Middleware | Request | Response | Sumber |
|---|--------|-----|-----------|-------------------|------------|---------|----------|--------|
| 1 | GET | `/` | `home` | `Public\HomeController@index` | – | – | `view landing.home` | `PRD-Frontend.md` §3 #1 |
| 2 | GET | `/rooms` | `rooms.index` | `Public\RoomController@index` | – | `check_in_date`, `check_out_date`, `rooms`, `adults`, `children`, `price_min`, `price_max`, `amenities[]`, `capacity`, `sort` | `view landing.rooms.index` | `PRD-Frontend.md` §3 #2, §4.2 |
| 3 | GET | `/rooms/{roomType:slug}` | `rooms.show` | `Public\RoomController@show` | – | param: `roomType` (slug) | `view landing.rooms.show` | `PRD-Frontend.md` §3 #3, §4.3 |

**Catatan:** route #2 dan #3 tetap dapat diakses tanpa login. Tombol "Pesan" menyimpan pilihan ke session lalu mengarahkan ke login (`redirect()->intended()`). Sumber: `PRD.md` §2.3.1.

---

## 3. Route Autentikasi

**Pemilik:** Backend (logika) + Frontend (view `auth/*`)

| # | Method | URI | Route name | Controller@method | Middleware | Request | Response | Sumber |
|---|--------|-----|-----------|-------------------|------------|---------|----------|--------|
| 4 | GET | `/login` | `login` | `Public\AuthController@showLogin` | `guest` | – | `view auth.login` | `PRD-Frontend.md` §3 #4 |
| 5 | POST | `/login` | `login.store` | `Public\AuthController@login` | `guest` | `email`, `password`, `remember` | `redirect()->intended()` | `PRD-Frontend.md` §3 #4 |
| 6 | GET | `/register` | `register` | `Public\AuthController@showRegister` | `guest` | – | `view auth.register` | `PRD-Frontend.md` §3 #5 |
| 7 | POST | `/register` | `register.store` | `Public\AuthController@register` | `guest` | `name`, `email`, `phone`, `password`, `password_confirmation` | `redirect my.bookings.index` | `PRD-Frontend.md` §3 #5 |
| 8 | GET | `/forgot-password` | `password.request` | `Public\AuthController@showForgot` | `guest` | – | `view auth.forgot-password` | `PRD-Frontend.md` §4.8 `[BARU]` |
| 9 | POST | `/forgot-password` | `password.email` | `Public\AuthController@sendReset` | `guest` | `email` | `back()->with('status')` | `PRD-Frontend.md` §4.8 `[BARU]` |
| 10 | GET | `/reset-password/{token}` | `password.reset` | `Public\AuthController@showReset` | `guest` | param: `token`, query `email` | `view auth.reset-password` | `PRD-Frontend.md` §4.8 `[BARU]` |
| 11 | POST | `/reset-password` | `password.update` | `Public\AuthController@reset` | `guest` | `token`, `email`, `password`, `password_confirmation` | `redirect login` | `PRD-Frontend.md` §4.8 `[BARU]` |
| 12 | POST | `/logout` | `logout` | `Public\AuthController@logout` | `auth` | – | `redirect home` | `PRD-Frontend.md` §4.7 `[BARU]` |

`[BARU]` **alasan #8–#12:** `PRD-Frontend.md` §4.8 mewajibkan halaman `forgot-password` dan `reset-password` serta navigasi Logout di §4.7, tetapi `PRD-Frontend.md` §3 tidak mendaftarkan route-nya.

---

## 4. Route Tamu (Customer)

**Pemilik:** Backend (service & validasi) + Frontend (view `landing/booking`, `landing/payment`, `landing/customer`)

Semua route di grup ini memakai middleware `auth`. Sumber: `PRD.md` §2.3.1.

| # | Method | URI | Route name | Controller@method | Middleware tambahan | Request | Response | Sumber |
|---|--------|-----|-----------|-------------------|---------------------|---------|----------|--------|
| 13 | GET | `/booking/checkout` | `booking.checkout` | `Customer\BookingController@checkout` | – | session: `selected_room_type`, `check_in_date`, `check_out_date`, `rooms`, `adults`, `children` | `view landing.booking.checkout` | `PRD-Frontend.md` §3 #6, §4.4 |
| 14 | POST | `/booking` | `booking.store` | `Customer\BookingController@store` | – | `room_type_id`, `check_in_date`, `check_out_date`, `rooms`, `adults`, `children`, `book_for_other`, `customer_name`, `customer_email`, `customer_phone`, `addons[]`, `voucher_code`, `payment_scheme` (`full`/`dp_50`) | `redirect payment.show` | `PRD-Frontend.md` §3 #7, §4.4 |
| 15 | GET | `/booking/{code}/payment` | `payment.show` | `Customer\PaymentController@show` | `can:view,booking` | param: `code` = `booking_code` | `view landing.payment.show` | `PRD-Frontend.md` §3 #8, §4.5 |
| 16 | POST | `/booking/{code}/payment` | `payment.upload` | `Customer\PaymentController@uploadManual` | `can:view,booking` | `proof_file` (jpg/png/pdf, maks 5 MB), `sender_name`, `sender_bank` | `back()->with('success')` | `PRD-Frontend.md` §4.5, `PRD-Backend.md` §7.2 `[BARU]` |
| 17 | GET | `/booking/{code}/success` | `payment.success` | `Customer\PaymentController@success` | `can:view,booking` | param: `code` | `view landing.payment.success` | `PRD-Frontend.md` §3 #9, §4.6 |
| 18 | GET | `/my/bookings` | `my.bookings.index` | `Customer\CustomerBookingController@index` | – | query `status` (opsional) | `view landing.customer.bookings` | `PRD-Frontend.md` §3 #10, §4.7 |
| 19 | GET | `/my/bookings/{code}` | `my.bookings.show` | `Customer\CustomerBookingController@show` | `can:view,booking` | param: `code` | `view landing.customer.booking-detail` | `PRD-Frontend.md` §3 #11, §4.7 |
| 20 | GET | `/my/bookings/{code}/reschedule` | `my.bookings.reschedule.edit` | `Customer\CustomerBookingController@rescheduleForm` | `can:view,booking` | param: `code` | `view landing.customer.reschedule` | `PRD-Frontend.md` §3 #12, §4.7 |
| 21 | POST | `/my/bookings/{code}/reschedule` | `my.bookings.reschedule.store` | `Customer\CustomerBookingController@reschedule` | `can:view,booking` | `new_check_in_date`, `new_check_out_date` | `redirect my.bookings.show` | `PRD-Frontend.md` §3 #12, `PRD-Backend.md` §3.3 |
| 22 | POST | `/my/bookings/{code}/cancel` | `my.bookings.cancel` | `Customer\CustomerBookingController@cancel` | `can:view,booking` | `reason` | `redirect my.bookings.show` | `PRD-Frontend.md` §3 #13 |
| 23 | POST | `/my/bookings/{code}/review` | `my.bookings.review` | `Customer\ReviewController@store` | `can:view,booking` | `rating` (1–5), `comment` | `redirect my.bookings.show` | `PRD-Frontend.md` §3 #14 |
| 24 | GET | `/my/bookings/{code}/voucher` | `my.bookings.voucher` | `Customer\CustomerBookingController@voucher` | `can:view,booking` | param: `code` | `response()->streamDownload()` PDF | `PRD-Frontend.md` §4.7, `PRD-Backend.md` §5.1 `[BARU]` |
| 25 | GET | `/my/bookings/{code}/invoice` | `my.bookings.invoice` | `Customer\CustomerBookingController@invoice` | `can:view,booking` | param: `code` | `response()->streamDownload()` PDF | `PRD-Frontend.md` §4.7, `PRD-Backend.md` §5.1 `[BARU]` |
| 26 | GET | `/my/profile` | `my.profile.edit` | `Customer\ProfileController@edit` | – | – | `view landing.customer.profile` | `PRD-Frontend.md` §3 #15, §4.7 |
| 27 | PUT | `/my/profile` | `my.profile.update` | `Customer\ProfileController@update` | – | `name`, `email`, `phone` | `back()->with('success')` | `PRD-Frontend.md` §3 #15, §4.7 |
| 28 | PUT | `/my/profile/password` | `my.profile.password` | `Customer\ProfileController@updatePassword` | – | `current_password`, `password`, `password_confirmation` | `back()->with('success')` | `PRD-Frontend.md` §4.7 (`ubah password`) `[BARU]` |

`[BARU]` **alasan #16, #24, #25, #28:** `PRD-Frontend.md` §4.5, §4.7 dan `PRD-Backend.md` §5.1 mewajibkan unggah bukti, unduh E-Voucher/Invoice, dan ubah password, tetapi belum ada route-nya di `PRD-Frontend.md` §3.

---

## 5. Route Panel Staf

**Pemilik:** Backend (controller + service) + Frontend (view `admin/*`)

| # | Method | URI | Route name | Controller@method | Middleware | Request | Response | Sumber |
|---|--------|-----|-----------|-------------------|------------|---------|----------|--------|
| 29 | GET | `/dashboard` | `admin.dashboard` | `Staff\AdminController@index` | `auth` | – | `view admin.dashboard` (varian per role) | `PRD-Frontend.md` §3 #16, §5.1 |
| 30 | GET | `/receptionist/tape-chart` | `staff.tape-chart` | `Staff\TapeChartController@index` | `auth`, `role:admin\|receptionist` | query `start_date`, `room_type_id` | `view admin.receptionist.tape-chart` | `PRD-Frontend.md` §3 #17, §5.2 |
| 31 | GET | `/receptionist/walk-in` | `staff.walk-in.create` | `Staff\WalkInController@create` | `auth`, `role:admin\|receptionist` | query `check_in_date`, `check_out_date`, `room_id` (opsional, dari tape chart) | `view admin.receptionist.walk-in` | `PRD-Frontend.md` §3 #18, §5.3 |
| 32 | POST | `/receptionist/walk-in` | `staff.walk-in.store` | `Staff\WalkInController@store` | `auth`, `role:admin\|receptionist` | `room_type_id`, `room_id`, `customer_name`, `customer_phone`, `identity_type`, `identity_number`, `check_in_date`, `check_out_date`, `adults`, `children`, `addons[]`, `payment_scheme`, `payment_method`, `check_in_now` (bool) | `redirect staff.front-desk.index` | `PRD-Frontend.md` §3 #18, `PRD-Backend.md` §3.3 |
| 33 | GET | `/receptionist/front-desk` | `staff.front-desk.index` | `Staff\FrontDeskController@index` | `auth`, `role:admin\|receptionist` | query `tab` (`checkin`/`checkout`) | `view admin.receptionist.front-desk` | `PRD-Frontend.md` §3 #19, §5.4 |
| 34 | POST | `/receptionist/front-desk/{code}/check-in` | `staff.front-desk.check-in` | `Staff\FrontDeskController@checkIn` | `auth`, `role:admin\|receptionist` | `room_id`, `identity_type`, `identity_number`, `identity_file` (opsional) | `back()->with('success')` | `PRD-Frontend.md` §5.4, `PRD-Backend.md` §3.3 `[BARU]` |
| 35 | POST | `/receptionist/front-desk/{code}/check-out` | `staff.front-desk.check-out` | `Staff\FrontDeskController@checkOut` | `auth`, `role:admin\|receptionist` | `extra_charges[]` (`description`, `amount`), `payment_method` | `back()->with('success')` | `PRD-Frontend.md` §5.4, `PRD-Backend.md` §3.3 `[BARU]` |
| 36 | GET | `/receptionist/payments` | `staff.payments.index` | `Staff\PaymentVerificationController@index` | `auth`, `role:admin\|receptionist` | query `status` | `view admin.receptionist.payments` | `PRD-Frontend.md` §3 #20, §5.5 |
| 37 | POST | `/receptionist/payments/{payment}/verify` | `staff.payments.verify` | `Staff\PaymentVerificationController@verify` | `auth`, `role:admin\|receptionist` | `decision` (`approve`/`reject`), `notes` (wajib jika reject) | `back()->with('success')` | `PRD-Frontend.md` §5.5, `PRD-Backend.md` §3.4 `[BARU]` |
| 38 | GET | `/housekeeping/rooms` | `staff.housekeeping.index` | `Staff\HousekeepingController@index` | `auth`, `role:admin\|housekeeping` | query `status` | `view admin.housekeeping.room-board` | `PRD-Frontend.md` §3 #21, §5.6 |
| 39 | PATCH | `/housekeeping/rooms/{room}/status` | `staff.housekeeping.status` | `Staff\HousekeepingController@updateStatus` | `auth`, `role:admin\|housekeeping` | `status` (`cleaning`/`available`/`maintenance`), `notes` | JSON `{ "room": {...} }` | `PRD-Frontend.md` §5.6, §8.7 `[BARU]` |

`[BARU]` **alasan #34, #35, #37, #39:** `PRD-Frontend.md` §5.4, §5.5, §5.6 mendefinisikan aksi check-in, check-out, setujui/tolak pembayaran, dan ubah status kamar, tetapi `PRD-Frontend.md` §3 hanya mendaftarkan halaman index-nya.

---

## 6. Route Admin (Resource)

**Pemilik:** Backend (CRUD & validasi) + Frontend (view `admin/master`, `admin/pricing`, `admin/users`, `admin/reports`)

Semua grup memakai `auth` + `role:admin`. Sumber: `PRD-Backend.md` §4, `PRD-Frontend.md` §3 #22–31.

Nama route mengikuti konvensi `Route::resource` Laravel. Kolom *Route name* ditulis dalam bentuk pola `{grup}.{aksi}`.

| # | Resource | URI dasar | Route name | Controller | Aksi | Sumber |
|---|----------|-----------|-----------|------------|------|--------|
| 40 | Tipe Kamar | `/admin/room-types` | `admin.room-types.*` | `Admin\RoomTypeController` | `index`, `create`, `store`, `edit`, `update`, `destroy` | `PRD-Frontend.md` §3 #22–23, §5.7 |
| 41 | Unit Kamar Fisik | `/admin/rooms` | `admin.rooms.*` | `Admin\RoomController` | `index`, `create`, `store`, `edit`, `update`, `destroy` | `PRD-Frontend.md` §3 #24, §5.7 |
| 42 | Fasilitas | `/admin/amenities` | `admin.amenities.*` | `Admin\AmenityController` | `index`, `create`, `store`, `edit`, `update`, `destroy` | `PRD-Frontend.md` §3 #25, §5.7 |
| 43 | Add-ons | `/admin/addons` | `admin.addons.*` | `Admin\AddonController` | `index`, `create`, `store`, `edit`, `update`, `destroy` | `PRD-Frontend.md` §3 #26, §5.7 |
| 44 | Pengguna & Role | `/admin/users` | `admin.users.*` | `Admin\UserController` | `index`, `create`, `store`, `edit`, `update`, `destroy` | `PRD-Frontend.md` §3 #30, §5.7 |
| 45 | Tarif Dasar | `/admin/pricing` | `admin.pricing.index` | `Admin\PricingController` | `index`, `update` (bulk per tipe kamar) | `PRD-Frontend.md` §3 #27, §5.8 |
| 46 | Tarif High Season | `/admin/pricing/seasons` | `admin.pricing.seasons.*` | `Admin\SeasonRateController` | `index`, `create`, `store`, `edit`, `update`, `destroy` | `PRD-Frontend.md` §3 #28, §5.8 |
| 47 | Voucher / Promo | `/admin/vouchers` | `admin.vouchers.*` | `Admin\VoucherController` | `index`, `create`, `store`, `edit`, `update`, `destroy` | `PRD-Frontend.md` §3 #29, §5.8 |
| 48 | Laporan | `/admin/reports` | `admin.reports.index` | `Admin\ReportController@index` | `index` | `PRD-Frontend.md` §3 #31, §5.9 |
| 49 | Ekspor Excel | `/admin/reports/export/excel` | `admin.reports.export.excel` | `Admin\ReportController@exportExcel` | `GET` | `PRD-Frontend.md` §5.9, `PRD-Backend.md` §8 `[BARU]` |
| 50 | Ekspor PDF | `/admin/reports/export/pdf` | `admin.reports.export.pdf` | `Admin\ReportController@exportPdf` | `GET` | `PRD-Frontend.md` §5.9, `PRD-Backend.md` §8 `[BARU]` |

`[BARU]` **alasan #49–#50:** `PRD-Frontend.md` §5.9 dan `PRD-Backend.md` §8 mewajibkan tombol ekspor `.xlsx` dan PDF, tetapi belum ada route-nya.

**Catatan #45:** `admin.pricing.index` memakai `GET` untuk menampilkan dan `PUT /admin/pricing` (name `admin.pricing.update`) untuk menyimpan perubahan banyak tipe kamar sekaligus.

---

## 7. Endpoint JSON

Hanya endpoint berikut yang mengembalikan JSON. Sumber: `PRD-Frontend.md` §8.7 (polling ringan) dan `PRD-Backend.md` §6.1.

| # | Method | URI | Route name | Controller@method | Middleware | Request | Response | Sumber |
|---|--------|-----|-----------|-------------------|------------|---------|----------|--------|
| 51 | GET | `/api/availability` | `api.availability` | `Public\AvailabilityController@check` | – | `room_type_id`, `check_in_date`, `check_out_date` | `{ "available": 3, "room_type_id": 2 }` | `PRD-Frontend.md` §4.2 `[BARU]` |
| 52 | POST | `/api/vouchers/validate` | `api.vouchers.validate` | `Customer\VoucherController@validate` | `auth` | `code`, `subtotal` | `{ "valid": true, "discount": 150000, "message": "..." }` | `PRD-Frontend.md` §4.4 `[BARU]` |
| 53 | GET | `/api/price-quote` | `api.price-quote` | `Public\PriceQuoteController@show` | – | `room_type_id`, `check_in_date`, `check_out_date`, `rooms`, `adults`, `payment_scheme` | `{ "nights": 2, "total": 660000, "available": 3, ... }` | `PRD-Frontend.md` §4.6 (selisih harga reschedule) |
| 53 | POST | `/api/payments/webhook` | `api.payments.webhook` | `Public\PaymentWebhookController@handle` | – (CSRF dikecualikan, verifikasi signature) | payload gateway (Midtrans/Xendit) | `200 OK` / `401 Unauthorized` | `PRD-Backend.md` §6.1 |

**Aturan endpoint JSON:**
- Semua response memakai `application/json`, kode status HTTP yang benar, dan **tidak** mengembalikan HTML error.
- Webhook **wajib idempoten**: cek `transaction_id` sebelum update. Sumber: `PRD-Backend.md` §6.1.
- Route #39 (`staff.housekeeping.status`) juga mengembalikan JSON karena dipakai untuk *optimistic update* di papan housekeeping — lihat §5.

**Registrasi `routes/api.php` (Laravel 12)** — Backend, saat Fase 3:

```php
// bootstrap/app.php
->withRouting(
    web: __DIR__.'/../routes/web.php',
    api: __DIR__.'/../routes/api.php',
    commands: __DIR__.'/../routes/console.php',
    health: '/up',
)
```

---

## 8. Ringkasan Jumlah

| Kelompok | Jumlah entri | Dari PRD | `[BARU]` |
|----------|:------------:|:--------:|:--------:|
| Publik | 3 | 3 | 0 |
| Autentikasi | 9 | 4 | 5 |
| Tamu (Customer) | 16 | 12 | 4 |
| Panel Staf | 11 | 7 | 4 |
| Admin (resource + ekspor) | 11 | 9 | 2 |
| Endpoint JSON | 3 | 1 | 2 |
| **Total** | **53** | **36** | **17** |

> Angka "entri" menghitung satu baris tabel resource sebagai satu entri, meskipun di dalamnya ada hingga 6 route CRUD. Total route hasil `php artisan route:list` akan lebih besar dari 53.
>
> Rincian 17 route `[BARU]`: 9 route rencana awal (`D-04`) — logout, unggah bukti, E-Voucher, invoice, ekspor Excel, ekspor PDF, status housekeeping, availability, validasi voucher — ditambah 8 route pendukung alur yang sudah diwajibkan PRD: 4 route reset password (`PRD-Frontend.md` §4.8), check-in, check-out (`PRD-Frontend.md` §5.4), verifikasi pembayaran (`§5.5`), dan ubah password (`§4.7`).

**31 halaman pada `PRD-Frontend.md` §3 semuanya terwakili** (baris #1–#39 ditambah resource #40–#48). Tidak ada halaman PRD yang hilang.

---

## 9. Referensi Implementasi

Contoh deklarasi grup route yang benar (Backend):

```php
// routes/web.php
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');
Route::get('/rooms/{roomType:slug}', [RoomController::class, 'show'])->name('rooms.show');

Route::middleware('auth')->group(function () {
    Route::get('/my/bookings', [CustomerBookingController::class, 'index'])->name('my.bookings.index');
    Route::get('/my/bookings/{code}', [CustomerBookingController::class, 'show'])
        ->name('my.bookings.show')
        ->can('view', 'booking');
});

Route::middleware(['auth', 'role:admin|receptionist'])->prefix('receptionist')->group(function () {
    Route::get('/tape-chart', [TapeChartController::class, 'index'])->name('staff.tape-chart');
});
```

**Larangan:**
- Jangan memakai `{id}` jika model punya `slug` atau `booking_code` — gunakan route model binding (`{roomType:slug}`, `{code}`).
- Jangan mendefinisikan route di dalam controller atau closure `Route::get()` kecuali halaman statis.
- Jangan menaruh route admin di dalam grup `auth` saja tanpa `role:admin`.
