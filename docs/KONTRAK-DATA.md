# Kontrak Data — Reservasi Hotel

> **Sumber kebenaran:** `PRD.md`, `PRD-Frontend.md`, `PRD-Backend.md`
> **Versi:** 1.2 · **Berlaku untuk branch:** `main`, `frontend`, `backend`, `staging`
> **Aturan:** jika dokumen ini berbeda dengan PRD, PRD yang menang. Bagian tanpa rujukan PRD ditandai `[BARU]` beserta alasannya.

Dokumen ini adalah **satu-satunya acuan** nama tabel, nama kolom, dan nilai enum. Frontend memakai nama kolom ini untuk `name="..."` pada form; Backend memakainya untuk migrasi, model, dan `$fillable`.

---

## 0. Aturan Wajib

1. **Nama field form = nama kolom DB** (lihat pengecualian di §7).
2. **Nilai enum tidak boleh dikarang.** Ambil dari §6.
3. **Uang selalu `decimal(12,2)`**, tidak pernah `float`. Perhitungan memakai `PricingService`.
4. **Tanggal menginap memakai tipe `date`**, bukan `datetime`. `datetime` hanya untuk `created_at`, `expires_at`, `verified_at`.
5. **Setiap perubahan kolom wajib memperbarui dokumen ini di commit yang sama.**
6. **Backend pemilik migrasi.** Frontend hanya menjalankan `php artisan migrate` setelah `git pull`.

---

## 1. Konvensi Umum

| Aspek | Ketentuan |
|-------|-----------|
| Primary key | `id` bigint unsigned auto increment |
| Foreign key | `{tabel_tunggal}_id`, contoh `booking_id`, `room_type_id` |
| Timestamps | `created_at`, `updated_at` di semua tabel |
| Uang | `decimal(12,2)`, disimpan tanpa format (`1250000.00`) |
| Boolean | `is_active`, `is_primary`, `is_published`, `refund_eligible` |
| JSON | `price_per_night` pada `booking_details` (rincian tarif per tanggal) |
| Soft delete | **Tidak dipakai** oleh PRD. Data historis dipertahankan dengan status, bukan dihapus |
| Zona waktu | `Asia/Jakarta` |
| Collation | `utf8mb4_unicode_ci` |
| Engine | InnoDB (wajib, untuk `lockForUpdate()`) |

---

## 2. Tabel & Kolom

### 2.1 Manajemen Kamar

Sumber: `PRD-Backend.md` §2.1.

| Tabel | Kolom | Tipe | Keterangan | Sumber |
|-------|-------|------|------------|--------|
| `room_types` | `id` | bigint | PK | `PRD-Backend.md` §2.1 |
| | `name` | string(100) | Nama tipe, contoh "Deluxe Room" | |
| | `slug` | string(100) unique | Dipakai route `rooms.show` | |
| | `description` | text nullable | | |
| | `base_price` | decimal(12,2) | Tarif weekday | |
| | `weekend_price` | decimal(12,2) | Tarif Jumat & Sabtu malam | |
| | `capacity` | unsignedTinyInteger | Kapasitas maksimal tamu | |
| | `size` | unsignedSmallInteger | Luas m² | |
| | `bed_type` | string(50) | Contoh "King", "Twin" | |
| | `is_active` | boolean, default true | | |
| `rooms` | `id` | bigint | PK | `PRD-Backend.md` §2.1 |
| | `room_type_id` | bigint FK → `room_types.id` | | |
| | `room_number` | string(10) unique | Contoh "101" | |
| | `floor` | unsignedTinyInteger | | |
| | `status` | string(20) | Lihat §6.3 | |
| | `notes` | text nullable | | |
| `amenities` | `id` | bigint | PK | `PRD-Backend.md` §2.1 |
| | `name` | string(100) | Contoh "AC" | |
| | `icon` | string(100) nullable | Kelas ikon | |
| `room_type_amenity` | `room_type_id` | bigint FK | Pivot | `PRD-Backend.md` §2.1 |
| | `amenity_id` | bigint FK | Pivot, PK gabungan | |
| `room_type_images` | `id` | bigint | PK | `PRD-Backend.md` §2.1 |
| | `room_type_id` | bigint FK | | |
| | `image_path` | string(255) | Path di `storage/app/public` | |
| | `is_primary` | boolean, default false | | |
| | `sort_order` | unsignedSmallInteger, default 0 | | |
| `addons` | `id` | bigint | PK | `PRD-Backend.md` §2.1 |
| | `name` | string(100) | Contoh "Extra Bed" | |
| | `price` | decimal(12,2) | | |
| | `unit_type` | string(20) | Lihat §6.7 | |
| | `is_active` | boolean, default true | | |

### 2.2 Reservasi & Transaksi

Sumber: `PRD-Backend.md` §2.2.

| Tabel | Kolom | Tipe | Keterangan | Sumber |
|-------|-------|------|------------|--------|
| `bookings` | `id` | bigint | PK | `PRD-Backend.md` §2.2 |
| | `booking_code` | string(20) unique | Format `BK-YYYYMMDD-XXXX` | |
| | `user_id` | bigint FK → `users.id` **nullable** | `null` = walk-in | |
| | `customer_name` | string(100) | | |
| | `customer_email` | string(150) | | |
| | `customer_phone` | string(20) | | |
| | `identity_type` | string(10) nullable | `ktp` / `passport` | |
| | `identity_number` | string(50) nullable | | |
| | `check_in_date` | date | Jam check-in 14.00 | |
| | `check_out_date` | date | Jam check-out 12.00 | |
| | `total_nights` | unsignedSmallInteger | `check_out - check_in`, min 1 | |
| | `adults` | unsignedTinyInteger | | |
| | `children` | unsignedTinyInteger, default 0 | | |
| | `status` | string(30) | Lihat §6.1 | |
| | `payment_status` | string(30) | Lihat §6.2 (**6 nilai**, `D-01`) | |
| | `payment_scheme` | string(10) | `full` / `dp_50` | |
| | `subtotal` | decimal(12,2) | Σ tarif kamar | |
| | `addon_total` | decimal(12,2) | | |
| | `discount_amount` | decimal(12,2), default 0 | | |
| | `tax_amount` | decimal(12,2) | Pajak + service charge | |
| | `total_amount` | decimal(12,2) | | |
| | `dp_amount` | decimal(12,2) | | |
| | `remaining_amount` | decimal(12,2) | | |
| | `reschedule_count` | unsignedTinyInteger, default 0 | Maks 1 | |
| | `expires_at` | datetime nullable | `created_at + 2 jam` | |
| | `notes` | text nullable | | |
| `booking_details` | `id` | bigint | PK | `PRD-Backend.md` §2.2 |
| | `booking_id` | bigint FK | | |
| | `room_type_id` | bigint FK | | |
| | `quantity` | unsignedTinyInteger, default 1 | `[BARU]` keputusan `D-03` | `D-03` |
| | `room_id` | bigint FK **nullable** | Diisi saat check-in | |
| | `price_per_night` | json | `[{"date":"2026-12-01","type":"weekend","price":850000}, …]` | |
| `booking_addons` | `id` | bigint | PK | `PRD-Backend.md` §2.2 |
| | `booking_id` | bigint FK | | |
| | `addon_id` | bigint FK | | |
| | `quantity` | unsignedSmallInteger | | |
| | `unit_price` | decimal(12,2) | Harga saat transaksi | |
| | `total_price` | decimal(12,2) | `quantity × unit_price` | |
| `payments` | `id` | bigint | PK | `PRD-Backend.md` §2.2 |
| | `booking_id` | bigint FK | | |
| | `transaction_id` | string(100) nullable | ID dari gateway, unique | |
| | `payment_type` | string(10) | `gateway` / `manual` | |
| | `payment_method` | string(20) | Lihat §6.8 | |
| | `amount` | decimal(12,2) | | |
| | `proof_file` | string(255) nullable | Path privat | |
| | `status` | string(20) | Lihat §6.4 | |
| | `verified_by` | bigint FK → `users.id` nullable | | |
| | `verified_at` | datetime nullable | | |
| | `notes` | text nullable | Alasan penolakan | |
| `booking_status_logs` | `id` | bigint | PK | `PRD-Backend.md` §2.2 |
| | `booking_id` | bigint FK | | |
| | `old_status` | string(30) nullable | | |
| | `new_status` | string(30) | | |
| | `changed_by` | bigint FK → `users.id` nullable | `null` = sistem/scheduler | |
| | `notes` | text nullable | | |
| `extra_charges` | `id` | bigint | PK | `PRD-Backend.md` §2.2 |
| | `booking_id` | bigint FK | | |
| | `description` | string(150) | Minibar, kerusakan, late check-out | |
| | `amount` | decimal(12,2) | | |
| | `added_by` | bigint FK → `users.id` | | |
| `reschedules` | `id` | bigint | PK | `PRD-Backend.md` §2.2 |
| | `booking_id` | bigint FK | | |
| | `old_check_in` | date | | |
| | `old_check_out` | date | | |
| | `new_check_in` | date | | |
| | `new_check_out` | date | | |
| | `price_difference` | decimal(12,2) | Boleh negatif | |
| | `requested_by` | bigint FK → `users.id` | | |
| `cancellations` | `id` | bigint | PK | `PRD-Backend.md` §2.2 |
| | `booking_id` | bigint FK | | |
| | `reason` | text | | |
| | `refund_eligible` | boolean | `true` jika ≥ H-3 | |
| | `refund_status` | string(20) nullable | `pending` / `done` / `rejected` | |
| | `processed_by` | bigint FK → `users.id` nullable | | |

### 2.3 Harga & Promo

Sumber: `PRD-Backend.md` §2.3.

| Tabel | Kolom | Tipe | Keterangan | Sumber |
|-------|-------|------|------------|--------|
| `seasonal_prices` | `id` | bigint | PK | `PRD-Backend.md` §2.3 |
| | `room_type_id` | bigint FK | | |
| | `name` | string(100) | Contoh "Libur Nataru" | |
| | `start_date` | date | | |
| | `end_date` | date | | |
| | `price` | decimal(12,2) | Tarif high season | |
| | `priority` | unsignedTinyInteger, default 0 | Penentu jika periode tumpang tindih | |
| `vouchers` | `id` | bigint | PK | `PRD-Backend.md` §2.3 |
| | `code` | string(30) unique | Huruf besar | |
| | `type` | string(10) | `fixed` / `percent` | |
| | `value` | decimal(12,2) | Nominal atau persen | |
| | `min_spend` | decimal(12,2), default 0 | | |
| | `max_discount` | decimal(12,2) nullable | Batas untuk tipe percent | |
| | `start_date` | date | | |
| | `end_date` | date | | |
| | `quota` | unsignedInteger nullable | `null` = tanpa batas | |
| | `used_count` | unsignedInteger, default 0 | | |
| | `is_active` | boolean, default true | | |
| `voucher_usages` | `id` | bigint | PK | `PRD-Backend.md` §2.3 |
| | `voucher_id` | bigint FK | | |
| | `booking_id` | bigint FK | | |
| | `user_id` | bigint FK nullable | | |
| | `discount_applied` | decimal(12,2) | | |

### 2.4 Operasional & Feedback

Sumber: `PRD-Backend.md` §2.4.

| Tabel | Kolom | Tipe | Keterangan | Sumber |
|-------|-------|------|------------|--------|
| `reviews` | `id` | bigint | PK | `PRD-Backend.md` §2.4 |
| | `booking_id` | bigint FK **unique** | 1 ulasan per booking | |
| | `user_id` | bigint FK | | |
| | `rating` | unsignedTinyInteger | 1–5 | |
| | `comment` | text nullable | | |
| | `is_published` | boolean, default true | | |
| `room_status_logs` | `id` | bigint | PK | `PRD-Backend.md` §2.4 |
| | `room_id` | bigint FK | | |
| | `user_id` | bigint FK | | |
| | `old_status` | string(20) | | |
| | `new_status` | string(20) | | |
| | `notes` | text nullable | | |
| `daily_occupancy_summaries` | `id` | bigint | PK | `PRD-Backend.md` §2.4 |
| | `date` | date unique | | |
| | `rooms_sold` | unsignedSmallInteger | | |
| | `rooms_available` | unsignedSmallInteger | | |
| | `occupancy_rate` | decimal(5,2) | Persen, contoh `78.50` | |
| | `revenue` | decimal(14,2) | | |

### 2.5 Pengguna

| Tabel | Kolom | Tipe | Keterangan | Sumber |
|-------|-------|------|------------|--------|
| `users` | `id`, `name`, `email`, `password` | bawaan Laravel | | `PRD.md` §2.2 D |
| | `phone` | string(20) nullable | `[BARU]` | `PRD-Frontend.md` §4.8 (registrasi) |
| | `role` | string(20), default `guest` | `guest` / `receptionist` / `housekeeping` / `admin` | `PRD-Backend.md` §4 |
| | `is_active` | boolean, default true | `[BARU]` | `PRD-Frontend.md` §5.7 (status aktif staf) |

`[BARU]` **alasan `phone`:** `PRD-Frontend.md` §4.8 mewajibkan field telepon saat registrasi dan §4.7 pada profil, tetapi `PRD-Backend.md` §2 tidak mencantumkan tabel `users`.
`[BARU]` **alasan `is_active`:** `PRD-Frontend.md` §5.7 menampilkan kolom "status aktif" pada daftar staf.

---

## 3. Index & Constraint

Sumber: `PRD-Backend.md` baris 81.

| Tabel | Index |
|-------|-------|
| `bookings` | `(check_in_date, check_out_date, status)` |
| `rooms` | `(room_type_id, status)` |
| `payments` | `(booking_id, status)` |
| `seasonal_prices` | `(room_type_id, start_date, end_date)` |

**Unique:** `bookings.booking_code`, `rooms.room_number`, `vouchers.code`, `reviews.booking_id`, `room_types.slug`, `payments.transaction_id`.

**Foreign key:** semua `ON DELETE RESTRICT` kecuali `room_type_amenity` (`CASCADE`) dan `room_type_images` (`CASCADE`). Booking tidak boleh ikut terhapus saat kamar dihapus.

---

## 4. Relasi Model

| Model | Relasi |
|-------|--------|
| `RoomType` | `hasMany Room`, `belongsToMany Amenity`, `hasMany RoomTypeImage`, `hasMany SeasonalPrice` |
| `Room` | `belongsTo RoomType`, `hasMany BookingDetail` |
| `Booking` | `belongsTo User`, `hasMany BookingDetail`, `hasMany BookingAddon`, `hasMany Payment`, `hasMany BookingStatusLog`, `hasMany ExtraCharge`, `hasOne Review`, `hasOne Cancellation`, `hasMany Reschedule` |
| `BookingDetail` | `belongsTo Booking`, `belongsTo RoomType`, `belongsTo Room` |
| `Payment` | `belongsTo Booking`, `belongsTo User` (verifikator) |
| `Voucher` | `hasMany VoucherUsage` |

---

## 5. Konvensi Variabel Controller → Blade

Frontend memakai nama variabel ini; Backend wajib mengirim dengan nama yang sama (`compact()` / array view).

| Halaman | Variabel | Tipe | Isi |
|---------|----------|------|-----|
| `landing.home` | `$featuredRoomTypes` | Collection\<RoomType\> | 3–4 tipe unggulan |
| | `$reviews` | Collection\<Review\> | Ulasan published |
| `landing.rooms.index` | `$roomTypes` | Collection\<RoomType\> | Hasil filter |
| | `$filters` | array | `check_in_date`, `check_out_date`, `rooms`, `adults`, `children`, `price_min`, `price_max`, `amenities`, `sort` |
| | `$amenities` | Collection\<Amenity\> | `[BARU]` pilihan checkbox panel filter; `PRD-Frontend.md` §4.2 menuntut filter fasilitas tetapi kontrak awal belum menyebut sumber datanya |
| | `$nearestAvailable` | Collection nullable | Saran tanggal terdekat saat hasil kosong |
| `landing.rooms.show` | `$roomType` | RoomType | |
| | `$rateBreakdown` | array | Hasil `PricingService@getDailyRateBreakdown` |
| | `$availableUnits` | int nullable | `[BARU]` sisa kuota untuk panel pemesanan (`PRD-Frontend.md` §4.3); `null` bila tanggal belum dipilih |
| `landing.booking.checkout` | `$booking` | Booking (belum tersimpan) | Objek draft dari session |
| | `$addons` | Collection\<Addon\> | Add-on aktif |
| | `$priceBreakdown` | `PriceBreakdown` | Hasil `PricingService@calculateBookingTotal` |
| | `$roomType` | RoomType | `[BARU]` ringkasan langkah 1 checkout (`PRD-Frontend.md` §4.4); kontrak awal hanya menyebut `$booking` |
| | `$filters` | array | `[BARU]` tanggal & jumlah tamu dari session, dipakai ulang form checkout |
| `landing.payment.show` | `$booking` | Booking | |
| | `$payment` | Payment nullable | |
| | `$expiresAt` | Carbon | Untuk countdown 2 jam |
| | `$gatewayData` | object nullable | `{token, redirect_url}` dari `createGatewayTransaction`; `null` jika sudah ada gateway pending atau bukan `pending_payment` |
| | `$gatewayError` | string nullable | Error message jika credentials gateway kosong |
| `landing.customer.bookings` | `$bookings` | LengthAwarePaginator\<Booking\> | |
| | `$status` | string nullable | `[BARU]` filter status aktif dari query, dipakai untuk menandai tab |
| `landing.customer.booking-detail` | `$booking` | Booking | Dengan relasi `details`, `payments`, `statusLogs`, `review`, `reschedules`, `cancellation` |
| | `$canReschedule` | bool | `[BARU]` status `confirmed`, belum pernah reschedule, masih ≥ H-3 |
| | `$canCancel` | bool | `[BARU]` status masih dapat dibatalkan (`pending_payment`/`waiting_verification`/`confirmed`) |
| | `$canReview` | bool | `[BARU]` sudah `checked_out` dan belum punya ulasan |
| | `$rescheduleDeadline` | Carbon | `[BARU]` batas H-3 (`check_in - RESCHEDULE_MIN_HOURS`) |
| `landing.customer.reschedule` | `$booking` | Booking | `[BARU]` halaman reschedule (`PRD-Frontend.md` §4.7) |
| | `$roomType` | RoomType | `[BARU]` tipe kamar dari detail booking |
| | `$rooms` | int | `[BARU]` jumlah kamar yang dipesan |
| | `$rescheduleDeadline` | Carbon | `[BARU]` batas H-3 |
| | `$availableUnits` | int nullable | `[BARU]` sisa kuota tanggal baru; `null` bila tanggal belum dipilih |
| | `$newCheckIn`, `$newCheckOut` | string nullable | `[BARU]` tanggal baru dari query untuk mengisi form |
| `landing.customer.profile` | `$user` | User | |
| `admin.dashboard` | `$stats` | array | `revenue_today`, `occupancy_today`, `checkin_today`, `checkout_today`, `dirty_rooms`, `pending_verifications` |
| | `$revenueTrend` | Collection | 7/30 hari |
| `admin.receptionist.tape-chart` | `$rooms`, `$bookings`, `$dates`, `$cells`, `$unassigned`, `$unassignedRoomTypes`, `$start`, `$end` | Collection, Collection, array | Matriks kamar + booking belum dialokasikan |
| `admin.receptionist.front-desk` | `$checkIns`, `$checkOuts`, `$availableRooms`, `$tab`, `$date` | Collection | Filter tanggal untuk check-in/out |
| `admin.receptionist.payments` | `$payments` | LengthAwarePaginator\<Payment\> | Filter status (`TYPE_MANUAL` saja: staff-recorded payments) |
| `admin.housekeeping.room-board` | `$roomsByFloor`, `$summary` | Collection, array | |
| `admin.master.room-types.index` | `$roomTypes`, `$search` | LengthAwarePaginator\<RoomType\>, string | Dengan `rooms_count` |
| `admin.master.room-types.form` | `$roomType`, `$amenities`, `$selectedAmenities` | RoomType, Collection\<Amenity\>, array | Form create/edit |
| `admin.master.rooms.index` | `$rooms`, `$roomTypes`, `$statuses`, `$filters` | LengthAwarePaginator\<Room\>, Collection, array, array | `$filters`: `q`, `room_type_id`, `status` |
| `admin.master.rooms.form` | `$room`, `$roomTypes`, `$statuses` | Room, Collection\<RoomType\>, array | |
| `admin.master.amenities.index` | `$amenities`, `$search` | LengthAwarePaginator\<Amenity\>, string | Dengan `room_types_count` |
| `admin.master.amenities.form` | `$amenity` | Amenity | |
| `admin.master.addons.index` | `$addons`, `$search` | LengthAwarePaginator\<Addon\>, string | |
| `admin.master.addons.form` | `$addon`, `$units` | Addon, array | `$units`: `unit_type` => label |
| `admin.users.index` | `$users`, `$roles`, `$filters` | LengthAwarePaginator\<User\>, array, array | `$filters`: `q`, `role` |
| `admin.users.form` | `$user`, `$roles` | User, array | `$roles`: `role` => label |
| `admin.pricing.index` | `$roomTypes`, `$previews`, `$weekdayDate`, `$weekendDate` | Collection\<RoomType\>, array, Carbon, Carbon | `$previews[id]`: `weekday`, `weekend`, `season`, `season_name` |
| `admin.pricing.seasons.index` | `$seasons`, `$roomTypes`, `$roomTypeId` | LengthAwarePaginator\<SeasonalPrice\>, Collection, int nullable | |
| `admin.pricing.seasons.form` | `$season`, `$roomTypes` | SeasonalPrice, Collection\<RoomType\> | |
| `admin.pricing.vouchers.index` | `$vouchers`, `$search` | LengthAwarePaginator\<Voucher\>, string | |
| `admin.pricing.vouchers.form` | `$voucher` | Voucher | |
| `admin.reports.index` | `$from`, `$to`, `$roomTypeId`, `$roomTypes`, `$summary`, `$daily`, `$occupancy`, `$byRoomType` | Carbon, Carbon, int nullable, Collection, array, array, array, array | `$summary`: `revenue`, `bookings`, `occupancy`, `avg_nights`, `room_nights` |
| `admin.reports.pdf` | `$report`, `$from`, `$to`, `$roomTypeId` | array, Carbon, Carbon, int nullable | `$report`: `from`, `to`, `summary`, `daily`, `occupancy`, `by_room_type`, `room_type` |

---

## 6. Enum (Nilai Resmi)

Nilai disimpan sebagai `string`. **Jangan gunakan `enum` DB** agar penambahan nilai tidak butuh migrasi.

### 6.1 `bookings.status` — 7 nilai

| Nilai | Label UI | Badge | Sumber |
|-------|----------|-------|--------|
| `pending_payment` | Menunggu Pembayaran | kuning | `PRD-Frontend.md` §6 |
| `waiting_verification` | Menunggu Verifikasi | biru | `PRD-Frontend.md` §6 |
| `confirmed` | Terkonfirmasi | hijau | `PRD-Frontend.md` §6 |
| `checked_in` | Sedang Menginap | ungu | `PRD-Frontend.md` §6 |
| `checked_out` | Selesai | abu | `PRD-Frontend.md` §6 |
| `cancelled` | Dibatalkan | merah | `PRD-Frontend.md` §6 |
| `expired` | Kedaluwarsa | abu gelap | `PRD-Frontend.md` §6 |

### 6.2 `bookings.payment_status` — 6 nilai (`D-01`)

| Nilai | Label UI | Sumber |
|-------|----------|--------|
| `unpaid` | Belum Dibayar | `PRD-Frontend.md` §6 |
| `dp_paid` | DP Terbayar | `PRD-Frontend.md` §6 |
| `paid` | Lunas | `PRD-Frontend.md` §6 |
| `waiting_verification` | Menunggu Verifikasi | `PRD-Frontend.md` §6 · `D-01` |
| `refunded` | Dikembalikan | `PRD-Frontend.md` §6 |
| `rejected` | Ditolak | `PRD-Frontend.md` §6 |

> `PRD-Backend.md` §2.2 hanya menulis 5 nilai (tanpa `waiting_verification`). Keputusan `D-01` mengikuti `PRD-Frontend.md` §6 karena alur `verifyManualPayment` memerlukan status ini.

### 6.3 `rooms.status` — 5 nilai

| Nilai | Badge | Transisi yang diizinkan | Sumber |
|-------|-------|-------------------------|--------|
| `available` | hijau | → `occupied` (check-in), → `maintenance` | `PRD-Frontend.md` §6 |
| `occupied` | biru | → `dirty` (check-out) | `PRD-Frontend.md` §6 |
| `dirty` | oranye | → `cleaning` | `PRD-Frontend.md` §6 |
| `cleaning` | kuning | → `available`, → `maintenance` | `PRD-Frontend.md` §6 |
| `maintenance` | merah | → `available` | `PRD-Frontend.md` §6 |

**Aturan:** check-in hanya boleh ke kamar `available`. Sumber: `PRD.md` §2.3.6.

### 6.4 `payments.status` — 4 nilai

`pending` · `success` · `failed` · `rejected` — Sumber: `PRD-Backend.md` §2.2.

### 6.5 `bookings.payment_scheme` — 2 nilai

`full` · `dp_50` — Sumber: `PRD-Backend.md` §2.2.

### 6.6 `vouchers.type` — 2 nilai

`fixed` · `percent` — Sumber: `PRD-Backend.md` §2.3.

### 6.7 `addons.unit_type` — 3 nilai

`per_night` · `per_person` · `fixed` — Sumber: `PRD-Backend.md` §2.1.

### 6.8 `payments.payment_method` — 6 nilai

`va` · `qris` · `ewallet` · `transfer` · `cash` · `edc` — Sumber: `PRD-Backend.md` §2.2, `PRD-Frontend.md` §5.3.

### 6.9 `payments.payment_type` — 2 nilai

`gateway` · `manual` — Sumber: `PRD-Backend.md` §2.2.

### 6.10 `users.role` — 4 nilai

`guest` · `receptionist` · `housekeeping` · `admin` — Sumber: `PRD-Backend.md` §4.

### 6.11 `bookings.identity_type` — 2 nilai

`ktp` · `passport` — Sumber: `PRD.md` §2.2 B.

---

## 7. Pengecualian Nama Field

Selain daftar ini, **nama input form harus sama dengan nama kolom**.

| Nama input | Kolom tujuan | Alasan |
|------------|--------------|--------|
| `addons[]` | tabel `booking_addons` | Checkbox multi-pilih menghasilkan array id add-on |
| `extra_charges[][description]`, `extra_charges[][amount]` | tabel `extra_charges` | Form dinamis saat check-out |
| `proof_file` | `payments.proof_file` | Nama field unggahan (staff saja; customer online wajib gateway) |
| `identity_file` | – (disimpan terpisah) | Scan identitas, opsional |
| `voucher_code` | `vouchers.code` (lookup) | Kode diketik user, disimpan di `voucher_usages` |
| `check_in_now` | – (flag aksi) | Walk-in langsung check-in, tidak disimpan |

---

## 8. Aturan Validasi Wajib

Sumber: `PRD-Backend.md` §7.2.

| Field | Aturan | FormRequest |
|-------|--------|-------------|
| `check_out_date` | `after:check_in_date`, minimal 1 malam | `StoreBookingRequest` |
| `check_in_date` | `after_or_equal:today` | `StoreBookingRequest`, `RescheduleRequest` |
| `rooms` | `integer, min:1`, tidak melebihi kuota | `StoreBookingRequest` |
| `adults` | `integer, min:1` | `StoreBookingRequest` |
| `children` | `integer, min:0` | `StoreBookingRequest` |
| `payment_scheme` | `in:full,dp_50` | `StoreBookingRequest` |
| `proof_file` | `mimes:jpg,jpeg,png,pdf`, `max:5120` | `ManualPaymentRequest` (DEPRECATED: online wajib gateway) |
| `rating` | `integer, between:1,5` | `ReviewRequest` |
| `reason` | `required, string, max:500` (pembatalan) | `CancellationRequest` |
| `notes` | `required_if:decision,reject` | `PaymentVerificationRequest` |
| `room_id` | Kamar harus `available` **dan** belum terpakai booking lain | `CheckInRequest` |
| `new_check_in_date` | `reschedule_count < 1` dan `now() <= check_in_date - 72 jam` | `RescheduleRequest` |

**Validasi bisnis** (kuota, voucher, reschedule, check-in) **wajib** juga di Service, bukan hanya FormRequest. Sumber: `PRD-Backend.md` §4.

---

## 9. Contoh Payload JSON

### 9.1 `GET /api/availability`

```json
// request
{ "room_type_id": 2, "check_in_date": "2026-12-01", "check_out_date": "2026-12-03" }

// 200 OK
{ "room_type_id": 2, "available": 3, "is_available": true }
```

### 9.2 `POST /api/vouchers/validate`

```json
// request
{ "code": "NATARU25", "subtotal": 1700000 }

// 200 OK — valid
{ "valid": true, "type": "percent", "value": 25, "discount": 425000, "message": "Voucher berhasil diterapkan" }

// 200 OK — tidak valid
{ "valid": false, "discount": 0, "message": "Kode voucher sudah kadaluarsa" }
```

### 9.3 `PATCH /housekeeping/rooms/{room}/status`

```json
// request
{ "status": "cleaning", "notes": null }

// 200 OK
{ "room": { "id": 5, "room_number": "101", "status": "cleaning", "updated_at": "2026-12-01T10:15:00+07:00" } }

// 409 Conflict — status sudah diubah staf lain
{ "message": "Status kamar sudah berubah. Silakan muat ulang data." }
```

### 9.4 `POST /api/payments/webhook`

```json
// request (contoh Midtrans)
{
  "order_id": "BK-20261201-A1B2",
  "transaction_id": "midtrans-9f8e7d",
  "transaction_status": "settlement",
  "gross_amount": "850000.00"
}

// 200 OK
{ "status": "ok" }

// 401 Unauthorized — signature tidak cocok
{ "message": "Invalid signature" }
```

---

## 10. Pemetaan Status Gateway → `payments.status`

Sumber: `PRD-Backend.md` §6.1.

| Status gateway | `payments.status` | `bookings.status` | `bookings.payment_status` |
|----------------|-------------------|-------------------|---------------------------|
| `settlement` / `capture` | `success` | `confirmed` | `paid` (skema `full`) / `dp_paid` (skema `dp_50`) |
| `pending` | `pending` | `pending_payment` | `unpaid` |
| `deny` / `expire` / `cancel` | `failed` | `pending_payment` (sampai scheduler expire) | `unpaid` |

**Idempoten:** jika `transaction_id` sudah ada dengan status `success`, webhook diabaikan. Sumber: `PRD-Backend.md` §6.1.
