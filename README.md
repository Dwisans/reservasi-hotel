# The Manuk — Sistem Reservasi & Manajemen Operasional Hotel

Aplikasi web reservasi hotel terintegrasi untuk **The Manuk** yang menghubungkan pemesanan langsung tamu (*direct booking*) dengan operasional harian Resepsionis, Housekeeping, dan Admin/Manager dalam satu sistem berbasis **Laravel 12**.

---

## Fitur Utama

### 1. Situs Publik & Tamu
- **Beranda & Katalog Kamar:** Pencarian ketersediaan unit real-time berdasarkan tanggal check-in/out, jumlah kamar, kapasitas tamu, rentang harga, dan filter fasilitas, lengkap dengan rincian tarif *weekday*, *weekend*, serta *high season*.
- **Pemilihan Unit Kamar Fisik:** Jumlah unit tiap kategori ditampilkan utuh (`n/4`), dengan kamar terpakai/perbaikan otomatis dinonaktifkan sehingga tidak terjadi *overbooking* (*pessimistic locking* di database).
- **Checkout & Pembayaran Fleksibel:** Pilihan bayar **Lunas** atau **DP 50%**, layanan tambahan (*add-on*), kode voucher/promo, serta pembayaran online melalui **Midtrans Snap** (popup langsung di halaman).
- **Dasbor Tamu (`/my/bookings`):**
  - Timeline status reservasi dan unduh **Invoice PDF**.
  - **Ganti Jadwal (Reschedule):** Maksimal 1x paling lambat H-3 sebelum check-in; otomatis menghitung selisih tarif baru, sisa tagihan, maupun kelebihan bayar.
  - **Pembatalan & Pengajuan Pengembalian Dana (Refund):** Pengajuan pembatalan dengan rekening tujuan refund, maupun pengajuan refund setelah pembatalan selesai / kelebihan bayar reschedule.
  - **Ulasan Tamu:** Pengunjung maupun tamu yang sudah check-out dapat memberikan rating & ulasan.

### 2. Resepsionis (`/receptionist/*`)
- **Front Desk:** Pemisahan tab **Check-in Hari Ini**, **Check-out Tamu Menginap**, dan **Semua Reservasi** (untuk reservasi terkonfirmasi tanggal mendatang), dukungan check-in multi-kamar, pelunasan sisa tagihan DP saat check-in, serta pencatatan biaya tambahan saat check-out.
- **Walk-in Booking:** Pemesanan tamu datang langsung khusus tanggal hari ini dengan validasi unit fisik bebas bentrok.
- **Tape Chart:** Kalender okupansi unit kamar 14 hari ke depan.
- **Transaksi & Sinkronisasi Midtrans:** Riwayat seluruh pembayaran (gateway Midtrans, walk-in, check-in, dan check-out) beserta sinkronisasi otomatis ke Midtrans bila webhook tertunda.
- **Penanganan Pembatalan & Refund:** Konfirmasi persetujuan/penolakan pembatalan dan penyelesaian transfer refund beserta nomor referensi.

### 3. Housekeeping (`/housekeeping/rooms`)
- **Papan Status Kamar:** Filter status kamar (`Tersedia`, `Terisi`, `Kotor`, `Dibersihkan`, `Perbaikan`), perpindahan status sesuai alur kerja, serta pelaporan kerusakan (*maintenance*) yang langsung tampil di Front Desk.
- Resepsionis memiliki akses lihat (*read-only*), sedangkan Admin dan Housekeeping dapat mengubah status kamar.

### 4. Admin / Manager (`/dashboard`, `/admin/*`)
- **Dashboard Operasional Padat:** Menampilkan **Kas Bersih Hari Ini** (pembayaran masuk dikurangi refund selesai), Okupansi, Antrean Front Desk, item **Perlu Tindakan**, Status Unit Kamar, serta **Tren Kas Bersih 7 Hari**.
- **Laporan & Analitik (`/admin/reports`):** Filter rentang tanggal & tipe kamar, metrik bisnis **ADR**, **RevPAR**, struktur pendapatan, piutang DP, ringkasan **Pengembalian Dana Selesai & Menunggu Transfer**, kanal Online vs Walk-in, performa tipe kamar, serta ekspor **Excel (`.xlsx`)** dan **PDF**.
- **Master Data & Tarif:** CRUD Kategori Kamar, Unit Kamar, Fasilitas, Layanan Tambahan, Pengaturan Pajak & Tarif Musiman (*High Season*), Voucher Promo, dan Manajemen Pengguna Staf.

---

## Teknologi

| Komponen | Teknologi |
|---|---|
| Backend | Laravel 12 (PHP 8.2+) |
| Database | MySQL / MariaDB (InnoDB) |
| Frontend | Laravel Blade, Bootstrap 5, ApexCharts, SweetAlert2 |
| Payment Gateway | Midtrans Snap (Webhook, Status API & Snap Inquiry Fallback) |
| Ekspor Laporan | `barryvdh/laravel-dompdf`, `maatwebsite/excel` |

---

## Cara Instalasi & Menjalankan

### Prasyarat
- PHP 8.2+
- Composer 2
- MySQL / MariaDB
- Git

### Langkah Instalasi

1. **Clone repository & masuk ke direktori proyek**
   ```bash
   git clone https://github.com/Dwisans/reservasi-hotel.git
   cd reservasi-hotel
   ```

2. **Install dependensi PHP**
   ```bash
   composer install
   ```

3. **Konfigurasi file `.env`**
   ```bash
   copy .env.example .env
   php artisan key:generate
   ```
   Sesuaikan konfigurasi database dan kredensial Midtrans di `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=db_hotel
   DB_USERNAME=root
   DB_PASSWORD=

   MIDTRANS_SERVER_KEY=isi_server_key_anda
   MIDTRANS_CLIENT_KEY=isi_client_key_anda
   MIDTRANS_IS_PRODUCTION=false
   MIDTRANS_NOTIFICATION_URL=
   ```

4. **Siapkan Database (pilih salah satu cara):**
   - **Cara A — Import file SQL siap pakai (`database/db_hotel.sql`):**
     Buat database `db_hotel` di MySQL/phpMyAdmin, lalu import `database/db_hotel.sql`. File ini sudah berisi struktur tabel lengkap dan master data bersih (tanpa transaksi dummy; seluruh 16 unit kamar berstatus `available`).
   - **Cara B — Migrasi & Seeder Laravel:**
     ```bash
     php artisan migrate --seed
     ```

5. **Tautkan storage & jalankan server**
   ```bash
   php artisan storage:link
   php artisan serve
   ```
   Akses aplikasi melalui browser di **`http://127.0.0.1:8000`**.

---

## Akun Demo Default

Semua akun demo memakai password: `password`

| Role | Email | Akses Utama |
|---|---|---|
| Admin / Manager | `admin@hotel.test` | Dashboard, Master Data, Tarif/Voucher, Pengguna, Laporan, Operasional |
| Resepsionis | `resepsionis@hotel.test` | Front Desk, Tape Chart, Walk-in, Transaksi, Pembatalan & Refund |
| Housekeeping | `housekeeping@hotel.test` | Papan Status Kamar & Pelaporan Kerusakan |
| Tamu | `tamu@hotel.test` | Katalog, Checkout, Pembayaran, Reschedule, Pembatalan, Refund |

> Segera ubah password akun di atas sebelum digunakan pada server produksi.

---

## Konfigurasi Midtrans

1. Dapatkan **Server Key** dan **Client Key** dari Midtrans Dashboard (Sandbox untuk uji coba atau Production untuk rilis) lalu isi ke `.env`.
2. **Payment Notification URL (Webhook):**
   - Di server publik HTTPS, arahkan Notification URL pada Midtrans Dashboard atau isi `MIDTRANS_NOTIFICATION_URL` di `.env` ke endpoint:
     ```text
     https://<domain-anda>/api/payments/webhook
     ```
   - Bila server key penandatangan notifikasi berbeda dari server key utama, tambahkan `MIDTRANS_SIGNATURE_KEY` di `.env`.
3. **Verifikasi Otomatis Tanpa Webhook:**
   - Pada lingkungan lokal tanpa URL webhook publik (`MIDTRANS_NOTIFICATION_URL=` dikosongkan), status transaksi tetap diverifikasi otomatis melalui **Midtrans Status API** (serta fallback **Snap API** bila Core API dibatasi) saat tamu membuka halaman pembayaran/sukses atau detail reservasi, maupun melalui tombol **Cek Status** di menu **Transaksi** Resepsionis.

---

## Pengujian Otomatis

Jalankan seluruh rangkaian test Laravel/PHPUnit:
```bash
php vendor/phpunit/phpunit/phpunit
```

## Scheduler Produksi (Opsional)

Di server produksi, jadwalkan cron Laravel setiap menit untuk menjalankan pengecekan status & kedaluwarsa otomatis (`booking:auto-expire`), agregasi ringkasan harian (`report:daily-summary`), serta reset status kamar harian (`housekeeping:daily-reset`):
```bash
* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```
