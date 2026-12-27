# 10 · Rencana Pekerjaan & Klasifikasi Kasus

> Pendamping [09-ROADMAP-FASE.md](09-ROADMAP-FASE.md): memecah 8 fase menjadi **50 work package (WP)** lalu mengklasifikasikannya dari **kasus rendah ke tinggi** — kompleksitas, risiko, dan prioritas — agar jelas apa yang dikerjakan duluan, apa yang paling berat, dan apa yang tak boleh ditunda. Rekap estimasi §5 = **±72,5 jam** (di dalam rentang roadmap 60–85 jam).
> DoD per fase tetap mengikuti dokumen 09. Aturan keselamatan tetap berlaku: tanpa perintah destruktif tanpa konfirmasi; backup DB sebelum migration berat.

## 1. Rubrik Klasifikasi

### 1a. Kompleksitas — seberapa sulit dibangun
| Level | Ciri | Contoh di proyek ini | Jam tipikal |
|---|---|---|---|
| **R** — Rendah | CRUD standar, halaman statis, pola sudah jadi, tanpa uang/data sensitif | CRUD kategori, halaman preview, backup file | ≤ 1,5 j |
| **S** — Sedang | Integrasi antar modul, upload + validasi khusus, state lintas tabel | Import CSV, upload galeri, settings + cache | 1–2,5 j |
| **T** — Tinggi | Inti produk, alur uang, merge JSON, kompatibilitas file asli QA-tested — wajib QA mendalam | Template engine, editor multi-tab, order & verifikasi | ≥ 2,5 j |

### 1b. Risiko — seberapa mahal bila salah
| Level | Dampak bila gagal | Contoh |
|---|---|---|
| **R** | Gangguan kecil, cepat diperbaiki | Empty state, urutan kolom |
| **S** | Fitur rusak / data tak konsisten | Upload galeri, import CSV |
| **T** | Uang hilang, data tamu bocor, produk inti rusak, lubang keamanan | Kode unik transfer, verifikasi bayar, token tamu, merge JSON undangan |

### 1c. Prioritas — seberapa tak boleh ditunda
| Level | Arti |
|---|---|
| **P0** | Blokir jalur utama bisnis: daftar → order → bayar → editor → publish → bagikan |
| **P1** | Penting untuk komersial penuh (katalog menarik, broadcast, antrean assisted) |
| **P2** | Peningkatan kenyamanan/operasional; boleh menyusul setelah rilis |

## 2. Matriks Work Package (per fase, dari kasus rendah ke tinggi)

Kolom: **Kpl** = kompleksitas · **Risk** = risiko · **Prio** = prioritas · **Est** = estimasi jam · **Depends** = ID prasyarat.

### Fase 0 — Fondasi (total 4 j)
| ID | Work Package | Kpl | Risk | Prio | Est | Depends |
|---|---|---|---|---|---|---|
| WP-0.1 | Backup file statis ke `template-source/khitan-classic/` (index.html, css/, js/, data/) | R | R | P0 | 0,5 | — |
| WP-0.2 | Scaffold Laravel 12 ke root tanpa menimpa `.git`/`docs` (create-project → pindah isi → hapus tmp) | S | R | P0 | 1 | 0.1 |
| WP-0.3 | `.env` + `key:generate` + DB `khitan_invitation` utf8mb4 | R | **T** | P0 | 0,5 | 0.2 |
| WP-0.4 | Breeze (blade) + Tailwind v4 (`@tailwindcss/vite`) + `npm install` | S | S | P0 | 1,5 | 0.2 |
| WP-0.5 | `storage:link` + verifikasi `artisan serve` & `npm run dev` | R | R | P0 | 0,5 | 0.4 |

### Fase 1 — Skema & Auth (total 8 j)
| ID | Work Package | Kpl | Risk | Prio | Est | Depends |
|---|---|---|---|---|---|---|
| WP-1.1 | Migration 9 tabel + kolom users (urutan FK dokumen 02 §10) | S | **T** | P0 | 1,5 | F0 |
| WP-1.2 | Model + relasi + `$fillable` + cast JSON | S | S | P0 | 1,5 | 1.1 |
| WP-1.3 | Seeder: Admin, Category, KhitanClassic (+`settings_schema`), DemoInvitation, Setting | S | S | P0 | 1,5 | 1.2 |
| WP-1.4 | Middleware `EnsureRole` + daftar reserved slug (config) | R | S | P0 | 0,5 | 1.2 |
| WP-1.5 | Kustomisasi Breeze: registrasi + WA, redirect per role | S | R | P0 | 1 | 1.4 |
| WP-1.6 | Layout kosong 3 area + komponen form dasar — terapkan design system dokumen 11 | S | R | P1 | 1,5 | 0.4 |
| WP-1.7 | Scheduler `orders:expire`, `invitations:expire` | R | S | P2 | 0,5 | 1.2 |

### Fase 2 — Template Engine (total 10 j) ⭐
| ID | Work Package | Kpl | Risk | Prio | Est | Depends |
|---|---|---|---|---|---|---|
| WP-2.1 | Port `index.html` → Blade (loop section, inject `window.INVITATION`) | **T** | **T** | P0 | 4 | 1.3 |
| WP-2.2 | Salin `style.css`, `app.js`, aset ke `public/templates/khitan-classic/` + config default tema | R | R | P0 | 1 | 0.5 |
| WP-2.3 | `InvitationRenderer`: buildConfig, merge defaults, guest, galeri dari tabel, meta OG | **T** | **T** | P0 | 2,5 | 2.1 |
| WP-2.4 | Route publik `/{slug}`, `/{slug}/t/{token}`, `/preview/{slug}` + fallback 404 ramah | S | S | P0 | 1 | 2.3 |
| WP-2.5 | QA checklist dokumen 06 §8 + patch `app.js` ≤1 baris (fallback nama tamu) | S | **T** | P0 | 1,5 | 2.4 |

### Fase 3 — Katalog Publik (total 7 j)
| ID | Work Package | Kpl | Risk | Prio | Est | Depends |
|---|---|---|---|---|---|---|
| WP-3.1 | Landing: hero, unggulan, cara kerja 2 jalur, portofolio, testimoni, FAQ, CTA | S | R | P1 | 2,5 | 1.6 |
| WP-3.2 | Katalog + filter kategori/sort/search + pagination | S | R | P1 | 1,5 | 3.1 |
| WP-3.3 | Detail template + iframe preview lazy + CTA order | S | R | P1 | 1,5 | 3.2 |
| WP-3.4 | Halaman preview live + banner + `noindex` | R | R | P1 | 0,5 | 2.4 |
| WP-3.5 | SEO/OG meta + empty states + lazy image | R | R | P2 | 1 | 3.1 |

### Fase 4 — Admin (total 12 j)
| ID | Work Package | Kpl | Risk | Prio | Est | Depends |
|---|---|---|---|---|---|---|
| WP-4.1 | Dashboard statistik + kartu pengerjaan aktif + grafik CSS | S | R | P2 | 1 | 1.6 |
| WP-4.2 | CRUD kategori | R | R | P2 | 1 | 1.1 |
| WP-4.3 | CRUD template + upload thumbnail (FormRequest) | S | S | P1 | 2 | 4.2 |
| WP-4.4 | Editor `settings_schema` (validasi JSON + uji render) | S | S | P1 | 2 | 4.3 |
| WP-4.5 | Manajemen undangan (index/show) + force publish/unpublish | S | S | P1 | 1,5 | 2.3 |
| WP-4.6 | Editor data undangan versi admin (reuse editor customer) | S | S | P2 | 1 | 5.2 |
| WP-4.7 | Halaman verifikasi & tolak order (dipakai Fase 6) | S | S | P1 | 1,5 | 4.1 |
| WP-4.8 | Daftar customer + blokir/buka | R | R | P2 | 0,5 | 1.1 |
| WP-4.9 | Settings per grup + image upload + flush cache | S | R | P1 | 1,5 | 4.1 |

### Fase 5 — Area Customer (total 16 j)
| ID | Work Package | Kpl | Risk | Prio | Est | Depends |
|---|---|---|---|---|---|---|
| WP-5.1 | Dashboard customer: kartu undangan, progres, chip mode, badge pekerjaan | S | R | P1 | 1,5 | 1.6 |
| WP-5.2 | Editor multi-tab dari `settings_schema` (merge JSON, `dayLabel` auto, normalisasi WA, repeatable) | **T** | **T** | P0 | 5 | 1.3 |
| WP-5.3 | Galeri & latar: upload multi, kuota 20, urutkan, hapus, pilih 2 latar | S | S | P0 | 2 | 5.2 |
| WP-5.4 | Musik: upload mp3 + pratinjau putar/berhenti | S | R | P1 | 1 | 5.2 |
| WP-5.5 | Publish (checklist, `expires_at`) + unpublish | S | **T** | P0 | 1,5 | 5.2 |
| WP-5.6 | Tamu: manual + import CSV `fgetcsv` + ekspor + reset token | S | S | P1 | 2,5 | 5.1 |
| WP-5.7 | Broadcast WA: preset, placeholder, link `wa.me`, kirim berurutan, tandai terkirim | **T** | S | P1 | 2 | 5.6 |
| WP-5.8 | Pratinjau draft + signed URL keluarga | R | R | P1 | 0,5 | 5.2 |

### Fase 6 — Order, Pembayaran & Assisted (total 10 j)
| ID | Work Package | Kpl | Risk | Prio | Est | Depends |
|---|---|---|---|---|---|---|
| WP-6.1 | Form order + pilihan mode + `OrderService` (invoice, kode unik unik, expirasi 24j) | **T** | **T** | P0 | 2,5 | 4.7 |
| WP-6.2 | Formulir brief assisted (simpan bertahap, kunci saat `in_progress`) | S | S | P1 | 1,5 | 6.1 |
| WP-6.3 | Upload bukti transfer (MIME/ukuran) + timeline status | S | S | P0 | 1 | 6.1 |
| WP-6.4 | Verifikasi (aktivasi undangan) & tolak (wajib catatan) + audit `verified_by` | S | **T** | P0 | 1,5 | 6.3 |
| WP-6.5 | Antrean pengerjaan `/admin/pengerjaan` (index, show, mulai, selesai) | S | S | P1 | 2 | 6.4 |
| WP-6.6 | Banner review customer + scheduler `works:remind` | S | R | P1 | 1,5 | 6.5 |

### Fase 7 — Hardening & Rilis (total 5,5 j)
| ID | Work Package | Kpl | Risk | Prio | Est | Depends |
|---|---|---|---|---|---|---|
| WP-7.1 | Audit keamanan penuh dokumen 08 (CSRF, XSS, MIME, otorisasi, enumerasi) | S | **T** | P0 | 2 | semua |
| WP-7.2 | Test PHPUnit inti (renderer, OrderService, GuestService, Policy) | S | S | P1 | 1,5 | 6.4 |
| WP-7.3 | Uji end-to-end HP asli + layar 320px + kontras AA | S | S | P1 | 1 | 7.1 |
| WP-7.4 | Bersihkan N+1, cache settings, kode debug | R | R | P2 | 0,5 | 7.1 |
| WP-7.5 | README operasional (tambah tema, verifikasi harian, backup) | R | R | P2 | 0,5 | 7.4 |

## 3. Gelombang Eksekusi & Karakter Kasus

Urutan mengikuti roadmap (satu fase = satu gelombang) — tingkat kesulitan menaik secara alami:

| Gelombang | Isi | Item | Jam | Karakter kasus |
|---|---|---|---|---|
| G1 | Fase 0 + Fase 1 | 12 | 12 | Semua R/S — momentum cepat, fondasi aman |
| G2 | Fase 2 (template engine) | 5 | 10 | Masuk area **T** — kerjakan lambat, QA ketat |
| G3 | Fase 3 (katalog) | 5 | 7 | S dominan, risiko rendah |
| G4 | Fase 4 (admin) | 9 | 12 | S dominan; WP-4.6 menunggu WP-5.2 selesai |
| G5 | Fase 5 (area customer) | 8 | 16 | Volume tertinggi + 2 WP **T** |
| G6 | Fase 6 (order & assisted) | 6 | 10 | Alur uang — T/S dengan risiko tinggi |
| G7 | Fase 7 (hardening) | 5 | 5,5 | Audit & QA — jangan dilewati meski waktu mepet |

**Jalur MVP (bila waktu terbatas):** kerjakan semua **P0** saja = **22 WP, ±35,5 jam** — sudah cukup untuk siklus penuh daftar → order → bayar → editor → publish → bagikan + audit keamanan. P1/P2 menyusul setelah rilis.

## 4. Klasifikasi Test Case (Rendah → Tinggi)

Detail langkah ada di dokumen 08; ini urutan prioritas eksekusinya:

| Prioritas | Test case | Alasan |
|---|---|---|
| **Rendah** | Halaman publik & katalog tampil, pagination, empty state, toggle fitur editor tersimpan | Gagal = gangguan kecil |
| **Sedang** | CRUD admin · upload galeri (MIME, ukuran, kuota 20, urutkan, hapus file) · import CSV (duplikat/baris rusak → laporan per baris) + ekspor · broadcast (placeholder terisi benar, rate limit) · settings → cache flush | Gagal = fitur rusak / data tak konsisten |
| **Tinggi** | Alur uang: kode unik unik antar order pending, verifikasi → aktivasi, tolak wajib catatan, expirasi 24j · render undangan identik QA dokumen 06 §8 (semua fitur on/off) · keamanan tamu: token tak tertebak, draft/expired → 404 · XSS di semua field teks · otorisasi policy/guard · assisted end-to-end (brief → kunci → mulai → selesai → review → publish → `completed`) | Uang, kebocoran data, produk inti — wajib lolos sebelum rilis |

## 5. Rekap Distribusi

| Kompleksitas | Jumlah WP | Jam | Proporsi jam |
|---|---|---|---|
| R — Rendah | 13 | 7 | ±10% |
| S — Sedang | 32 | 49,5 | ±68% |
| T — Tinggi | 5 | 16 | ±22% |
| **Total** | **50** | **72,5** | 100% |

Insight:
- **5 WP paling berat** (WP-2.1, 2.3, 5.2, 5.7, 6.1) menyerap ±22% jam total — jangan disentuh sebelum G1 tuntas.
- **68% pekerjaan adalah kasus sedang** yang bisa dikerjakan beruntun — pas untuk batch harian 2–3 jam.
- **10 WP berisiko tinggi** (tanda **T** di kolom Risk): WP-0.3, 1.1, 2.1, 2.3, 2.5, 5.2, 5.5, 6.1, 6.4, 7.1 — masing-masing wajib double-check + test case prioritas Tinggi di §4.
- Prioritas: **22 P0 (35,5j) · 20 P1 (31j) · 8 P2 (6j)**.