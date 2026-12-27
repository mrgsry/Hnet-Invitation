# 00 · Visi & Model Bisnis Produk

> Status: Disetujui · Model: **SaaS dua jalur — Self-Service & Dibantu Admin** · Pembaruan terakhir: 2026-12-27 (revisi referensi our-wedding.link)

## 1. Ringkasan Eksekutif

HnetInvitation adalah platform SaaS pembuatan **undangan digital acara keluarga** (khitanan, aqiqah, pernikahan, ulang tahun). Pelanggan memilih template dari katalog, lalu memilih salah satu dari dua jalur: mengisi data acara sendiri lewat **editor visual** (self-service), atau mengisi **formulir brief** dan menyerahkan penyetingan kepada **tim admin** (dibantu admin). Hasilnya sama: undangan tayang dengan **tautan personal per tamu** via WhatsApp.

- **Produk inti saat ini**: template `khitan-classic` — sudah lolos QA menyeluruh (cover lock animasi amplop, galeri slideshow + lightbox, amplop digital, countdown zona waktu WIB, musik latar, navigasi section, kontras AA, responsif 320–1440px).
- **Model pendapatan**: bayar per undangan (one-time payment), bukan langganan.
- **Dua jalur layanan (two-track)**: customer mengisi sendiri via editor **ATAU** mengisi formulir brief lalu **tim admin yang menyetel undangannya** — fleksibilitas yang menjadi standar pasar (referensi: our-wedding.link).
- **Peta pengembangan**: mulai dari niche khitanan → aqiqah → pernikahan → ulang tahun (cukup menambah tema baru, platform tidak berubah).

## 2. Masalah → Solusi

| Masalah pelanggan | Solusi platform |
|---|---|
| Jasa desain undangan digital mahal & lambat | Template siap pakai, aktif dalam hitungan menit setelah verifikasi |
| Mengedit file `config.js` tidak mungkin bagi orang awam | Editor form visual per bagian — tanpa menyentuh kode |
| Membuat & menyebarkan link per tamu melelahkan | Import daftar tamu → link personal otomatis → broadcast WhatsApp |
| Tidak bisa menilai kualitas sebelum bayar | Katalog dengan **preview live** tiap template |
| Undangan generik tanpa nama tamu | Cover undangan menyapa nama tamu dari link personal |

## 3. Persona

### 3.1 Pembeli (Customer)
Orang tua / kakak / paman-tante dari anak yang akan dikhitan. Usia 25–45, melek HP, terbiasa transfer m-banking. Tidak paham kode. Kebutuhan: cepat, murah, hasil terlihat mewah, bisa pratinjau sebelum tayang.

### 3.2 Admin (Pemilik Platform)
Anda. Kebutuhan: verifikasi pembayaran sekali sehari, menambah tema baru tanpa menyentuh platform, melihat pendapatan & undangan aktif dari satu dashboard.

### 3.3 Tamu (End User)
Penerima undangan. Membuka link dari WhatsApp di HP, memutar musik, melihat galeri, menekan tombol RSVP (WhatsApp). Tidak perlu akun. Kualitas pengalaman tamu = kualitas reputasi platform.

## 4. Customer Journey

### 4a. Dua Jalur Order

```text
JALUR A — KERJAKAN SENDIRI (self, default)
Pilih template → Order → Bayar → verifikasi admin
→ Isi editor sendiri (copywriting, foto, musik, fitur) → Publish

JALUR B — DIBANTU ADMIN (assisted)
Pilih template → Order (pilih "Dibantu Tim") → Isi Formulir Brief
→ Bayar → verifikasi admin → tim menyetel undangan dari brief (≤1×24 jam kerja)
→ Customer review pratinjau → Publish (revisi kecil tetap bisa via editor)
```

### 4b. Alur Detail (jalur kerjakan sendiri)

```
┌─ TAMU TIDAK PERLU AKUN ─────────────────────────────────────────────┐
│ 1. Buka landing / katalog          (publik)                         │
│ 2. Lihat detail template + preview live (iframe undangan contoh)    │
│ 3. Klik "Buat Undangan Sekarang" → register / login                 │
│ 4. Isi form order → dapat instruksi transfer + KODE UNIK nominal    │
│ 5. Transfer → upload bukti pembayaran                               │
│ 6. Admin verifikasi (≤ 1×24 jam) → undangan berstatus DRAFT         │
│ 7. Isi editor: data anak, orang tua, acara, doa, fitur on/off,      │
│    amplop, galeri (upload foto), musik, RSVP & penutup              │
│ 8. Pratinjau draft (signed URL) → koreksi → PUBLISH                 │
│ 9. Kelola tamu: import CSV → generate link personal (uuid)          │
│    → broadcast WA (placeholder {nama},{anak},{link},…)              │
│ 10. Bagikan /{slug}?t={token} — tamu disapa namanya                 │
└──────────────────────────────────────────────────────────────────────┘
```

## 5. Harga & Paket

| Paket | Harga | Ketentuan |
|---|---|---|
| **Trial** | Rp 0 | 1 template trial, watermark kredit platform, aktif 14 hari, maksimal 10 tamu |
| **Reguler** | Rp 99.000 | Semua template reguler, aktif s.d. H+30 hari acara, tanpa kuota tamu |
| **Premium** | Rp 149.000 | Semua fitur + prioritas verifikasi + kredit footer opsional |

- Harga per template dapat di-override admin lewat `discount_price` (tampil sebagai harga coret).
- **Pembayaran**: transfer manual (rekening diatur admin) + upload bukti → verifikasi admin. Kode unik 3 digit pada nominal memudahkan pencocokan mutasi.
- **Layanan "Dibantu Tim"**: gratis untuk paket Premium; add-on Rp 50.000 untuk Reguler — biaya diatur via settings `service.assisted_fee` (bisa diset Rp 0). Estimasi pengerjaan ≤ 1×24 jam kerja; revisi kecil setelah publish tetap lewat editor sendiri.
- **Fase lanjutan** (bukan sekarang): payment gateway (Midtrans/Xendit), paket bundling, program reseller, domain custom per pelanggan.

## 6. Aturan Produk Penting (keputusan bisnis yang memengaruhi teknis)

1. **1 order = 1 undangan = 1 template.** Beli template lain = order baru.
2. Undangan punya masa aktif (`expires_at`): lewat H+30 otomatis berstatus `expired` — data tidak dihapus, pelanggan bisa perpanjang (fase lanjut).
3. Slug undangan unik + suffix acak — tidak bisa ditebak (enumeration-safe).
4. **Kredit platform di footer template** (`© {Nama Brand} — dibuat dengan …`) adalah mesin marketing organik: setiap undangan ter-publish mempromosikan platform. Premium boleh menyembunyikan.
5. Template trial menandai `is_free_trial` — bisa dipesan tanpa pembayaran, langsung draft.
6. Template yang dinonaktifkan admin tidak mengganggu undangan lama yang sudah aktif (grandfathered).

## 7. Metrik Sukses

| Metrik | Target |
|---|---|
| Konversi kunjungan katalog → order | ≥ 3% |
| Konversi order dibayar → undangan ter-publish | ≥ 80% |
| Waktu verifikasi pembayaran | ≤ 24 jam |
| Rata-rata waktu isi editor sampai publish | ≤ 30 menit |
| Traffic organik dari kredit footer undangan aktif | tumbuh bulanan |

## 8. Rencana Pengembangan Ringkas

| Tahap | Isi |
|---|---|
| Fase 0–1 | Setup Laravel 12 + Tailwind + skema database + auth |
| Fase 2 | Port template statis → Blade dinamis + link personal tamu |
| Fase 3 | Katalog publik + landing page + preview live |
| Fase 4 | Admin dashboard lengkap |
| Fase 5 | Area customer (editor, galeri, tamu, broadcast) |
| Fase 6 | Order, verifikasi pembayaran, & pengerjaan "dibantu admin" |
| Fase 7 | Security audit + QA menyeluruh → siap komersial |
| Lanjutan | Payment gateway, tema baru (aqiqah/pernikahan), domain custom, program reseller |

Detail tugas per fase: lihat [09-ROADMAP-FASE.md](09-ROADMAP-FASE.md).
