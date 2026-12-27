# 06 · Spec Template Engine (Statis → Dinamis)

> Prinsip utama: **template asli yang sudah lolos QA tidak dirombak.** `index.html` menjadi Blade; `app.js` & `style.css` asli tetap dipakai apa adanya; data mengalir dari database lewat satu titik injeksi: `window.INVITATION`.

## 1. Pemetaan File (porting Fase 2)

| Sumber statis (root project sekarang) | Tujuan Laravel | Perubahan |
|---|---|---|
| `index.html` | `resources/views/templates/khitan-classic/index.blade.php` | `<title>`, meta OG dinamis; `data/config.js` diganti `window.INVITATION = @json($config)`; href aset diarahkan ke `/templates/khitan-classic/…` |
| `css/style.css` (+`css/generate.css`) | `public/templates/khitan-classic/css/` | **Tidak diubah** |
| `js/app.js` | `public/templates/khitan-classic/js/` | **Tidak diubah** (opsional 1 baris: baca nama tamu dari `window.INVITATION.guest` bila ada) |
| `assets/` (img, audio) | `public/templates/khitan-classic/assets/` | Aset default tema (masjid-night.webp dsb.) |
| `data/config.js` | **dihapus dari alur** | Digantikan `invitations.data` (JSON) + tabel `gallery_photos` |
| `generate.html` + `js/generate.js` | **diport ulang** ke area customer (dokumen 07) | Logika generator link → server-side |
| `README.md` + QA lain | `docs/` + `template-source/` | Arsip acuan QA |

Backup file statis asli ke `template-source/khitan-classic/` sebelum porting — jangan dihapus.

## 2. Alur Render

```
GET /{slug}                              GET /{slug}/t/{token}
      │                                        │
Public\InvitationController             Public\InvitationController@guest
      │ lookup slug (published saja)           │ lookup token → guest + invitation(published)
      ▼                                        ▼
InvitationRenderer::render(invitation, guest?)
      │ 1. data dasar = invitation->data (JSON) merge default tema
      │ 2. gallery.photos = URL storage dari gallery_photos (sort_order)
      │ 3. backgrounds.photos = 2 URL latar (dari data.backgrounds)
      │ 4. music.src = URL storage; folder galeri = "/storage/invitations/{id}/gallery/"
      │ 5. guest: {name} → untuk sapaan cover (bila ada)
      │ 6. og: title/description/image dinamis
      ▼
view templates.{folder_path}.index   ←  $config, $invitation, $guest, $isPreview
      ▼
<script>window.INVITATION = @json($config);</script> + <script src="/templates/khitan-classic/js/app.js">
```

**Aturan injeksi tunggal:** Blade TIDAK menulis konten per-section; semua isi tetap dipopulasi `app.js` dari `window.INVITATION` — persis perilaku statis. Ini membuat porting minim & risiko regresi nol.

## 3. Kerangka `index.blade.php` (potongan kunci)

```blade
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>{{ $meta['title'] }}</title>
  <meta name="description" content="{{ $meta['description'] }}">
  @unless($isPreview)<meta property="og:image" content="{{ $meta['ogImage'] }}">@endunless
  @if($noindex)<meta name="robots" content="noindex, nofollow">@endif
  <link rel="stylesheet" href="{{ asset('templates/khitan-classic/css/style.css') }}">
  {{-- font Google sama seperti asli --}}
</head>
<body>
  {{-- seluruh markup section asli, ID tidak berubah --}}
  <script>window.INVITATION = @json($config);</script>
  <script src="{{ asset('templates/khitan-classic/js/app.js') }}" defer></script>
</body>
</html>
```

- `@json()` aman XSS (meng-escape `</script>`). Dilarang `{!! !!}` untuk data customer.
- Nama tamu (link personal) dikirim di `config.guest.name`; `app.js` mendapat fallback: bila `?to=` kosong tapi `window.INVITATION.guest?.name` ada → pakai itu (satu-satunya patch kecil yang diizinkan pada `app.js`).

## 4. `InvitationRenderer` — Kontrak

```php
class InvitationRenderer
{
    /** Render undangan penuh (publik/preview). */
    public function render(Invitation $invitation, ?InvitationGuest $guest = null, bool $isPreview = false): \Illuminate\View\View;

    /** Susun array config final (dipakai render & pratinjau JSON editor). */
    public function buildConfig(Invitation $invitation, ?InvitationGuest $guest = null): array;

    /** Merge data JSON dengan default tema (field hilang → aman). */
    private function mergeDefaults(array $data, string $themeFolder): array;
}
```

Default tema disimpan sebagai config PHP per tema: `config/templates/khitan-classic.php` (copy nilai default `config.js` asli) — sehingga JSON rusak/kosong tidak pernah melempar error ke tamu.

Aturan penting:
- Undangan `draft`/`expired` di area publik → **404** (bukan 403).
- `view_count` +1 hanya untuk `published` asli (bukan preview/demo), throttle per sesi 1 jam.
- Link personal yang tidak dikenal → fallback render tanpa guest (bukan error).

## 5. Link Personal Tamu

| Jenis link | URL | Perilaku |
|---|---|---|
| Umum | `/{slug}` | Cover tanpa sapaan tamu (kompatibel `?to=` lama) |
| Personal | `/{slug}/t/{token}` | Cover menyapa nama tamu (`config.guest.name`) |
| Kompatibilitas | `/{slug}?to=Nama` | Tetap jalan — `app.js` asli membaca `?to=` |

Token = `Str::uuid()`, unique index; regenerate token membuat link lama mati (tamu tak sengaja tersebar).
Broadcast WA menyusun link personal ini (dokumen 07).

## 6. Preview Katalog & Draft

| Konteks | Route render | Catatan |
|---|---|---|
| Katalog (demo) | `/preview/{template:slug}` | Data demo seeder, `noindex`, banner CTA, view tidak dihitung |
| Draft customer | `/app/undangan/{id}/pratinjau` (auth + policy) | Data draft apa adanya; opsi signed URL untuk dibagikan ke keluarga sebelum publish; `noindex` |
| Undangan publik | `/{slug}` | Hanya `published` |

## 7. Menambah Tema Baru (checklist admin/dev)

### Jalur A — Developer (git/deploy) — tema bawaan
1. Buat folder `resources/views/templates/{tema}/index.blade.php` (port dari statis, ikuti §3).
2. Salin aset ke `public/templates/{tema}/` (css/js/assets).
3. Buat default tema `config/templates/{tema}.php`.
4. Susun `settings_schema` JSON tema (lihat dokumen 02 §9) — menentukan form editor customer.
5. Upload thumbnail via admin; pilih folder tema di form template; aktifkan.
6. QA tema (daftar §8) sebelum `is_active=true`.

### Jalur B — Admin (upload ZIP, tanpa SSH) — tema pihak ketiga
1. Kemas tema ke ZIP: `template.json` (manifest: `folder`, `name`, `version`, `description`, `defaults` pengganti `config/templates/{tema}.php`, `settings_schema`) + `views/index.blade.php` (+ partial `*.blade.php`) + `public/**` aset statis.
2. Admin → **Template** → panel **Pasang Tema dari ZIP** → unggah. Folder baru = mode pasang (otomatis jadi Template draft nonaktif); folder sama + `version` manifest lebih baru = mode update (backup ke `storage/app/theme-backup/{folder}/`, sinkron `settings_schema` + `description` ke semua Template ber-folder sama).
3. Lengkapi kategori/harga/thumbnail di form edit, uji render (`/preview/{slug}`), QA §8, baru aktifkan.
4. Hapus tema ZIP via tombol **Hapus tema** (hanya bila tidak ada Template memakai folder).

Aturan keamanan ZIP (docs/04 §3, docs/08 §1): views hanya `*.blade.php` tanpa `@php`/`{!!`/`<?php`; `public/` hanya aset statis; anti zip-slip & symlink; kuota di `config/platform.php` (`theme_zip.*`); folder dilindungi (`theme_zip.protected_folders`) tidak bisa ditimpa/dihapus. Default `window.INVITATION` tema ZIP dibaca dari `template.json` via `ThemeDefaults` (aman `config:cache`) — bukan file PHP.

**Panduan langkah demi langkah + starter siap unggah:** `docs/tema-zip/00-PANDUAN-TEMA-ZIP.md` (starter di `docs/tema-zip/starter/`, regresi `tests/Feature/ThemeZipStarterTest.php`) — berisi whitelist root/ekstensi, `settings_schema`, kontrak render, tabel pesan error → perbaikan, dan cara mengemas ZIP di Windows.

**Platform tidak perlu diubah** untuk tema baru — inilah kunci skalabilitas produk.

## 8. QA Checklist Porting (wajib lolos sebelum publish tema)

- [ ] Semua section tampil: cover, salam/doa, detail acara, countdown, galeri, amplop, penutup
- [ ] Sapaan tamu muncul via link personal DAN `?to=` lama
- [ ] `features.*` off → section terkait tersembunyi (uji 7 switch)
- [ ] Countdown akurat zona WIB (`dateISO` +07:00)
- [ ] Galeri: urutan sesuai `sort_order`, thumbnail sinkron, lightbox, autoplay jeda saat tak terlihat
- [ ] Amplop: tombol salin nomor bekerja; kosong → kartu tersembunyi
- [ ] Musik: memakai file storage customer; kosong → tombol musik tersembunyi
- [ ] Doa: blok Arab RTL + blok "Artinya" bergaya arti
- [ ] Cover lock on/off; auto-scroll on/off
- [ ] Konsol bersih (tanpa error/warning) di Chrome & Firefox mobile
- [ ] Responsif 320×568 → 1440×900; kontras AA; `prefers-reduced-motion` dihormati
- [ ] Berat halaman (tanpa foto customer) ≤ 120 KB

