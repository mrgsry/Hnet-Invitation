# README Operasional — Hnet Invitation

Panduan kerja harian & rilis untuk pemilik/operasional. Dokumen teknis lengkap ada di `docs/`.

## 1. Menjalankan Aplikasi (Dev — XAMPP Windows)

1. Start **Apache** & **MySQL** dari XAMPP Control Panel.
2. Database: `khitan_invitation` (`127.0.0.1:3306`). Konfigurasi ada di `.env`.
3. Jalankan: `php artisan serve` → buka `http://127.0.0.1:8000`.
4. Login admin: memakai kredensial di `.env` (variable `ADMIN_*`), bukan seeder.

## 2. Menambah Tema Baru (docs/05)

1. Salin folder tema ke `public/templates/{slug}/` (wajib ada `index.blade.php`… sebenarnya tema berupa folder `resources/views/templates/{folder}/index.blade.php` + aset di `public/templates/{folder}/assets/`).
2. Admin → **Template** → tambah: isi `folder_path` persis nama folder tema, slug unik, harga, centang `is_free_trial` bila ingin jadi trial gratis.
3. Isi `settings_schema` (grup `groups` dengan `key/label/type/required`) — dipakai form "Isi Data Dibantu" admin.
4. Klik **Preview** di katalog (`/preview/{slug}`) untuk QA visual sebelum diaktifkan (`is_active`).

**Alternatif tanpa kode — pasang tema dari ZIP (admin):** Admin → **Template** → panel **Pasang Tema dari ZIP** → pilih ZIP berisi `template.json` + `views/index.blade.php` + `public/`. Folder baru otomatis didaftarkan sebagai Template draft (nonaktif) — lengkapi kategori/harga/thumbnail lalu QA via `/preview/{slug}`. Unggah ulang folder sama dengan `version` lebih baru = **update** (backup versi lama di `storage/app/theme-backup/{folder}/`, schema + deskripsi disinkronkan). Kontrak & batas keamanan lengkap: docs/04 §3, docs/06 §7. Panduan langkah demi langkah + starter siap unggah untuk membuat tema baru sendiri: `docs/tema-zip/00-PANDUAN-TEMA-ZIP.md`.

## 3. Operasi Harian

| Kegiatan | Cara |
|---|---|
| Verifikasi pembayaran | Admin → Order (badge jumlah menunggu verifikasi). Cek nominal transfer = harga + kode unik 3 digit, lalu **Verifikasi**. |
| Verifikasi manual transfer unik | Nominal unik hanya dipakai order yang masih `pending`/`waiting_verification` — cocokkan dengan mutasi bank. |
| Pengerjaan dibantu | Admin → Pengerjaan: **Mulai** (brief terkunci) → isi data undangan → **Selesai** → customer diminta review. |
| Pengingat review harian | Otomatis oleh scheduler `works:remind` jam 09:00 (order assisted selesai dibayar >24 jam, undangan masih draft). Tanpa WA otomatis — admin menghubungi manual dari daftar chip "diingatkan". |
| Order kedaluwarsa | Otomatis oleh scheduler `orders:expire` (order `pending` melewati batas waktu → `expired`). |
| Cek log | `storage/logs/laravel.log` — error 500, mail, dll. |

> **Cron produksi (cPanel):** pasang `php /path/artisan schedule:run` tiap menit, atau jalankan manual di dev: `php artisan schedule:work`.

## 4. Backup

- **Mingguan** + **sebelum setiap rilis/migration**:
  ```
  mysqldump -u root -p khitan_invitation > backup_%YYYY-MM-DD%.sql
  ```
- Sertakan folder **`storage/app/public`** (bukti bayar, foto galeri, musik) — database hanya menyimpan path-nya.
- Simpan hasil backup di luar folder proyek (cloud/lokasi lain).

## 5. Rilis ke cPanel Shared Hosting

1. `git pull` / upload kode (tanpa folder `vendor` bila memakai composer di server).
2. `.env` produksi: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain.com`, kredensial DB.
3. `php artisan migrate --force` — **backup dulu** (lihat §4).
4. Document root → **`public/`** (bukan folder proyek).
5. `php artisan storage:link`, lalu cache: `php artisan config:cache && php artisan route:cache && php artisan view:cache`.
6. HTTPS aktif (wajib untuk clipboard & autoplay musik di iOS).
7. Pasang cron `schedule:run` (per menit) — menghidupkan `orders:expire` & `works:remind`.
8. Pasca-rilis: buka 1 halaman katalog + 1 undangan published; pantau log.

## 6. QA Sebelum Rilis (docs/08)

- [ ] `php artisan test` hijau penuh.
- [ ] Alur end-to-end: register → order → upload bukti → verifikasi admin → editor/pengerjaan → publish → buka link personal tamu → broadcast.
- [ ] QA undangan: data contoh & data kosong tidak error; nama tamu dengan `O'Brien`/emoji aman; quote Arab tampil RTL.
- [ ] Responsif 320 px (HP kecil) tanpa overflow horizontal; kontras AA.
- [ ] Console browser bersih di semua halaman utama.

## 7. Hal yang Belum Otomatis (Backlog)

- Pengiriman pesan WA otomatis (broadcast masih menyalin link `wa.me` satu per satu).
- Pembayaran gateway (saat ini transfer manual + verifikasi admin).
