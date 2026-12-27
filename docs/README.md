# 📚 Dokumentasi Produk — HnetInvitation SaaS

> Model bisnis: **SaaS dua jalur — Self-Service & Dibantu Admin** · Stack: **Laravel 12 · PHP 8.2+ · MySQL (XAMPP) · Tailwind CSS v4**
> Status dokumen: Disetujui — acuan tunggal (single source of truth) implementasi.
> Pembaruan 2026-12-27: menambah jalur **"Dibantu Admin"** (customer isi brief → admin menyetel undangan → customer review) serta section portofolio & testimoni ala our-wedding.link.

## Daftar Dokumen

| # | File | Isi | Kapan dibaca |
|---|---|---|---|
| 00 | [Visi & Model Bisnis](00-VISI-PRODUK.md) | Ringkasan produk, persona, pricing, customer journey, metrik sukses | Sebelum coding apa pun |
| 01 | [Arsitektur Aplikasi](01-ARSITEKTUR.md) | Stack, pola Controller–Service–FormRequest, struktur folder, Vite/Tailwind | Sebelum Fase 0–1 |
| 02 | [Skema Database](02-DATABASE-SCHEMA.md) | 9 tabel, kolom, index, relasi, struktur JSON, edge case, seeder | Fase 1 |
| 03 | [Route Matrix](03-ROUTE-MATRIX.md) | Semua route publik/customer/admin + middleware + nama route | Fase 1–6 |
| 04 | [Spec Admin Dashboard](04-ADMIN-DASHBOARD-SPEC.md) | Seluruh halaman `/admin`: field, validasi, aksi, UX | Fase 4 |
| 05 | [Spec Katalog Publik](05-KATALOG-PUBLIK-SPEC.md) | Landing page, halaman katalog, detail template + preview live | Fase 3 |
| 06 | [Spec Template Engine](06-TEMPLATE-ENGINE-SPEC.md) | Port static→Blade, inject config, link personal, cara menambah tema baru | Fase 2 |
| 07 | [Spec Area Customer](07-AREA-CUSTOMER-SPEC.md) | Dashboard customer, editor undangan, galeri, tamu & broadcast WA, publish | Fase 5 |
| 08 | [Keamanan & QA](08-KEAMANAN-QA.md) | Checklist keamanan (CSRF, upload, token, policy), checklist QA, testing | Semua fase |
| 09 | [Roadmap Fase](09-ROADMAP-FASE.md) | Fase 0–7: tugas, definisi selesai, estimasi, perintah kunci | Eksekusi harian |
| 10 | [Rencana Pekerjaan](10-RENCANA-PEKERJAAN.md) | 50 work package + klasifikasi kompleksitas/risiko/prioritas (rendah→tinggi), gelombang eksekusi, jalur MVP, rekap estimasi | Sebelum mulai tiap gelombang |
| 11 | [Design System](11-DESIGN-SYSTEM.md) | Token warna/tipografi/spasi, komponen UI + state, layout 3 area, aksesibilitas AA | Saat membuat layout & komponen UI |
| 12 | [Panduan Tema ZIP](tema-zip/00-PANDUAN-TEMA-ZIP.md) | Kontrak tema undangan ZIP (manifest, views, public, kuota, pesan error) + starter siap unggah | Saat membuat/mengemas tema baru |

## Urutan Membaca untuk Onboarding Cepat

```
00 (bisnis) → 01 (arsitektur) → 02 (database) → 09 (roadmap)
→ lalu buka 03–08 sesuai fase yang sedang dikerjakan
```

## Prinsip Non-Negotiable

1. Dilarang raw SQL tanpa parameter binding — selalu Eloquent / Query Builder.
2. Semua form mutasi wajib `@csrf`, semua output wajib auto-escape `{{ }}`.
3. Upload wajib divalidasi via FormRequest (MIME + ukuran).
4. Token/link personal memakai `Str::uuid()` — tidak boleh enumerable.
5. Import CSV wajib `fgetcsv()` bawaan PHP — tanpa dependensi berat.
6. Dilarang perintah destruktif (`migrate:fresh`, `DROP TABLE`) tanpa konfirmasi eksplisit pengguna.
7. Template undangan asli (`khitan-classic`) yang sudah lolos QA **tidak dirombak** — hanya di-port ke Blade (lihat dokumen 06).
