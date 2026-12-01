# Contributing — Reservasi Hotel

> **Sumber kebenaran:** `PRD.md`, `PRD-Frontend.md`, `PRD-Backend.md`
> **Versi:** 1.0
> **Aturan:** jika dokumen ini berbeda dengan PRD, PRD yang menang.

Panduan singkat untuk kontributor. Detail lengkap ada di `docs/ALUR-KERJA.md`.

---

## Sebelum Menulis Kode

1. Baca `docs/00-PANDUAN.md`.
2. Baca `docs/KONTRAK-ROUTING.md` dan `docs/KONTRAK-DATA.md` — **wajib**, karena semua nama route dan kolom diambil dari sana.
3. Cek `docs/TUGAS.md` untuk tahu fase mana yang sedang berjalan dan apa dependensinya.

---

## Branch

| Branch | Fungsi | Siapa |
|--------|--------|-------|
| `main` | Stabil, siap demo | Hanya Ketua yang merge |
| `frontend` | Pekerjaan tampilan | Frontend |
| `backend` | Pekerjaan server | Backend |

```bash
git clone https://github.com/Dwisans/reservasi-hotel.git
cd reservasi-hotel
git checkout frontend     # atau backend
composer install && npm install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
```

---

## Rutinitas Harian

```bash
git checkout backend                     # atau frontend
git pull origin backend
git pull origin main
git merge main                           # selesaikan konflik sebelum menulis kode
```

Selesai satu tugas:

```bash
git add <file-yang-diubah>
git commit -m "feat(rooms): tambah filter rentang harga"
git push origin backend
```

Lalu buka Pull Request ke `main` dan minta review Ketua Proyek.

---

## Format Commit

```
<tipe>(<scope>): <deskripsi huruf kecil tanpa titik>
```

Tipe: `feat`, `fix`, `docs`, `style`, `refactor`, `test`, `chore`, `wip`.

Scope: `landing`, `rooms`, `auth`, `booking`, `payment`, `customer`, `tape-chart`, `walk-in`, `front-desk`, `housekeeping`, `master`, `pricing`, `vouchers`, `users`, `reports`, `db`, `routes`, `docs`, `ci`.

Contoh: `fix(payment): hentikan countdown saat status expired`

---

## Aturan Penting

- **Jangan** commit langsung ke `main`.
- **Jangan** mengubah file milik peran lain (lihat `docs/TUGAS.md` §2).
- **Hanya Backend** yang membuat file migrasi.
- **Jangan** commit `.env`, `vendor/`, `node_modules/`, atau `storage/logs/*`.
- **Jangan** `git push --force` ke branch bersama.
- Setiap perubahan route, kolom, atau enum **wajib** memperbarui dokumen kontrak di commit yang sama.

---

## Sebelum Membuat Pull Request

- [ ] Kode jalan lokal tanpa error
- [ ] Nama route & kolom sesuai kontrak
- [ ] Tidak ada `dd()`, `var_dump()`, `console.log`, atau kode mati
- [ ] Sudah `git merge main` dan tidak ada konflik
- [ ] Deskripsi PR menyebut apa yang diubah, route yang disentuh, dan cara menguji

Template deskripsi PR dan checklist review lengkap: `docs/ALUR-KERJA.md` §6.

---

## Butuh Bantuan

| Masalah | Lihat |
|---------|-------|
| Error setelah pull | `docs/ALUR-KERJA.md` §12 |
| Konflik merge | `docs/ALUR-KERJA.md` §8 |
| Tidak tahu harus mengerjakan apa | `docs/TUGAS.md` §3 |
| Bingung aturan bisnis | `PRD.md` §2.3 |
