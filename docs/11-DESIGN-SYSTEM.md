# 11 · Design System — UI Platform

> Berlaku untuk **halaman platform**: landing, katalog, auth, `/app`, `/admin`. **Tidak berlaku** untuk template undangan (`public/templates/*`) yang memakai CSS asli ter-QA dan tidak boleh diubah (dokumen 06). Implementasi: Blade komponen `x-` + Tailwind CSS v4 dengan token di `@theme`. Palet mengikuti identitas template (dokumen 01 §6): emerald + emas.

## 1. Prinsip Desain

1. **Mobile-first** — dirancang mulai 320px tanpa scroll horizontal, diperluas ke 1440px.
2. **Ramah awam** — label bahasa Indonesia sehari-hari, hint membantu, pesan error menjelaskan cara memperbaiki.
3. **Satu bahasa visual** — semua halaman platform hanya memakai token §2; tidak ada warna/spasi di luar token.
4. **Aksesibilitas AA** — kontras, keyboard, fokus terlihat, target sentuh ≥44px.
5. **Tenang** — transisi ringan 150–200ms, tanpa parallax & library berat.

## 2. Design Tokens

### 2a. Warna
| Token | Nilai | Pemakaian |
|---|---|---|
| `primary` | `#0f5132` | Tombol utama, header, link, tab aktif, progress bar |
| `primary-hover` | `#0b3d26` | Hover/active tombol utama |
| `primary-tint` | `#e8f2ed` | Latar kartu terpilih, banner info |
| `accent` | `#c9a227` | Aksen: border badge, underline tab, ikon dekoratif |
| `accent-ink` | `#8a6d14` | Teks kecil bernuansa emas di latar terang (emas murni gagal kontras) |
| `surface` | `#ffffff` | Kartu, tabel, modal |
| `bg` | `#f8f7f2` | Latar halaman (krem netral) |
| `ink` | `#1f2937` | Heading |
| `body` | `#374151` | Teks isi |
| `muted` | `#6b7280` | Caption, placeholder, hint |
| `line` | `#e5e7eb` | Border, divider |
| `danger` | `#b91c1c` | Tombol hapus, teks error |
| `success` | `#15803d` | Toast sukses |

**Aturan kontras (audit AA):**
- Tombol utama selalu `primary` + teks putih (≈8,6:1).
- Emas `accent` **hanya** untuk elemen non-teks (border/ikon/underline) atau teks besar ≥18,66px bold; teks emas kecil memakai `accent-ink`.
- Pasangan warna badge di bawah sudah lolos 4,5:1; uji ulang dengan sampler piksel setiap menambah warna baru.

**Badge status** (pill kecil — latar / teks):
| Status | Latar | Teks |
|---|---|---|
| draft | `#f3f4f6` | `#374151` |
| pending · in_progress | `#fef3c7` | `#92400e` |
| published · completed | `#dcfce7` | `#166534` |
| expired | `#fee2e2` | `#991b1b` |
| cancelled | `#ffe4e6` | `#9f1239` |
| awaiting_review | `#dbeafe` | `#1e40af` |

### 2b. Tipografi
- Keluarga: sans stack bawaan Tailwind (tanpa webfont eksternal — LCP & dev offline); heading `tracking-tight`.
- Skala: **12** caption/label · **14** body sekunder & isi tabel · **16** body utama · **18** judul kartu · **20** judul section (mobile) · **24** judul section (desktop) · **30–36** hero.
- Leading 1,5 (body) / 1,2 (heading); paragraf konten maks ±65 karakter (`max-w-prose`).

### 2c. Spasi, Radius, Bayangan, Ikon
- Spasi skala 4pt: gap `2/3/4/6/8`; padding kartu `p-4` → `p-6`; section vertikal `py-12` → `py-16`.
- Radius: input `rounded-lg` · kartu `rounded-xl` · modal & dropzone `rounded-2xl` · badge `rounded-full`.
- Bayangan: `shadow-sm` kartu diam · `shadow-md` hover/modal — tanpa bayangan tebal.
- Ikon: inline SVG `stroke-width 1.5`, 20px (16px di tabel), satu gaya konsisten; tanpa library ikon JS.

## 3. Breakpoint & Grid

| Titik | Lebar | Perilaku |
|---|---|---|
| base | 320–639 | Satu kolom; tabel → kartu bertumpuk; nav admin bottom-sheet |
| sm | 640–1023 | Grid 2 kolom; tabel tetap tampil |
| lg | 1024–1439 | Grid 3–4; admin sidebar tetap; detail template 2 kolom |
| xl | ≥1440 | Container maks: publik 1152px · customer 1024px · admin 1280px |

- Padding container: `px-4` (mobile) → `px-6` (desktop).
- Semua kontrol interaktif (tombol, tab, aksi tabel) tap target ≥44×44px.

## 4. Komponen Inti & State

Setiap komponen wajib punya semua state: **default · hover · focus-visible** (ring 2px emas, offset 2px) **· disabled · error · loading**.

| Komponen | Spesifikasi singkat |
|---|---|
| `x-button` | Varian `primary` (emerald/putih), `secondary` (putih/ink, border), `ghost` (transparan, teks primary), `danger` (merah). Loading = spinner + teks tetap. |
| `x-input` / `x-select` / `x-textarea` | Label di atas (selalu eksplisit, bukan placeholder-only), hint abu, error merah + `aria-describedby` + `aria-invalid`, tanda `*` wajib. |
| `x-switch` | 44×24, emerald saat on, label klikable. |
| `x-image-upload` | Dropzone garis putus, grid thumbnail, counter kuota "18/20", hapus dengan modal konfirmasi. |
| `x-badge` | Pill kecil (12/14px) memakai pasangan warna §2a — selalu ada label teks, bukan warna saja. |
| Tabel | Header abu terang; **<640px berubah kartu bertumpuk** (label kolom jadi caption). |
| `x-card` | Kartu undangan/template: thumbnail 3:4, badge pojok, satu tombol aksi utama. |
| `x-confirm-delete` | Overlay hitam 50%, panel `max-w-md`, focus-trap, Esc tutup, tombol utama merah bila destruktif. |
| `x-toast` | Atas-tengah (mobile) / kanan-bawah (desktop), `role="status"`, auto-hilang 4 detik, warna semantic. |
| `x-tabs` | Scrollable horizontal di mobile (editor & broadcast), underline emas aktif, `aria-current="page"`. |
| Accordion (FAQ) | Ikon +/− berputar, satu terbuka default. |
| Progress bar | Emerald, tinggi 8px, label persen (progres kelengkapan editor). |
| `x-empty` | Ilustrasi SVG sederhana + 1 kalimat + CTA (semua list kosong). |
| `x-pagination` | Prev/next + nomor; query string filter dipertahankan. |

## 5. Layout 3 Area

- **Publik** — header sticky `h-16`: logo kiri, menu (Katalog, Cara Kerja, Portofolio, FAQ), CTA "Masuk/Daftar" kanan; mobile: hamburger → panel. Hero full-width gradasi emerald. Footer: brand + menu + kontak WA + kredit.
- **Customer `/app`** — topbar `h-14`: logo, nama undangan aktif (truncate), avatar dropdown. Tab nav horizontal `overflow-x-auto` di bawah topbar. Konten `max-w-5xl`. Banner status (pending bayar / menunggu review assisted) di atas konten. Halaman editor: desktop 2 kolom (form ⅔ kiri, panel status + checklist ⅓ kanan, sticky), stack di mobile.
- **Admin `/admin`** — desktop: sidebar tetap `w-64` emerald gelap (menu + badge jumlah antrean), konten `max-w-7xl`. Mobile: topbar + **bottom sheet** nav (5 item utama + "Lainnya"), badge merah untuk antrean pengerjaan.

## 6. Aksesibilitas (AA)

- Kontras: 4,5:1 teks normal, 3:1 teks besar & batas elemen UI — semua token §2a sudah dicek.
- Fokus keyboard selalu terlihat (ring emas); urutan Tab logis; modal focus-trap + Esc.
- Tombol ikon-only wajib `aria-label`; semua aksi reachable keyboard.
- Error form: teks + ikon (bukan warna saja) + `aria-invalid="true"`.
- Gambar `alt` deskriptif; dekoratif `alt=""`.
- Tidak ada informasi yang disampaikan warna saja (badge selalu berlabel teks).

## 7. Konvensi Implementasi

- Token dideklarasikan di `resources/css/app.css` blok `@theme` Tailwind v4: `--color-primary`, `--color-accent-ink`, dst. — dipakai sebagai class `bg-primary`, `text-accent-ink`.
- Komponen Blade wajib ada di `resources/views/components/`: `x-button`, `x-input`, `x-select`, `x-textarea`, `x-switch`, `x-image-upload`, `x-badge`, `x-card`, `x-confirm-delete`, `x-toast`, `x-empty`, `x-pagination`.
- Dilarang: inline `style=`, `!important`, hex langsung di class di luar token, library CSS/JS pihak ketiga tanpa persetujuan.
- Teks UI Bahasa Indonesia; tanggal `d F Y`, jam `H.i`.

## 8. Checklist QA Desain (per rilis)

- [ ] 320px: tanpa scroll horizontal, semua CTA terlihat
- [ ] Kontras sampler piksel: teks & badge lolos AA (termasuk varian emas)
- [ ] Keyboard: semua aksi + modal (trap, Esc) + fokus terlihat
- [ ] Tap target ≥44px (terutama tab editor & aksi tabel)
- [ ] Form error tampil dan terbaca screen reader (`aria-describedby`)
- [ ] Tabel berubah kartu di <640px
- [ ] Gambar lazy + atribut `width/height` (CLS 0); hero preloaded
- [ ] Konsol browser bersih; tanpa request gagal