# Panduan Dokumentasi Proyek Reservasi Hotel

> **Sumber kebenaran:** `PRD.md`, `PRD-Frontend.md`, `PRD-Backend.md`
> **Versi:** 1.0 · **Berlaku untuk branch:** `main`, `frontend`, `backend`
> **Aturan:** jika isi dokumen di folder `docs/` berbeda dengan PRD, **PRD yang menang** dan dokumen wajib diperbaiki. Bagian yang tidak berasal dari PRD ditandai `[BARU]` beserta alasannya.

Dokumen ini adalah pintu masuk untuk seluruh anggota tim — manusia maupun AI coding agent. Baca bagian ini dulu, lalu masuk ke dokumen yang sesuai peran Anda.

---

## 1. Peta Dokumen

| Dokumen | Isi | Wajib dibaca oleh |
|---------|-----|-------------------|
| `PRD.md` | Visi produk, aktor, aturan bisnis inti, arsitektur sistem | Semua |
| `PRD-Frontend.md` | 31 halaman, layout, komponen Blade, state UI, matriks status visual | Frontend |
| `PRD-Backend.md` | Skema DB, service layer, middleware role, queue, integrasi | Backend |
| `docs/KONTRAK-ROUTING.md` | Daftar route kanonik: URI, nama, controller, middleware, request, response | Semua (**wajib**) |
| `docs/KONTRAK-DATA.md` | Tabel, kolom, enum, contoh payload JSON, konvensi variabel Blade | Semua (**wajib**) |
| `docs/TUGAS.md` | Pembagian tugas 3 orang × 6 fase, Definition of Done, dependency | Semua |
| `docs/ALUR-KERJA.md` | Alur Git, format commit, aturan PR, aturan migrasi | Semua |
| `CONTRIBUTING.md` | Ringkasan alur kerja (tautan ke `docs/ALUR-KERJA.md`) | Semua |

**Urutan baca untuk anggota baru:**
`PRD.md` → `docs/KONTRAK-ROUTING.md` → `docs/KONTRAK-DATA.md` → `docs/TUGAS.md` → `docs/ALUR-KERJA.md` → PRD sesuai peran.

---

## 2. Peta Peran

| Peran | Branch kerja | Fokus utama | Dokumen acuan |
|-------|--------------|-------------|---------------|
| **Ketua Proyek** (Anda) | `main` (hanya merge & dokumen) | Review PR, merge, jaga konsistensi kontrak, uji alur end-to-end | Semua |
| **Frontend** | `frontend` | `resources/views/**`, `public/landing/**`, `public/admin/**`, komponen Blade | `PRD-Frontend.md`, `docs/KONTRAK-ROUTING.md` (kolom Request & Response), `docs/KONTRAK-DATA.md` (konvensi variabel) |
| **Backend** | `backend` | `app/**`, `routes/**`, `database/**`, `.env.example` | `PRD-Backend.md`, `docs/KONTRAK-ROUTING.md`, `docs/KONTRAK-DATA.md` |

Aturan kepemilikan file secara lengkap ada di `docs/ALUR-KERJA.md` §4.

---

## 3. Log Keputusan (Decision Log)

Keputusan di bawah ini **mengikat** dan sudah disetujui ketua proyek. Semua dokumen turunan wajib mengikuti.

| Kode | Keputusan | Alasan | Sumber |
|------|-----------|--------|--------|
| `D-01` | `bookings.payment_status` memiliki **6 nilai**, termasuk `waiting_verification` | `PRD-Backend.md` §2.2 menulis 5 nilai, `PRD-Frontend.md` §6 menulis 6 nilai. Frontend menang karena alur verifikasi pembayaran manual membutuhkan status "menunggu verifikasi" | Konflik PRD |
| `D-02` | `TAX_RATE=10` (PB1), `SERVICE_CHARGE_RATE=0`, dibaca dari `.env` | `PRD-Backend.md` §3.2 mewajibkan perhitungan "pajak & service charge" tetapi tidak menyebut angka. Dibuat konfigurabel agar bisa diubah tanpa deploy | `[BARU]` — melengkapi PRD-Backend §3.2 |
| `D-03` | Tambah kolom `booking_details.quantity` (default `1`) | `PRD-Frontend.md` §4.1 punya field jumlah kamar dan `PRD-Backend.md` §7.1 memvalidasi `$data['rooms']`, tetapi skema `booking_details` tidak punya kolom jumlah | `[BARU]` — menutup gap multi-kamar |
| `D-04` | Kontrak route berisi **36 route PRD + 17 route tambahan** | `PRD-Frontend.md` §3 hanya mendaftarkan halaman, sementara §4.5, §4.8, §5.4–§5.6, §5.9 dan §8.7 menuntut aksi yang belum punya route | `[BARU]` — rincian di `docs/KONTRAK-ROUTING.md` §8 |
| `D-05` | Controller kamar dipisah: `Public\RoomController` dan `Admin\RoomController` | `PRD-Frontend.md` §3 memakai nama `RoomController` untuk dua URI berbeda (`/rooms` dan `/admin/rooms`) | Sesuai struktur `PRD-Backend.md` §1 |
| `D-06` | File `PRD.md.md` dihapus | Isinya identik dengan `PRD.md` (117 baris, sama) — dua sumber kebenaran membingungkan | Audit repo |

---

## 4. Konvensi Global Proyek

Aturan berikut berlaku di seluruh kode dan dokumen.

| Aspek | Ketentuan | Sumber |
|-------|-----------|--------|
| Arsitektur | Laravel 12 Monolith, pola **Controller → Service → Model** | `PRD.md` §3.1 |
| Templating | Laravel Blade, dua kerangka terpisah (publik & panel staf) | `PRD-Frontend.md` §1 |
| Route | Semua route web di `routes/web.php`; hanya webhook di `routes/api.php` | `PRD-Backend.md` §6.1 |
| Validasi | FormRequest (`StoreBookingRequest`, `WalkInBookingRequest`, `RescheduleRequest`, `ManualPaymentRequest`, …) | `PRD-Backend.md` §1 |
| Otorisasi | Middleware `role:admin|receptionist|housekeeping` + Policy kepemilikan booking | `PRD-Backend.md` §4 |
| Status | Disimpan sebagai `string` + konstanta PHP, **bukan** `enum` DB (mudah ditambah) | `PRD-Backend.md` §2.2 |
| Zona waktu | `Asia/Jakarta` | `PRD.md` §2.3 (check-in 14.00) |
| Mata uang | Rupiah, format tampilan `Rp 1.250.000`, disimpan sebagai `decimal(12,2)` | `PRD-Frontend.md` §8.5 |
| Format tanggal tampilan | `d M Y` (contoh: `24 Nov 2026`) | `PRD-Frontend.md` §8.5 |
| Penamaan route | `grup.aksi`, contoh `my.bookings.show`, `admin.room-types.index` | `docs/KONTRAK-ROUTING.md` |
| Penamaan tabel | plural snake_case (`room_types`, `booking_details`) | `PRD-Backend.md` §2 |
| Penamaan view | `{area}/{domain}/{halaman}.blade.php` | `PRD-Frontend.md` §2 |

### 4.1 Aturan untuk AI Coding Agent

Bagian ini untuk agent yang membaca dokumen ini sebagai konteks:

1. **Jangan mengarang route, nama route, nama kolom, atau nilai enum.** Ambil persis dari `docs/KONTRAK-ROUTING.md` dan `docs/KONTRAK-DATA.md`.
2. **Jangan mengubah `routes/web.php` kecuali Anda mengerjakan peran Backend.** Frontend mengajukan route baru lewat Pull Request ke Backend.
3. **Jangan menambah kolom DB tanpa memperbarui `docs/KONTRAK-DATA.md` di commit yang sama.**
4. Jika instruksi pengguna bertentangan dengan dokumen ini, **sebutkan konfliknya lebih dulu**, lalu ikuti keputusan pengguna dan perbarui dokumen.
5. Tandai setiap penyimpangan baru dengan `[BARU]` + alasan, jangan menyisipkan diam-diam.
6. Semua nominal uang dihitung di `PricingService` — jangan menghitung harga di Blade atau controller.

---

## 5. Quick Start (untuk anggota yang baru clone)

```bash
git clone https://github.com/Dwisans/reservasi-hotel.git
cd reservasi-hotel
composer install
copy .env.example .env          # Windows
php artisan key:generate
# sesuaikan DB_DATABASE di .env, lalu:
php artisan migrate --seed
php artisan storage:link
npm install && npm run dev
php artisan serve
```

Detail peran, termasuk perintah yang boleh dijalankan Frontend vs Backend, ada di `docs/ALUR-KERJA.md` §2.

---

## 6. Versi Dokumen

| Dokumen | Versi | Terakhir diubah | Diubah oleh |
|---------|-------|-----------------|-------------|
| `docs/00-PANDUAN.md` | 1.0 | 2026-12-01 | Ketua Proyek |
| `docs/KONTRAK-ROUTING.md` | 1.0 | 2026-12-01 | Ketua Proyek |
| `docs/KONTRAK-DATA.md` | 1.0 | 2026-12-01 | Ketua Proyek |
| `docs/TUGAS.md` | 1.0 | 2026-12-01 | Ketua Proyek |
| `docs/ALUR-KERJA.md` | 1.0 | 2026-12-01 | Ketua Proyek |

**Aturan perubahan:** setiap PR yang mengubah route, kolom, atau enum **wajib** menaikkan versi dokumen terkait (minor, contoh `1.0` → `1.1`) dan mengisi tabel ini.
