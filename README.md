# Sistem Reservasi & Manajemen Operasional Hotel

Aplikasi web untuk pemesanan kamar langsung oleh tamu (*direct booking*) hingga pengelolaan operasional harian oleh resepsionis, housekeeping, dan admin — dalam satu sistem terintegrasi.

- **Zero overbooking** — kuota tipe kamar divalidasi dengan transaksi database dan *pessimistic locking*.
- **Tarif dinamis** — harga otomatis menyesuaikan *weekday*, *weekend*, dan *high season*, serta kode promo.
- **Operasional tersinkron** — check-out otomatis menandai kamar `dirty`, lalu masuk antrean housekeeping.

---

## Teknologi

| Komponen | Teknologi |
|----------|-----------|
| Framework | Laravel 12 (PHP 8.2+) |
| Templating | Laravel Blade (layout publik & panel staf terpisah) |
| Database | MySQL / MariaDB (InnoDB) |
| Build | Vite + npm |
| Background | Laravel Queue & Scheduler |
| Integrasi | Payment Gateway (Midtrans/Xendit) & WhatsApp Gateway (Fonnte/Wablas) |

Arsitektur: **Controller → Service → Model** (monolith). Detail: `PRD.md` §3.

---

## Dokumentasi

| Dokumen | Isi |
|---------|-----|
| [`docs/00-PANDUAN.md`](docs/00-PANDUAN.md) | Pintu masuk: peta dokumen, peran, aturan global, log keputusan |
| [`PRD.md`](PRD.md) | Visi produk, aktor, aturan bisnis inti |
| [`PRD-Frontend.md`](PRD-Frontend.md) | 31 halaman, layout, komponen Blade, state UI |
| [`PRD-Backend.md`](PRD-Backend.md) | Skema DB, service layer, queue, integrasi |
| [`docs/KONTRAK-ROUTING.md`](docs/KONTRAK-ROUTING.md) | Daftar route kanonik: URI, nama, controller, middleware, request/response |
| [`docs/KONTRAK-DATA.md`](docs/KONTRAK-DATA.md) | Tabel, kolom, enum, contoh payload, konvensi variabel Blade |
| [`docs/TUGAS.md`](docs/TUGAS.md) | Pembagian tugas 6 fase, dependency, Definition of Done |
| [`docs/ALUR-KERJA.md`](docs/ALUR-KERJA.md) | Alur Git, format commit, aturan PR & migrasi |
| [`CONTRIBUTING.md`](CONTRIBUTING.md) | Ringkasan panduan kontribusi |

---

## Instalasi

**Prasyarat:** PHP 8.2+, Composer 2, Node.js 18+, MySQL/MariaDB, Git.

```bash
git clone https://github.com/Dwisans/reservasi-hotel.git
cd reservasi-hotel
git checkout main          # kode stabil

composer install
copy .env.example .env     # Windows — Linux/macOS: cp .env.example .env
php artisan key:generate

# buat database baru, lalu sesuaikan DB_DATABASE di .env
php artisan migrate --seed
php artisan storage:link

npm install
npm run dev                # atau: npm run build
php artisan serve
```

Buka `http://127.0.0.1:8000`.

**Akun demo** (dibuat oleh seeder, lihat `database/seeders/`):

| Role | Email | Password |
|------|-------|----------|
| Admin | `admin@example.com` | `password` |
| Resepsionis | `resepsionis@example.com` | `password` |
| Housekeeping | `housekeeping@example.com` | `password` |
| Tamu | `tamu@example.com` | `password` |

> Ganti seluruh akun demo sebelum aplikasi dipakai di lingkungan nyata.

---

## Struktur Branch

| Branch | Fungsi |
|--------|--------|
| `main` | Selalu stabil, siap demo — hanya ketua proyek yang merge |
| `frontend` | Pekerjaan tampilan (Blade, aset publik & panel) |
| `backend` | Pekerjaan server (controller, service, migrasi, route) |

Alur kerja lengkap: [`docs/ALUR-KERJA.md`](docs/ALUR-KERJA.md).

---

## Struktur Direktori Penting

```text
app/
├── Http/Controllers/     # Public/, Customer/, Staff/, Admin/
├── Http/Requests/        # FormRequest validasi
├── Http/Middleware/      # RoleMiddleware
├── Models/
├── Services/             # Availability, Pricing, Booking, Payment, Report
├── Jobs/                 # Queue: voucher, WhatsApp, reminder
└── Console/Commands/     # auto-expire, reminder H-1, daily summary

resources/views/
├── landing/              # Layout publik (tamu)
├── admin/                # Layout panel staf
├── auth/                 # login, register, reset password
└── components/           # x-status-badge, x-room-card, x-modal, dll.

docs/                     # Kontrak route, data, tugas, alur kerja
```

---

## Perintah Berguna

```bash
php artisan migrate:fresh --seed   # reset database + data demo
php artisan route:list             # daftar semua route
php artisan queue:work             # jalankan queue (Backend)
php artisan schedule:work          # jalankan scheduler (Backend)
php artisan optimize:clear         # bersihkan cache
npm run dev                        # aset development
```

---

## Status Proyek

Dalam pengembangan bertahap 6 fase — lihat [`docs/TUGAS.md`](docs/TUGAS.md).

| Fase | Cakupan |
|------|---------|
| 1 | Fondasi: migrasi, auth, role, layout, komponen |
| 2 | Katalog, pricing, availability |
| 3 | Booking & pembayaran |
| 4 | Dasbor tamu |
| 5 | Operasional & housekeeping |
| 6 | Admin, notifikasi, laporan |

---

## Lisensi

Proyek akademik/internal. Kerangka Laravel berlisensi [MIT](https://opensource.org/licenses/MIT).
