# 05 · Spec Katalog Publik

> Layout `layouts/public`: header sticky (logo, menu: Katalog, Cara Kerja, Portofolio, FAQ; tombol "Masuk/Daftar" atau avatar), footer (brand, menu, kontak WA, kredit). Palet sama dengan admin (emerald + emas). Tailwind + alpine-like vanilla JS minimal.

## 1. Landing Page (`/`)

Urutan section (mobile-first, satu kolom → 2-3 kolom di lg):

1. **Hero**: headline jelas ("Undangan Digital Khitanan yang Berkesan — Tayang dalam 30 Menit"), sub-teks, CTA utama "Lihat Template" → `/katalog`, CTA sekunder "Coba Gratis" → template trial. Latar: foto cover template + gradasi emerald.
2. **Keunggulan** (6 kartu ikon): pilih template sendiri · editor visual tanpa kode · link personal per tamu · broadcast WhatsApp · amplop digital & RSVP · aktif s.d. H+30.
3. **Template Unggulan**: grid 3 kartu (template `is_featured`) + tombol "Lihat Semua".
4. **Cara Kerja — dua jalur**: A) *Kerjakan sendiri*: pilih template → order & bayar → isi copywriting + unggah foto lewat editor → publish & bagikan. B) *Dibantu tim*: isi formulir brief → tim admin menyetelkan (≤1×24 jam kerja) → review → publish.
5. **Portofolio**: kartu undangan `published` bertanda `is_portfolio` (cover, nama acara, pratinjau read-only `noindex`) — bukti sosial ala our-wedding.link.
6. **Testimoni** (kelola lewat settings; fase awal statis).
7. **FAQ** (accordion): cara bayar · berapa lama aktif · bisa dibantu tim? · bisa edit setelah aktif? · bisa naik paket tanpa ganti link? · apakah ada watermark?
8. **CTA penutup** + footer.

SEO: `<title>`, meta description dari `settings`, OG image = thumbnail template unggulan, JSON-LD `Organization` + `WebSite` (fase lanjut).

## 2. Halaman Katalog (`/katalog`)

**Filter bar (sticky di atas grid):**
- Chip kategori: Semua | Khitanan | Aqiqah | … (link `?kategori=slug`, state aktif emas).
- Pencarian nama template (`?q=`, LIKE pada name+description).
- Sort select (`?urut=`): `terbaru` (default) | `populer` (banyak dipesan — dari count orders paid) | `termurah` | `termahal`.

**Grid kartu template (1 kolom mobile / 2 sm / 3 lg / 4 xl):**
- Thumbnail rasio 3:4 (objek-cover), hover: naik + bayangan (desktop).
- Badge di thumbnail: "Trial Gratis" (emas) bila `is_free_trial`; "Promo" bila ada `discount_price`.
- Nama template, kategori kecil di atas nama.
- Harga: harga promo (besar) + harga normal coret bila ada; "Gratis" untuk trial.
- Tombol: **"Lihat Detail"** (primary) — kartu utuh juga klikable (tap target ≥ 44px).

**Behavior:**
- Pagination paginate(12) dengan query string dipertahankan.
- Template `is_active=false` tidak pernah tampil.
- Empty state: "Belum ada template di kategori ini" + chip "Semua".
- Gambar `loading="lazy"` + `width/height` (CLS 0).

## 3. Detail Template (`/template/{slug}`)

Layout 2 kolom (mobile: stack):
- **Kiri**: galeri screenshot (thumbnail utama + 2-3 thumb bila ada) → klik membuka `<dialog>` lightbox; di bawahnya **iframe preview live** (`/preview/{slug}`, lazy load saat scroll mendekat, tombol "Buka Pratinjau Penuh" → tab baru) dengan tinggi 16:9 → 4:5.
- **Kanan (sticky)**: nama, kategori chip, deskripsi, **daftar fitur** (dari `settings_schema.groups[].label` + extras), harga + promo, CTA besar "Buat Undangan Sekarang":
  - belum login → redirect ke `/register?redirect=/app/pesan/{slug}`;
  - login → langsung `/app/pesan/{slug}`.
- Info kecil: "Sekali bayar · aktif s.d. H+30 acara · verifikasi ≤ 1×24 jam · opsi dibantu tim".
- Breadcrumb: Katalog / {Kategori} / {Nama}.
- Meta OG khusus template (og:image = thumbnail, og:title = nama).

## 4. Halaman Preview Live (`/preview/{slug}`)

- Merender undangan **demo** (dari `DemoInvitationSeeder`) dengan tema tersebut — pengunjung melihat produk sesungguhnya.
- `noindex, nofollow`; tanpa layout platform (full screen); banner tipis bisa ditutup: "Ini contoh dengan data palsu — Buat milik Anda →" (link ke detail template).
- Renderer memakai jalur yang sama dengan undangan asli (dokumen 06) — data demo, bukan hard-code.
- View counter demo TIDAK bertambah; view undangan asli bertambah (+1 per GET `/{slug}`, dengan `OncePerHour` throttle ringan per session).

## 5. Aturan Kualitas Bersama (landing/katalog/detail)

- Semua teks di-escape `{{ }}`; URL yang di-generate lewat `route()` helper.
- Gambar selalu `alt` deskriptif; kontras teks minimal AA (uji dengan sampler piksel seperti QA template asli).
- LCP: thumbnail katalog ukuran disarankan 600×800 WebP; hero `<link rel=preload>`.
- Tanpa library JS berat — cukup Tailwind + JS vanilla untuk accordion/iframe lazy.
