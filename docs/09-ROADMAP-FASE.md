# 09 · Roadmap Fase (Eksekusi)

> Urutan eksekusi coding. Setiap fase memiliki **Definisi Selesai (DoD)** — jangan lanjut fase berikut sebelum DoD terpenuhi. Estimasi total: ±60–85 jam kerja (termasuk jalur "dibantu admin").
> Aturan keselamatan: tanpa `migrate:fresh`/DROP tanpa konfirmasi; backup DB sebelum tiap migration berat.

## Fase 0 — Fondasi (±3–4 jam)

**Tugas:**
1. Backup file statis ke `template-source/khitan-classic/` (index.html, css/, js/, data/, assets/ ringan — assets berat tetap di tempat asal sampai Fase 2).
2. Buat project Laravel 12: `composer create-project laravel/laravel:^12.0 _laravel-tmp` → pindahkan seluruh isi `_laravel-tmp` ke root → hapus `_laravel-tmp` (folder root sudah berisi .git & docs — jangan tertimpa).
3. `.env` sesuai dokumen 01 §9; `php artisan key:generate`.
4. Buat DB: `CREATE DATABASE khitan_invitation CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;` (phpMyAdmin/CLI).
5. `composer require laravel/breeze --dev` → `php artisan breeze:install blade` → `npm install`.
6. Tailwind v4: `npm install -D tailwindcss @tailwindcss/vite` + set `vite.config.js` + `app.css`.
7. `php artisan storage:link`; `npm run dev` + `php artisan serve` hidup.

**DoD:** halaman welcome + login Breeze tampil dengan Tailwind ter-build; DB terkoneksi.

## Fase 1 — Skema & Auth (±6–8 jam)

**Tugas:**
1. Migration 9 tabel (+ kolom users role/phone/is_active, kolom assisted di orders, tabel `order_briefs`) — urutan dokumen 02 §10.
2. Model + relasi + `$fillable` + cast JSON.
3. Seeder: Admin, Category, KhitanClassicTemplate (dengan settings_schema dokumen 02 §9), DemoInvitation, Setting.
4. Middleware `EnsureRole`; daftar reserved slug di `config/platform.php`.
5. Kustomisasi Breeze: registrasi + field WA, redirect per role, guard halaman.
6. Layout kosong: `layouts/public`, `layouts/customer`, `layouts/admin` + komponen form dasar.
7. Scheduler commands `orders:expire`, `invitations:expire` + registrasi schedule.

**DoD:** `php artisan migrate --seed` bersih; login admin → `/admin` (dashboard kosong), customer → `/app`; policy dasar berlaku.

## Fase 2 — Template Engine (±8–10 jam) ⭐ inti produk

**Tugas:**
1. Port `index.html` → `resources/views/templates/khitan-classic/index.blade.php` (dokumen 06 §3).
2. Salin `css/style.css`, `js/app.js`, aset ke `public/templates/khitan-classic/`.
3. `config/templates/khitan-classic.php` (default dari `data/config.js`).
4. `InvitationRenderer` (buildConfig + merge defaults + guest + og meta).
5. Route publik: `/{slug}`, `/{slug}/t/{token}`, `/preview/{template}`.
6. Seeder demo invitation render sempurna; uji link personal & `?to=`.
7. Patch 1 baris `app.js` bila perlu (fallback nama tamu dari `window.INVITATION.guest`).

**DoD:** QA checklist dokumen 06 §8 lolos 100% — undangan dari database identik dengan versi statis.

## Fase 3 — Katalog Publik (±6–8 jam)

**Tugas:** landing + dua jalur pada section cara kerja + portofolio & testimoni (dokumen 05 §1), katalog + filter/sort/search (§2), detail template + preview iframe + chip "dibantu tim" (§3), preview live (§4), meta SEO/OG, empty states.

**DoD:** navigasi landing→katalog→detail→preview mulus mobile & desktop; LCP wajar; console bersih.

## Fase 4 — Admin Dashboard (±10–12 jam)

**Tugas:** dashboard statistik + kartu pengerjaan aktif (dokumen 04 §1), CRUD kategori, CRUD template + thumbnail + editor settings_schema (§3), manajemen undangan + **editor data undangan untuk admin (reuse editor customer)** + force publish (§4), halaman verifikasi order (§5 — dipakai Fase 6), customer & settings (§6–7).

**DoD:** admin bisa menambah kategori/template, melihat undangan, memverifikasi order simulasi; semua form validasi + konfirmasi destruktif.

## Fase 5 — Area Customer (±12–16 jam)

**Tugas:** dashboard + progres (dokumen 07 §1), editor multi-tab dari settings_schema (§3), galeri & latar + musik (upload, urutkan, kuota), tamu: manual + import CSV `fgetcsv()` + ekspor + reset token (§5), broadcast WA: preset, placeholder, link wa.me, kirim berurutan, tandai terkirim (§5), publish + checklist (§4), pratinjau draft + signed URL (§6).

**DoD:** satu orang awam bisa dari nol sampai undangan ter-publish tanpa bantuan; QA platform dokumen 08 §2 lolos.

## Fase 6 — Order, Pembayaran & Pengerjaan Assisted (±8–10 jam)

**Tugas:** form order + **pilihan mode layanan** + kode unik nominal (dokumen 07 §2), **formulir brief assisted → tabel `order_briefs`** (dokumen 07 §2), instruksi transfer dari settings, upload bukti (FormRequest), timeline status, verifikasi admin mengaktifkan undangan, **antrean pengerjaan `/admin/pengerjaan` + alur review customer (dokumen 04 §5b) + scheduler pengingat review**, tolak dengan catatan, expirasi 24 jam (scheduler dari Fase 1), trial gratis flow.

**DoD:** alur uang end-to-end: order pending → bukti → verify (paid) → undangan aktif; tolak muncul dengan alasan; order kedaluwarsa otomatis; **jalur assisted lengkap**: brief → dikerjakan admin → review customer → publish.

## Fase 7 — Hardening & Rilis (±4–6 jam)

**Tugas:** audit dokumen 08 (semua checkbox), test PHPUnit inti, uji alur end-to-end di HP asli, bersihkan debug, optimasi query (N+1), cache settings, tulis `README` operasional (cara tambah tema, verifikasi harian, backup).

**DoD:** siap komersial — checklist keamanan & QA penuh, 1 customer nyata bisa diproses.

## Setelah Fase 7 (backlog komersial)

1. Payment gateway (Midtrans/Xendit) — hapus verifikasi manual.
2. Tema baru: aqiqah, pernikahan, ulang tahun (tiap tema = folder + schema + QA).
3. QR code undangan + halaman ucapan/RSVP tamu (tabel `rsvp_messages`).
4. Notifikasi WhatsApp admin otomatis saat ada order baru.
5. Perpanjangan undangan expired (upsell) + program reseller.
6. Live chat per pesanan dengan auto-responder + handoff admin — **sudah diimplementasi** (docs/07 §2b, docs/04 §5c); upgrade lanjutan: notifikasi real-time via SSE/Reverb.
7. **Pemasang tema via ZIP di admin** — **sudah diimplementasi** (docs/04 §3, docs/06 §7): pasang/update/hapus tema dengan validasi keamanan penuh + rollback; lanjutan: tanda tangan digital manifest + repositori tema berbayar.
