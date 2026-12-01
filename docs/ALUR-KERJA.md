# Alur Kerja Tim (Git & Kolaborasi)

> **Sumber kebenaran:** `PRD.md`, `PRD-Frontend.md`, `PRD-Backend.md`
> **Versi:** 1.0 · **Berlaku untuk branch:** `main`, `frontend`, `backend`
> **Aturan:** jika dokumen ini berbeda dengan PRD, PRD yang menang. Bagian tanpa rujukan PRD ditandai `[BARU]` beserta alasannya.

Dokumen ini mengatur cara 3 orang bekerja pada satu repositori tanpa saling menimpa pekerjaan.

---

## 0. Ringkasan Alur

```text
feature branch  --PR-->  branch frontend/backend  --PR-->  main  --demo-->
   (opsional)                (kerja harian)              (selalu stabil)
```

| Branch | Fungsi | Siapa boleh push | Status |
|--------|--------|------------------|--------|
| `main` | Selalu stabil, siap demo | **Hanya Ketua** (lewat merge PR) | Protected |
| `frontend` | Integrasi pekerjaan tampilan | Frontend + Ketua | Aktif |
| `backend` | Integrasi pekerjaan server | Backend + Ketua | Aktif |

Sumber struktur branch: keputusan ketua proyek (branch `frontend` dan `backend` sudah dibuat).

---

## 1. Setup Awal (sekali saja, untuk setiap anggota)

### 1.1 Yang perlu terpasang

| Perangkat | Versi minimum | Catatan |
|-----------|---------------|---------|
| PHP | 8.2 | `composer.json` mensyaratkan `^8.2` |
| Composer | 2.x | |
| Node.js + npm | 18+ | Untuk `npm run dev` |
| MySQL / MariaDB | 8 / 10.4 | XAMPP sudah menyediakan |
| Git | 2.30+ | |

### 1.2 Langkah clone

```bash
git clone https://github.com/Dwisans/reservasi-hotel.git
cd reservasi-hotel

# pilih branch sesuai peran
git checkout frontend     # untuk Frontend
git checkout backend      # untuk Backend

composer install
copy .env.example .env            # Windows
# Linux/macOS: cp .env.example .env
php artisan key:generate

# buat database baru di phpMyAdmin, contoh: reservasi_hotel_frontend / reservasi_hotel_backend
# lalu sesuaikan DB_DATABASE di .env

php artisan migrate --seed
php artisan storage:link
npm install
```

### 1.3 Database terpisah per orang

Frontend dan Backend **wajib** memakai database lokal masing-masing, jangan berbagi satu MySQL bersama. Alasannya: `migrate:fresh` di satu komputer akan menghapus data di komputer lain.

| Anggota | Nama database lokal |
|---------|---------------------|
| Ketua | `reservasi_hotel_main` |
| Frontend | `reservasi_hotel_fe` |
| Backend | `reservasi_hotel_be` |

### 1.4 Identitas Git

```bash
git config user.name "Nama Anda"
git config user.email "email@anda.com"
```

---

## 2. Rutinitas Harian

### 2.1 Saat mulai bekerja

```bash
git checkout frontend          # atau backend
git pull origin frontend       # ambil pekerjaan rekan di branch yang sama
git pull origin main           # ambil update dari ketua
git merge main                 # masukkan update main ke branch kerja
```

Jika `git merge main` memunculkan konflik, selesaikan **sebelum** menulis kode baru (§8).

### 2.2 Saat selesai satu tugas

```bash
git status                     # pastikan hanya file milik Anda yang berubah
git add resources/views/landing/rooms/index.blade.php
git commit -m "feat(rooms): tampilkan filter harga dan state kosong"
git push origin frontend
```

### 2.3 Akhir hari

- Push semua pekerjaan yang sudah bisa dijalankan (tidak harus sempurna).
- Jangan biarkan kode setengah jadi menumpuk berhari-hari di lokal — risiko konflik besar.
- Jika belum selesai, buat commit `wip(...)` dan tandai di PR bahwa **belum siap di-merge**.

---

## 3. Strategi Branch

### 3.1 Default: kerja langsung di `frontend` / `backend`

Untuk tim 3 orang, cukup dua branch integrasi. Ini paling sederhana dan paling kecil risikonya.

### 3.2 Kapan membuat feature branch

Buat feature branch **hanya** jika satu tugas berisiko besar atau butuh lebih dari 2 hari:

```bash
git checkout backend
git checkout -b feat/be-pricing-service
# ... kerja ...
git push origin feat/be-pricing-service
# buka PR ke branch `backend`, bukan ke main
```

### 3.3 Penamaan branch

| Pola | Contoh | Untuk |
|------|--------|-------|
| `feat/fe-{fitur}` | `feat/fe-katalog-kamar` | Fitur Frontend |
| `feat/be-{fitur}` | `feat/be-pricing-service` | Fitur Backend |
| `fix/fe-{masalah}` | `fix/fe-countdown-reset` | Perbaikan Frontend |
| `fix/be-{masalah}` | `fix/be-overbooking` | Perbaikan Backend |
| `docs/{topik}` | `docs/kontrak-routing` | Dokumen (hanya Ketua) |

**Larangan:** branch `main`, `frontend`, `backend` tidak boleh diberi nama lain, dan tidak boleh di-rename.

---

## 4. Kepemilikan File

Tabel lengkap ada di `docs/TUGAS.md` §2. Ringkasnya:

- **Backend:** `app/**`, `routes/**`, `database/**`, `config/**`, `.env.example`
- **Frontend:** `resources/views/**`, `public/landing/**`, `public/admin/**`, `resources/css/**`, `resources/js/**`
- **Ketua:** `main`, `docs/**`, `README.md`, `CONTRIBUTING.md`, merge PR

Jika Anda perlu mengubah file milik peran lain:

1. Jangan edit langsung.
2. Buka issue/chat: jelaskan file, alasan, dan usulan perubahan.
3. Pemilik file mengerjakan atau memberi izin tertulis di PR.

Contoh kasus umum: Frontend butuh variabel baru dari controller → minta Backend mengubah controller + `docs/KONTRAK-DATA.md` §5.

---

## 5. Format Commit

Gunakan **Conventional Commits**:

```
<tipe>(<scope>): <deskripsi singkat, huruf kecil, tanpa titik>
```

| Tipe | Dipakai untuk |
|------|---------------|
| `feat` | Fitur baru |
| `fix` | Perbaikan bug |
| `docs` | Dokumentasi saja |
| `style` | Format/tampilan tanpa mengubah logika |
| `refactor` | Perubahan struktur tanpa mengubah perilaku |
| `test` | Menambah/mengubah test |
| `chore` | Konfigurasi, dependensi, seeder |
| `wip` | Pekerjaan belum selesai (jangan di-merge ke `main`) |

**Scope** mengikuti domain PRD:

| Area | Scope |
|------|-------|
| Publik | `landing`, `rooms`, `home` |
| Autentikasi | `auth` |
| Booking | `booking`, `checkout` |
| Pembayaran | `payment` |
| Dasbor tamu | `customer` |
| Operasional | `tape-chart`, `walk-in`, `front-desk` |
| Housekeeping | `housekeeping` |
| Admin | `master`, `pricing`, `vouchers`, `users`, `reports` |
| Teknis | `db`, `routes`, `docs`, `ci` |

**Contoh benar:**

```
feat(rooms): tambah filter rentang harga pada katalog
fix(payment): hentikan countdown saat status expired
feat(be:booking): cegah overbooking dengan lockForUpdate
docs(routing): tambahkan 9 route hasil keputusan D-04
chore(db): tambah kolom quantity pada booking_details
```

**Contoh salah:** `update`, `fix bug`, `revisi`, `asdf`, `final`, `final2`.

---

## 6. Pull Request

### 6.1 Aturan

| Aturan | Keterangan |
|--------|------------|
| Target PR | `frontend` → `main`, `backend` → `main`, `feat/*` → branch induknya |
| Reviewer | Minimal 1: Ketua Proyek |
| Ukuran | Satu PR = satu fitur/tugas. Hindari PR > 600 baris perubahan |
| Wajib lulus | Kode jalan lokal, tidak ada konflik dengan target |
| Dilarang | Merge sendiri ke `main` |

### 6.2 Template deskripsi PR

```markdown
## Apa yang diubah
- Menambahkan halaman katalog kamar

## Route yang disentuh
- `GET /rooms` (`rooms.index`)

## Kolom / data yang dipakai
- `$roomTypes`, `$filters` (lihat kontrak data §5)

## Cara menguji
1. `php artisan migrate:fresh --seed`
2. Buka `/rooms?check_in_date=2026-12-01&check_out_date=2026-12-03`
3. Harapan: 3 kartu kamar tampil

## Catatan
- State kosong belum ditangani, menyusul di PR berikutnya
```

### 6.3 Checklist review untuk Ketua

- [ ] Nama route dan kolom sesuai `docs/KONTRAK-ROUTING.md` / `docs/KONTRAK-DATA.md`
- [ ] Tidak ada perubahan di luar kepemilikan file (§4)
- [ ] Tidak ada `dd()`, `var_dump()`, `console.log`, atau kode mati
- [ ] Validasi server-side ada untuk input baru
- [ ] Tidak ada kredensial atau `.env` yang ikut ter-commit
- [ ] Migrasi (jika ada) bisa dijalankan dari nol dengan `migrate:fresh`
- [ ] PR menyebut cara menguji dan sudah diuji

---

## 7. Aturan Migrasi & Database

1. **Hanya Backend** yang membuat dan meng-commit file `database/migrations/**`.
2. Frontend cukup menjalankan `php artisan migrate` setelah `git pull`. **Jangan pernah** menjalankan `migrate:fresh` jika ada data yang masih dibutuhkan.
3. Satu migrasi = satu perubahan logis. Jangan menumpuk banyak perubahan di satu file.
4. Migrasi yang sudah di-push ke `main` **tidak boleh diubah**; buat migrasi baru untuk memperbaiki.
5. Seeder harus idempoten atau aman dijalankan ulang (`updateOrCreate`, bukan `insert` mentah).
6. Kolom baru wajib diperbarui di `docs/KONTRAK-DATA.md` pada commit yang sama.

**Perintah aman untuk Frontend:**

```bash
git pull origin main
php artisan migrate
php artisan db:seed --class=RoomTypeSeeder   # hanya jika perlu data contoh
```

---

## 8. Menangani Konflik

### 8.1 Alur standar

```bash
git checkout backend
git pull origin backend
git merge main
# Git melaporkan konflik
git status                                  # lihat file CONFLICTED
# buka file, selesaikan penanda <<<<<<< ======= >>>>>>>
git add <file-yang-sudah-diperbaiki>
git commit -m "chore: resolve konflik merge main ke backend"
git push origin backend
```

### 8.2 Aturan penyelesaian

| Situasi | Tindakan |
|---------|----------|
| Konflik di `routes/web.php` | **Backend** yang menyelesaikan, Frontend tidak boleh menimpa |
| Konflik di `resources/views/**` | **Frontend** yang menyelesaikan |
| Konflik di `docs/**` | Ketua yang menyelesaikan |
| Konflik di `composer.lock` / `package-lock.json` | Jangan edit manual. Jalankan `composer install` / `npm install` lalu commit hasilnya |
| Tidak yakin | **Jangan** pilih "accept incoming" membabi buta. Tanya di grup |

### 8.3 Larangan

- **Jangan** `git push --force` ke `main`, `frontend`, atau `backend`.
- **Jangan** `git merge --abort` setelah konflik setengah diselesaikan tanpa memberi tahu rekan.
- **Jangan** menghapus file orang lain untuk "menyelesaikan konflik".

---

## 9. Sinkronisasi `main` → Branch Kerja

Dilakukan **setiap hari** dan **sebelum membuat PR**:

```bash
# di branch kerja Anda
git pull origin main
git merge main
# selesaikan konflik jika ada
git push origin <branch-anda>
```

**Kenapa merge, bukan rebase?** Karena branch `frontend` dan `backend` dibagi bersama. Rebase akan menulis ulang commit rekan Anda dan memaksa semua orang push paksa.

---

## 10. Alur Rilis ke `main`

1. Backend menyelesaikan fase → push ke `backend` → buka PR ke `main`.
2. Frontend menyelesaikan view fase yang sama → push ke `frontend` → buka PR ke `main`.
3. Ketua me-review keduanya, memastikan gate fase (`docs/TUGAS.md` §3) lulus.
4. Ketua merge PR Backend lebih dulu, lalu Frontend (karena Backend menyediakan data).
5. Ketua menguji `main` dari nol:

```bash
git checkout main
git pull origin main
php artisan migrate:fresh --seed
php artisan serve
```

6. Jika uji gagal, **revert** PR yang bermasalah, jangan menambal di `main` langsung.

---

## 11. Larangan Umum

| Larangan | Alasan |
|----------|--------|
| Commit langsung ke `main` | `main` harus selalu bisa didemokan |
| Commit file `.env` | Berisi kredensial |
| Commit `vendor/`, `node_modules/` | Sudah ada di `.gitignore`, ukuran besar |
| Commit `storage/logs/*.log` | Sampah runtime |
| `git push --force` ke branch bersama | Menghapus pekerjaan rekan |
| Menyebut password, API key, atau token gateway di dokumen | Kebocoran kredensial |
| Menyalin kode dari branch lain tanpa review | Membawa bug yang belum diperbaiki |

---

## 12. Troubleshooting

| Gejala | Penyebab umum | Solusi |
|--------|---------------|--------|
| `Class not found` setelah pull | Autoload belum diperbarui | `composer dump-autoload` |
| Tampilan tidak berubah | Cache view | `php artisan view:clear` lalu `php artisan optimize:clear` |
| `419 Page Expired` | CSRF token tidak terkirim | Pastikan form Blade punya `@csrf`; jangan mengecualikan CSRF selain webhook |
| `SQLSTATE[42S02]` tabel tidak ada | Migrasi belum jalan | `php artisan migrate` |
| `Mixed content` / CSS tidak muncul | `APP_URL` salah atau aset belum di-build | Perbaiki `.env`, jalankan `npm run build` |
| `npm run dev` tidak jalan | `node_modules` belum ada | `npm install` |
| Route 404 padahal ada | Cache route | `php artisan route:clear` |
| Data aneh setelah pull | Skema berubah | `php artisan migrate` (bukan `fresh`) lalu cek seed |

---

## 13. Cheat Sheet

```bash
# harian
git checkout backend && git pull origin backend && git pull origin main && git merge main

# commit & push
git add <file> && git commit -m "feat(scope): deskripsi" && git push origin backend

# cek apa yang berubah
git status && git diff

# sinkronisasi penuh dari nol (hati-hati, menghapus data lokal)
php artisan migrate:fresh --seed

# bersihkan cache
php artisan optimize:clear

# lihat semua route (Backend)
php artisan route:list

# jalankan scheduler lokal (Backend)
php artisan schedule:work

# jalankan queue lokal (Backend)
php artisan queue:work
```
