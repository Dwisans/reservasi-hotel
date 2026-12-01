# Pembagian Tugas & Rencana Kerja

> **Sumber kebenaran:** `PRD.md`, `PRD-Frontend.md`, `PRD-Backend.md`
> **Versi:** 1.0 · **Berlaku untuk branch:** `main`, `frontend`, `backend`
> **Aturan:** jika dokumen ini berbeda dengan PRD, PRD yang menang. Bagian tanpa rujukan PRD ditandai `[BARU]` beserta alasannya.

Dokumen ini menetapkan **siapa mengerjakan apa**, **urutan pengerjaan**, dan **kapan sebuah tugas dianggap selesai**. Fase mengikuti `PRD-Frontend.md` §9 dan `PRD-Backend.md` §10, digabung menjadi 6 fase bersama.

---

## 0. Aturan Wajib

1. Satu tugas = satu branch = satu Pull Request. Jangan menggabungkan dua fitur dalam satu PR.
2. Tugas yang punya **dependency** tidak boleh dimulai sebelum dependensinya selesai (lihat §4).
3. Backend **selalu** mengerjakan migrasi + service sebelum Frontend menyambungkan view.
4. Jika Frontend butuh data yang belum ada, **jangan mengarang struktur data** — ajukan perubahan ke `docs/KONTRAK-DATA.md` lewat PR.
5. Setiap tugas wajib memakai nama route dan kolom dari `docs/KONTRAK-ROUTING.md` dan `docs/KONTRAK-DATA.md`.

---

## 1. Struktur Tim

| Peran | Nama | Branch | Fokus | Tidak boleh menyentuh |
|-------|------|--------|-------|-----------------------|
| **Ketua Proyek** | (Anda) | `main` | Review PR, merge, uji end-to-end, jaga kontrak, isi `.env.example` | Fitur yang sedang dikerjakan anggota |
| **Frontend** | Teman 1 | `frontend` | `resources/views/**`, `public/landing/**`, `public/admin/**`, `resources/css`, `resources/js` | `app/**`, `database/**`, `routes/**`, `.env*` |
| **Backend** | Teman 2 | `backend` | `app/**`, `routes/**`, `database/**`, `config/**`, `.env.example` | `resources/views/**`, `public/landing/**` (kecuali aset panel) |

Pembagian ini mengikuti pemisahan layout pada `PRD-Frontend.md` §2 dan struktur folder pada `PRD-Backend.md` §1.

---

## 2. Hak Akses File (Ringkas)

| Path | Frontend | Backend | Ketua |
|------|:--------:|:-------:|:-----:|
| `resources/views/**` | RW | R | R |
| `public/landing/**`, `public/admin/**` | RW | R | R |
| `resources/css/**`, `resources/js/**` | RW | R | R |
| `app/Services/**`, `app/Jobs/**`, `app/Models/**` | R | RW | R |
| `app/Http/Controllers/**`, `app/Http/Requests/**` | R | RW | R |
| `routes/**` | R | RW | R |
| `database/migrations/**`, `database/seeders/**` | R | RW | R |
| `docs/**`, `CONTRIBUTING.md`, `README.md` | R | R | RW |
| `.env.example` | R | RW | R |
| `.env` | lokal | lokal | lokal |

`RW` = baca & tulis · `R` = baca saja.
Atribut `tests/**`: Backend menulis test fitur/unit; Frontend boleh membaca.

---

## 3. Matriks Tugas per Fase

Keterangan: ✅ = mengerjakan · 👀 = review · — = tidak terlibat.

### Fase 1 — Fondasi

Sumber: `PRD-Frontend.md` §9 fase 1, `PRD-Backend.md` §10 fase 1.

| Tugas | Backend | Frontend | Ketua | DoD |
|-------|:-------:|:--------:|:-----:|-----|
| Migrasi 20 tabel + FK + index (`docs/KONTRAK-DATA.md` §2, §3) | ✅ | — | 👀 | `php artisan migrate:fresh --seed` sukses tanpa error |
| Model + relasi + `$casts` + `$fillable` (§4 kontrak data) | ✅ | — | 👀 | Tidak ada kolom PRD yang hilang; relasi sesuai §4 |
| Auth (login, register, logout, reset password) | ✅ | ✅ (view `auth/*`) | 👀 | Tamu bisa daftar → login → logout; `redirect()->intended()` bekerja |
| Middleware `RoleMiddleware` + alias `role` + registrasi CSRF webhook | ✅ | — | 👀 | `role:admin` menolak tamu dengan 403 |
| Seeder: tipe kamar, unit kamar, add-on, seasonal, voucher, akun staf 4 role | ✅ | — | 👀 | Ada minimal 1 akun per role; data contoh bisa dipakai FE |
| Layout publik (`landing/layouts/*`) | — | ✅ | 👀 | 5 file layout sesuai `PRD-Frontend.md` §2 |
| Layout panel staf (`admin/layouts/*`) + sidebar bersyarat role | — | ✅ | 👀 | Menu mengikuti tabel `PRD-Frontend.md` §5 |
| Komponen dasar: `x-status-badge`, `x-form.*`, `x-modal`, `x-flash`, `x-empty-state`, `x-stat-card`, `x-table` | — | ✅ | 👀 | Semua status di §6 PRD-Frontend punya badge |
| `.env.example` (DB, `TAX_RATE`, `SERVICE_CHARGE_RATE`, gateway, WA) | ✅ | — | ✅ | Anggota baru bisa `copy .env.example .env` tanpa menebak |

**Gate fase 1:** `php artisan migrate:fresh --seed` + login sebagai 4 role berhasil.

### Fase 2 — Katalog, Pricing & Availability

Sumber: `PRD-Frontend.md` §9 fase 2, `PRD-Backend.md` §10 fase 2.

| Tugas | Backend | Frontend | Ketua | DoD |
|-------|:-------:|:--------:|:-----:|-----|
| `PricingService@calculateNightlyRate` (high season > weekend > weekday) | ✅ | — | 👀 | Unit test lulus untuk 3 kasus prioritas |
| `PricingService@calculateBookingTotal` + `PriceBreakdown` + pajak (`D-02`) | ✅ | — | 👀 | Total = subtotal + addon − diskon + pajak |
| `PricingService@applyVoucher` | ✅ | — | 👀 | Menolak voucher kadaluarsa, kuota habis, `min_spend` tidak terpenuhi |
| `AvailabilityService` (kuota, irisan tanggal, `isDateRangeValid`) | ✅ | — | 👀 | Irisan `A.check_in < B.check_out && A.check_out > B.check_in` sesuai PRD |
| `GET /rooms` filter + `GET /rooms/{slug}` + `GET /api/availability` | ✅ | — | 👀 | JSON §9.1 kontrak data sesuai |
| Beranda `landing.home` (hero, search widget, highlight, fasilitas, ulasan, CTA) | — | ✅ | 👀 | Semua blok `PRD-Frontend.md` §4.1 tampil |
| Katalog `landing.rooms.index` (filter, kartu, state loading/empty/error) | — | ✅ | 👀 | 3 state wajib ada; filter mengirim query sesuai kontrak route #2 |
| Detail `landing.rooms.show` (galeri, fasilitas, rincian tarif per malam) | — | ✅ | 👀 | Rincian menandai weekday/weekend/high season |
| `x-room-card`, `x-search-form`, `x-price-summary` | — | ✅ | 👀 | Dipakai ulang di beranda & katalog |

**Gate fase 2:** mencari kamar untuk 2 malam menghasilkan total yang sama di tampilan FE dan hasil unit test BE.

### Fase 3 — Booking & Pembayaran

Sumber: `PRD-Frontend.md` §9 fase 2, `PRD-Backend.md` §10 fase 3–4.

| Tugas | Backend | Frontend | Ketua | DoD |
|-------|:-------:|:--------:|:-----:|-----|
| `BookingService@createBooking` (transaksi, `lockForUpdate`, kode booking, `expires_at` 2 jam) | ✅ | — | 👀 | Feature test booking bersamaan: tidak ada overbooking |
| `BookingService@createWalkInBooking` | ✅ | — | 👀 | `user_id` null, kamar langsung teralokasi |
| `BookingService@expirePendingBookings` + command `booking:auto-expire` (jadwal 5 menit) | ✅ | — | 👀 | Booking `pending_payment` lewat 2 jam → `expired`, kuota kembali |
| `PaymentService@submitManualPayment` + `POST /booking/{code}/payment` | ✅ | — | 👀 | Bukti tersimpan di storage privat, status `waiting_verification` |
| `PaymentService@createGatewayTransaction` + webhook idempoten + `/api/payments/webhook` | ✅ | — | 👀 | Replay webhook tidak menggandakan pembayaran |
| FormRequest: `StoreBookingRequest`, `WalkInBookingRequest`, `ManualPaymentRequest` | ✅ | — | 👀 | Validasi §8 kontrak data diterapkan |
| Halaman checkout `landing.booking.checkout` (stepper 6 langkah + ringkasan sticky) | — | ✅ | 👀 | Promo berhasil/gagal punya state jelas |
| Halaman pembayaran `landing.payment.show` + `x-countdown` | — | ✅ | 👀 | Countdown dari `expires_at` server, merah saat < 15 menit |
| Halaman sukses `landing.payment.success` | — | ✅ | 👀 | Tombol unduh E-Voucher muncul setelah `confirmed` |
| `POST /api/vouchers/validate` dikonsumsi form promo | ✅ | ✅ | 👀 | Diskon tampil tanpa reload |

**Gate fase 3:** alur penuh beranda → cari → checkout → bayar manual → verifikasi staf → `confirmed` berjalan tanpa data palsu.

### Fase 4 — Dasbor Tamu

Sumber: `PRD-Frontend.md` §9 fase 3, `PRD-Backend.md` §5.1.

| Tugas | Backend | Frontend | Ketua | DoD |
|-------|:-------:|:--------:|:-----:|-----|
| `BookingPolicy` (`view`, `update`) untuk kepemilikan booking | ✅ | — | 👀 | Tamu A mendapat 403 saat membuka booking tamu B |
| `CustomerBookingController` (index, show, reschedule, cancel) | ✅ | — | 👀 | `can:view,booking` aktif di route #19–25 |
| `ReviewController@store` (hanya setelah `checked_out`) | ✅ | — | 👀 | Ulasan ganda ditolak (unique `reviews.booking_id`) |
| `ProfileController` (update profil + ubah password) | ✅ | — | 👀 | Password lama salah → error validasi |
| Unduh E-Voucher & Invoice PDF (`SendBookingVoucherJob`, dompdf) | ✅ | — | 👀 | PDF bisa diunduh tamu pemilik saja |
| `landing.customer.bookings` (filter status, badge, pagination) | — | ✅ | 👀 | 7 status tampil dengan warna §6 PRD-Frontend |
| `landing.customer.booking-detail` (timeline status, aksi kontekstual) | — | ✅ | 👀 | Tombol reschedule hilang setelah 1x atau < H-3 |
| `landing.customer.reschedule` + modal cancel + modal review | — | ✅ | 👀 | Selisih harga tampil sebelum konfirmasi |
| `landing.customer.profile` | — | ✅ | 👀 | Form terisi otomatis dari `$user` |

**Gate fase 4:** tamu dapat reschedule 1x, cancel, dan memberi ulasan sesuai aturan `PRD.md` §2.3.5.

### Fase 5 — Operasional & Housekeeping

Sumber: `PRD-Frontend.md` §9 fase 4–5, `PRD-Backend.md` §10 fase 5.

| Tugas | Backend | Frontend | Ketua | DoD |
|-------|:-------:|:--------:|:-----:|-----|
| `BookingService@checkIn` (validasi kamar `available`, alokasi `room_id`, set `occupied`) | ✅ | — | 👀 | Check-in ke kamar `dirty` ditolak dengan pesan jelas |
| `BookingService@checkOut` + `extra_charges` (set `dirty`, catat `room_status_logs`) | ✅ | — | 👀 | Total tagihan akhir benar, kamar jadi `dirty` |
| `PaymentService@verifyManualPayment` (setuju/tolak + catatan wajib) | ✅ | — | 👀 | Tolak → booking kembali `pending_payment` dengan timer tersisa |
| `Staff\HousekeepingController@updateStatus` + transisi status yang sah | ✅ | — | 👀 | `dirty → cleaning → available`; transisi ilegal ditolak |
| `TapeChartController`, `WalkInController`, `FrontDeskController` | ✅ | — | 👀 | Tape chart memuat irisan booking dengan benar |
| Dashboard `admin.dashboard` + `x-stat-card` + grafik 7/30 hari | ✅ (data) | ✅ (view) | 👀 | Varian housekeeping menampilkan ringkasan kamar, bukan pendapatan |
| Tape chart `admin.receptionist.tape-chart` (matriks, legenda, klik sel) | — | ✅ | 👀 | Klik sel kosong membuka walk-in dengan tanggal & kamar terisi |
| Walk-in `admin.receptionist.walk-in` (ringkasan biaya real-time) | — | ✅ | 👀 | Konflik kamar tampil sebagai error, bukan 500 |
| Front desk `admin.receptionist.front-desk` (2 tab + 2 modal) | — | ✅ | 👀 | Kamar tidak `available` disabled beserta alasannya |
| Verifikasi `admin.receptionist.payments` (pratinjau bukti, setujui/tolak) | — | ✅ | 👀 | Modal pratinjau mendukung gambar dan PDF |
| Room board `admin.housekeeping.room-board` (grid per lantai, optimistic update) | — | ✅ | 👀 | Konflik status mengembalikan 409 dan memicu refresh |

**Gate fase 5:** resepsionis dapat melayani satu tamu penuh: walk-in → check-in → check-out → kamar `dirty` → housekeeping `available`.

### Fase 6 — Admin, Notifikasi & Laporan

Sumber: `PRD-Frontend.md` §9 fase 6, `PRD-Backend.md` §10 fase 6.

| Tugas | Backend | Frontend | Ketua | DoD |
|-------|:-------:|:--------:|:-----:|-----|
| CRUD master: tipe kamar, unit kamar, fasilitas, add-on | ✅ | ✅ (view) | 👀 | Validasi unik (nomor kamar, slug) berjalan |
| CRUD tarif dasar, high season, voucher + validasi periode tumpang tindih | ✅ | — | 👀 | Periode beririsan ditolak |
| CRUD pengguna & role + reset password staf | ✅ | — | 👀 | Hanya `admin` bisa mengakses |
| `ReportService` (`dailyRevenue`, `occupancyRate`, `revenueByRoomType`) | ✅ | — | 👀 | Occupancy = (terjual / tersedia) × 100 |
| Ekspor Excel (`maatwebsite/excel`) & PDF (`barryvdh/laravel-dompdf`) | ✅ | — | 👀 | File terunduh dan isinya sesuai filter |
| Queue: `SendBookingVoucherJob`, `SendWhatsAppNotificationJob`, `SendPaymentReminderJob` | ✅ | — | 👀 | Kegagalan job tidak membatalkan transaksi |
| Scheduler: `booking:reminder-h1`, `report:daily-summary`, `housekeeping:daily-reset` | ✅ | — | 👀 | `php artisan schedule:list` menampilkan 4 command |
| Halaman master (`admin/master/*`) | — | ✅ | 👀 | Pola index + form seragam sesuai §5.7 |
| Halaman tarif & promo (`admin/pricing/*`) | — | ✅ | 👀 | Preview urutan prioritas harga tampil |
| Halaman pengguna (`admin/users/*`) | — | ✅ | 👀 | Role tampil sebagai badge |
| Halaman laporan (`admin/reports/index`) + tombol ekspor | — | ✅ | 👀 | Filter tanggal mengubah kartu ringkasan & grafik |

**Gate fase 6:** laporan bulan berjalan dapat diekspor ke `.xlsx` dan `.pdf` dengan angka yang sama seperti tampilan.

---

## 4. Dependency & Critical Path

| Tugas | Bergantung pada | Konsekuensi jika dilanggar |
|-------|-----------------|----------------------------|
| Semua view Frontend | Layout + komponen Fase 1 | View ditulis ulang saat layout berubah |
| Checkout (FE) | `PricingService` + `AvailabilityService` (Fase 2) | Harga di layar ≠ harga tersimpan |
| Pembayaran (FE) | `BookingService` + `PaymentService` (Fase 3) | Tidak ada `booking_code` untuk diuji |
| Dasbor tamu (FE) | `BookingPolicy` + `CustomerBookingController` (Fase 4) | Data tamu lain bisa bocor saat demo |
| Tape chart & front desk (FE) | `checkIn`/`checkOut` + data booking (Fase 5) | Matriks tidak bisa diuji |
| Laporan (FE) | `ReportService` (Fase 6) | Grafik memakai data dummy |

**Urutan kritis (tidak bisa diparalelkan):**
`Migrasi → Model → PricingService + AvailabilityService → BookingService → PaymentService → Operasional → Laporan`

**Yang bisa dikerjakan paralel:** view Frontend Fase 1–2 (layout, komponen, beranda, katalog) dapat berjalan bersamaan dengan Backend Fase 1–2 selama **nama variabel** mengikuti `docs/KONTRAK-DATA.md` §5.

---

## 5. Serah Terima (Handoff)

Setiap kali Backend menyelesaikan sebuah fase, kirim ke grup dengan format:

```
SELESAI: Fase 2 — Pricing & Availability
Route siap: GET /rooms, GET /rooms/{slug}, GET /api/availability
Variabel tersedia: $roomTypes, $filters, $rateBreakdown
Cara uji: php artisan migrate:fresh --seed && php artisan serve
Belum selesai: kupon (Fase 3)
```

Frontend **wajib** menunggu pesan ini sebelum menyambungkan view ke data nyata. Sebelum itu, gunakan data statis yang bentuknya sama dengan `docs/KONTRAK-DATA.md` §5.

---

## 6. Definition of Done

### 6.1 Definisi selesai untuk setiap tugas

- [ ] Kode berjalan lokal tanpa error di console browser dan `storage/logs/laravel.log`
- [ ] Memakai route name & kolom sesuai `docs/KONTRAK-ROUTING.md` dan `docs/KONTRAK-DATA.md`
- [ ] Tidak ada `dd()`, `var_dump()`, `console.log`, atau kode komentar mati
- [ ] Form memiliki validasi (server-side untuk Backend, atribut + pesan error untuk Frontend)
- [ ] Nominal uang diformat `Rp 1.250.000`, tanggal `d M Y` (`PRD-Frontend.md` §8.5)
- [ ] Sudah `git pull origin main` dan tidak ada konflik
- [ ] PR dibuat dengan deskripsi: apa yang diubah, route yang disentuh, cara menguji

### 6.2 Definisi selesai untuk satu fase

- [ ] Semua tugas pada fase tersebut berstatus selesai
- [ ] Gate fase (lihat akhir setiap tabel §3) lulus
- [ ] Ketua sudah merge ke `main`
- [ ] `docs/KONTRAK-ROUTING.md` / `docs/KONTRAK-DATA.md` diperbarui bila ada route/kolom baru
- [ ] Tidak ada tugas fase berikutnya yang dimulai sebelum gate lulus

### 6.3 Definisi selesai untuk proyek

- [ ] 31 halaman `PRD-Frontend.md` §3 dapat diakses
- [ ] 6 aturan bisnis `PRD.md` §2.3 terbukti lewat test: no overbooking, expiry 2 jam, reschedule 1x H-3, refund ≥ H-3, check-in 14.00 / check-out 12.00, kamar `dirty` tidak bisa check-in
- [ ] Feature test wajib `PRD-Backend.md` §9 lulus semua
- [ ] Seed demo bisa dipakai untuk presentasi
- [ ] `.env.example` lengkap dan `README.md` berisi langkah instalasi yang benar

---

## 7. Milestone (Usulan)

| Milestone | Isi | Indikator |
|-----------|-----|-----------|
| M1 | Fase 1 selesai | Login 4 role + layout siap |
| M2 | Fase 2–3 selesai | Booking & bayar manual berjalan end-to-end |
| M3 | Fase 4–5 selesai | Operasional harian hotel tersimulasi |
| M4 | Fase 6 selesai | Laporan & ekspor jadi, siap demo |

Durasi setiap milestone ditentukan ketua proyek sesuai jam kerja tim; dokumen ini hanya mengunci **urutan** dan **definisi selesai**.

---

## 8. Tugas Tambahan dari Log Keputusan

| Kode | Tugas | Pemilik | Fase |
|------|-------|---------|------|
| `D-01` | Tambahkan `waiting_verification` pada konstanta `payment_status` + badge FE | Backend + Frontend | 1 |
| `D-02` | Baca `TAX_RATE` & `SERVICE_CHARGE_RATE` dari `.env` di `PricingService` | Backend | 2 |
| `D-03` | Migrasi kolom `booking_details.quantity` + hitung `quantity × tarif` di `BookingService` | Backend | 3 |
| `D-04` | Implementasi 17 route `[BARU]` (lihat `docs/KONTRAK-ROUTING.md` §8) | Backend | 3–5 |
| `D-05` | Pisahkan `Public\RoomController` dan `Admin\RoomController` | Backend | 1 |
| `D-06` | Hapus `PRD.md.md` | Ketua | – |
