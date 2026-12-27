# 08 · Keamanan & QA

> Berlaku untuk semua fase. QA mengacu pada standar template asli (responsif 320–1440, kontras AA, keyboard, reduced motion, console bersih).

## 1. Checklist Keamanan (Wajib)

### CSRF & XSS
- [ ] Semua form POST/PUT/DELETE punya `@csrf`.
- [ ] Semua output pakai `{{ }}`; data customer **tidak pernah** lewat `{!! !!}`.
- [ ] `window.INVITATION` di-render `@json()` (aman `</script>`).
- [ ] `app.js` asli memakai `textContent` (bukan innerHTML) — dipertahankan; perubahan ke app.js hanya fallback guest (dokumen 06 §3).

### SQL & Data
- [ ] 100% Eloquent/Query Builder dengan binding; grep `DB::statement|DB::select` harus nol (atau berbinding).
- [ ] Model `$fillable` eksplisit; tidak ada mass-assignment dari request mentah.
- [ ] JSON `invitations.data` di-merge lewat whitelist key grup (bukan dump request utuh).

### Upload File (FormRequest)
- [ ] Foto: `mimes:jpg,jpeg,png,webp` + `max:2048` (KB) + `dimensions` opsional.
- [ ] Audio: `mimes:mp3` + `max:8192`.
- [ ] Bukti bayar: `mimes:jpg,jpeg,png,pdf` + `max:2048`.
- [ ] Nama file disimpan hash `Str::random(40)`; path tidak pernah dari input user.
- [ ] Kuota ditegakkan server (20 foto, 1 mp3).
- [ ] ZIP tema: `mimes:zip` + `max` (`platform.theme_zip.max_kb`) + kuota hasil ekstrak (MB) & jumlah entri; ekstrak per-entri ke staging — tolak path traversal (`../`, path absolut, `:`), symlink, dotfile, `web.config`; `views/` hanya `*.blade.php` tanpa `@php`/`{!!`/`<?php`/`<?=`; `public/` hanya aset statis (whitelist ekstensi); folder dilindungi tak bisa ditimpa/dihapus; backup + rollback saat update; tema hanya bisa dipasang/dihapus admin (uji 403 customer).

### Otorisasi
- [ ] Middleware `role:admin|customer` pada route group; Policy `InvitationPolicy`/`OrderPolicy` pada objek.
- [ ] Customer tidak pernah bisa mengakses id undangan/order milik orang lain (uji: 403).
- [ ] Halaman draft preview admin-only/owner; signed URL expired → 403.

### Token & Enumeration
- [ ] Token tamu `Str::uuid()`; slug dengan suffix acak; error 404 (bukan 403) untuk resource publik yang tak ada.
- [ ] Reserved slug dilindungi (`katalog`, `admin`, `app`, `preview`, `login`, …).

### Rate Limit & Header
- [ ] Login/register 5/menit; broadcast links 30/menit; upload 20/menit; import CSV 10/menit.
- [ ] Header: `X-Frame-Options: SAMEORIGIN` (kecuali route preview yang boleh di-iframe katalog), `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`.

### Data & Operasi
- [ ] Password bcrypt; kredensial admin dari `.env` (bukan hard-code seeder).
- [ ] Dilarang `migrate:fresh`/`DROP TABLE`/hapus data massal tanpa konfirmasi eksplisit pengguna.
- [ ] Backup DB sebelum migration berat; order & template memakai soft delete.

## 2. Checklist QA Platform (halaman katalog/admin/customer)

- [ ] Responsif 360×640, 390×844, 768×1024, 1440×900 — tanpa overflow horizontal.
- [ ] Semua form: error inline jelas, tetap terisi setelah gagal validasi.
- [ ] Kontras AA (≥4.5:1 teks normal, ≥3:1 teks besar) — termasuk badge & tombol.
- [ ] Keyboard: navigasi penuh, focus terlihat, modal menutup dengan Esc.
- [ ] Screen reader: toast `role=status`, tabel punya header, badge teks (bukan warna saja).
- [ ] Console bersih di semua halaman (uji Chrome DevTools, mobile emulation).
- [ ] Alur end-to-end lolos: register → order → (simulasi) verifikasi admin → editor → upload galeri → publish → link personal → broadcast.

## 3. QA Undangan Ter-publish (mengikuti QA template asli)

Gunakan checklist §8 dokumen 06. Tambah regression setelah tiap perubahan renderer:
- [ ] Data contoh & data kosong (tanpa foto, tanpa amplop, tanpa musik) — tidak error.
- [ ] Nama tamu dengan karakter khusus (`O'Brien`, emoji) aman & tampil benar.
- [ ] `quote` Arab + Artinya tampil RTL/kaligrafi sesuai aslinya.

## 4. Testing Otomatis (PHPUnit — inti saja, diperluas bertahap)

| Test | Skenario |
|---|---|
| `InvitationRenderTest` | published tampil 200; draft/expired 404; token tak dikenal → tanpa guest |
| `GuestImportTest` | CSV valid → hitung benar; CSV kotor → laporan baris; dedupe |
| `OrderFlowTest` | create → kode unik unik; verify → paid + undangan aktif; reject wajib catatan |
| `PolicyTest` | customer A tak bisa akses undangan customer B; admin bisa |
| `SchemaMergeTest` | JSON rusak/kosong → default tema, tanpa exception |

Jalankan: `php artisan test`. Target: fitur inti terlindungi sebelum komersial.

## 5. Deployment & Operasional

- **Dev (sekarang)**: XAMPP di Windows — Apache/MySQL start, `php artisan serve` opsional, DB `khitan_invitation`.
- **Produksi nanti (cPanel shared hosting)**: document root → `public/`, `storage:link`, `APP_ENV=production`, `APP_DEBUG=false`, cache config/route/view, cron scheduler (`schedule:run` per menit) untuk expire order/undangan, HTTPS wajib (secure context untuk clipboard & autoplay).
- **Backup**: dump DB mingguan + sebelum tiap rilis; folder storage disertakan.
- **Monitoring awal**: log Laravel + cek harian dashboard order pending.
