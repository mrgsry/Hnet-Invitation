# Panduan Tema ZIP — Persyaratan & Kontrak

Acuan untuk developer/desainer yang membuat **tema undangan baru** untuk fitur
**Admin → Template → Pasang Tema dari ZIP**.

Seluruh angka dan pesan error di dokumen ini disalin dari kode:

| Sumber | Isi |
| --- | --- |
| `app/Services/ThemeZipInstaller.php` | validasi ZIP, manifest, kuota, backup, rollback |
| `config/platform.php` → `theme_zip` | kuota arsip & folder dilindungi |
| `app/Http/Requests/Admin/ThemeZipRequest.php` | validasi upload (MIME + ukuran) |
| `app/Services/ThemeDefaults.php` | default `window.INVITATION` dari `template.json` |
| `app/Services/InvitationRenderer.php` | variabel Blade + urutan merge `$config` |
| `app/Services/InvitationSchema.php` | key kolom (`COLUMN_KEYS`) & fitur (`FEATURE_KEYS`) |
| `app/Rules/ValidSettingsSchema.php` | validasi `settings_schema` |

Contoh siap pakai yang lolos semua aturan: folder [`starter/`](starter/) di
samping dokumen ini. Regresinya: `tests/Feature/ThemeZipStarterTest.php`
(`php artisan test --filter=ThemeZipStarterTest`).

## 1. Dua jalur menambah tema

| Jalur | Kapan dipakai | Default `$config` | Pemasangan |
| --- | --- | --- | --- |
| **A. Dev/git** | tema bawaan repo (mis. `khitan-classic`) | `config/templates/{folder}.php` | ubah kode → deploy |
| **B. ZIP admin** | tema dari luar repo / buatan desainer | `defaults` di `template.json` (`ThemeDefaults`) | Admin → Template → unggah ZIP |

Tema Jalur A **tidak** punya `views/templates/{folder}/template.json`, sehingga
tidak bisa ditimpa atau dihapus lewat ZIP (lihat §7 dan §10).

## 2. Struktur ZIP

```
contoh-khitan-1.0.0.zip        ← isi langsung di root ZIP (disarankan)
├── template.json              ← WAJIB (manifest, §3)
├── README.md                  ← opsional (README.md / readme.txt)
├── views/                     ← WAJIB; hanya *.blade.php (§4)
│   ├── index.blade.php        ← WAJIB
│   └── partials/cover.blade.php
└── public/                    ← opsional; hanya aset statis (§5)
    ├── css/style.css
    ├── js/app.js
    └── assets/img/cover-link.jpeg
```

Aturan root arsip:

- Root hanya boleh berisi: `template.json`, `views/`, `public/`, `README.md`
  atau `readme.txt` (dibandingkan case-insensitive). Entri lain ditolak:
  `Entri tidak dikenal di root arsip: {nama} (hanya template.json, views/, public/, README.md).`
- Boleh dibungkus **satu** folder induk (mis. `Compress-Archive -Path .\starter`
  menghasilkan `starter/template.json`, `starter/views/…`). Installer otomatis
  naik satu level. Pembungkus ganda/bersarang ditolak:
  `template.json tidak ditemukan di root arsip.`
- Entri terlarang **di mana pun** dalam arsip (digagalkan saat ekstrak, sebelum
  folder aplikasi disentuh):
  - path absolut, mengandung `:`, atau karakter kontrol →
    `Nama entri arsip tidak aman: {nama}`
  - segmen `..` → `Arsip memuat path traversal (../): {nama}`
  - nama berkas berawalan titik (`.DS_Store`, `.htaccess`, `.gitignore`) atau
    `web.config` → `Arsip memuat file tersembunyi/terlarang: {nama}`
  - symlink UNIX → `Arsip memuat symlink ({nama}) — tidak diizinkan.`

## 3. Manifest `template.json`

| Field | Wajib | Aturan (kode) | Pesan bila salah |
| --- | --- | --- | --- |
| `folder` | ya | di-`strtolower(trim())` lalu regex `^[a-z0-9][a-z0-9-]{1,39}$` (2–40 karakter) | `Manifest "folder" wajib huruf kecil/angka/tanda-hubung (2–40 karakter), mis. pastel-minimal.` |
| `name` | ya | tidak kosong, ≤ 120 karakter | `Manifest "name" wajib diisi (maks 120 karakter).` |
| `version` | ya | regex `^\d+(\.\d+){1,3}$` (2–4 komponen angka) | `Manifest "version" wajib berformat angka, mis. 1.0.0.` |
| `description` | tidak | string ≤ 2000 karakter; kosong → `null` | `Manifest "description" melebihi 2000 karakter.` |
| `defaults` | tidak | harus objek JSON (dipakai `ThemeDefaults`) | `Manifest "defaults" harus berupa objek JSON.` |
| `settings_schema` | tidak | array; divalidasi `ValidSettingsSchema` (§9) | `settings_schema manifest tidak valid: {pesan validator}` |

Batas tambahan: berkas manifest ≤ 256 KB
(`template.json terlalu besar (maks 256 KB).`) dan harus JSON valid
(`template.json bukan JSON yang valid.`).

Catatan penting:

- `folder` adalah **identitas tema**. Ia menentukan view
  `templates.{folder}.index`, folder `resources/views/templates/{folder}/`,
  folder aset `public/templates/{folder}/`, serta URL `asset('templates/{folder}/…')`.
  Mengganti `folder` di versi berikutnya = tema baru; baris Template lama tidak
  ikut ter-update.
- Saat update, `settings_schema` dan `description` manifest menimpa baris
  `Template` yang memakai folder itu (§7). `name` manifest hanya dipakai saat
  pasang pertama — nama Template setelahnya diatur admin.
- `defaults` adalah cadangan `$config` untuk tema Jalur B. Bentuknya sama dengan
  `config/templates/khitan-classic.php`; lihat `starter/template.json` untuk
  contoh lengkap.
- `template.json` otomatis disalin ke `resources/views/templates/{folder}/`
  setelah terpasang — jangan menaruhnya sendiri di dalam `views/`.

## 4. Aturan `views/`

1. `views/index.blade.php` wajib ada →
   `views/index.blade.php wajib ada di dalam arsip tema.`
2. Semua berkas di `views/` wajib berakhiran `.blade.php` (case-insensitive) →
   `views/ hanya boleh berisi *.blade.php — ditemukan: {relatif}`
3. Seluruh isi berkas dipindai **case-insensitive**, termasuk komentar, untuk
   token terlarang: `@php`, `{!!`, `<?php`, `<?=` →
   `views/{relatif} memuat "{token}" — dilarang di tema ZIP (eksekusi kode/injeksi).`

| Jangan pakai | Ganti dengan |
| --- | --- |
| `@php … @endphp` | kirim data lewat `$config`/`$meta`; ekspresi inline di `{{ }}` |
| `{!! $x !!}` | `{{ $x }}` (auto-escape); butuh baris baru → CSS `white-space: pre-line` |
| `<?php … ?>` / `<?= … ?>` | tidak ada padanan — logika harus ada di renderer |
| menulis token di komentar `{{-- … --}}` | tulis kata "blok PHP" / "cetak mentah" |

Yang aman dipakai: `@if`, `@foreach`, `@forelse`, `@isset`, `@include`, `@json($config)`,
`{{ }}` (termasuk `{{ \Illuminate\Support\Str::startsWith($photo, ['http://', '/']) ? … : … }}`),
atribut HTML/`data-*`, dan helper seperti `filled()`, `asset()`, `urlencode()`.

View dirender **berdiri sendiri** oleh `InvitationRenderer::render()` (bukan lewat
layout aplikasi). Tulis HTML utuh `<html>…</html>` di `index.blade.php`; jangan
`@extends` layout admin/customer. Partial dipanggil dengan nama view penuh:
`@include('templates.{folder}.partials.cover')`.

## 5. Aturan `public/`

Whitelist ekstensi aset statis (`ThemeZipInstaller::PUBLIC_EXTENSIONS`):

```
css  js  mjs  json  txt  png  jpg  jpeg  webp  gif  svg  ico
woff  woff2  ttf  otf  eot  mp3  ogg  wav  m4a  mp4  webm
```

- Berkas tanpa ekstensi (mis. `LICENSE`) atau ekstensi lain (`.php`, `.html`,
  `.db`, …) ditolak: `public/{relatif} bertipe .{ext} — hanya aset statis yang diizinkan.`
- Isi `public/` disalin apa adanya ke `public/templates/{folder}/`. Di Blade,
  rujuk dengan `asset('templates/{folder}/css/style.css')` (tambahkan `?v=1`
  agar cache ikut berubah saat update).
- Nama berkas yang dikenali kode aplikasi:
  - `assets/img/cover-link-og.jpg` — gambar OG bawaan
    (`InvitationRenderer`: `ogImage = themeAsset('assets/img/cover-link-og.jpg', folder)`).
  - `assets/img/cover-link.jpeg` — thumbnail katalog bila `thumbnail_path` baris
    Template kosong (`Template::thumbnailUrl()`). Admin tetap bisa mengunggah
    thumbnail sendiri lewat form Template untuk menimpanya.
- Audio latar: taruh di `public/assets/audio/…` dan isi `defaults.music.src`
  dengan path relatif (mis. `assets/audio/backsound.mp3`). Bila fitur musik
  aktif tanpa berkas audio, browser sekadar gagal memutar.

## 6. Kuota & pengamanan

| Batas | Nilai | Dari |
| --- | --- | --- |
| Ukuran ZIP diunggah | 20 MB (`max_kb` 20480); MIME wajib `zip` | `ThemeZipRequest` (`mimes:zip`, `max:20480`) |
| Ukuran setelah diekstrak | 40 MB (`max_uncompressed_mb`) | `ThemeZipInstaller` |
| Jumlah entri arsip | 500 (`max_files`) | `ThemeZipInstaller` |
| Ukuran `template.json` | 256 KB | `ThemeZipInstaller` |
| Folder dilindungi | `khitan-classic` (`protected_folders`) | `config/platform.php` |

- Semua validasi berjalan di **staging** `storage/app/theme-install/{acak}`
  (selalu dihapus, sukses maupun gagal) sebelum folder aplikasi disentuh.
- Update mem-backup versi lama ke `storage/app/theme-backup/{folder}/`
  (`views/`, `public/`); kegagalan menyalin → rollback otomatis (§7).
- Folder tema Jalur A (`views/templates/{folder}` tanpa `template.json`) tidak
  bisa ditimpa/dihapus ZIP.
- Kuota diubah hanya lewat `config/platform.php` → `theme_zip.*` (bukan oleh
  pengunggah).

## 7. Alur admin: pasang / update / hapus

Panel ada di **Admin → Template** (dokumen `docs/04 §3`). Hanya admin
(`ThemeZipRequest::authorize()` → `isAdmin()`); customer/tamu mendapat 403.

### 7.1 Pasang tema baru (folder belum ada)

1. Pilih berkas `.zip` → unggah. Validasi upload (`ThemeZipRequest`):
   `Pilih file ZIP tema terlebih dahulu.` / `File harus berformat .zip.` /
   `Ukuran ZIP maksimal 20 MB.`
2. Installer (`ThemeZipInstaller::install`) mengekstrak ke staging, memvalidasi
   manifest + struktur (§3–§5), lalu memindahkan `views/` dan `public/` ke
   folder aplikasi, menyalin `template.json`, membersihkan cache default tema
   dan view.
3. Controller membuat baris `Template` **draft**:
   - `category_id` = kategori pertama (urut `name`); `price` = 0; `is_active` =
     `false`; `folder_path` = nilai `folder` manifest; `slug` = unik dari
     `Str::slug(name)`; `description` + `settings_schema` dari manifest.
   - Bila belum ada satu pun kategori: tema tetap terpasang, admin diarahkan ke
     form "Tambah Template" dengan pesan agar membuat kategori lalu mendaftarkan
     tema dengan `folder` tersebut.
4. Selain itu admin diarahkan ke form **Edit Template** dengan pesan: draft
   nonaktif terpasang — lengkapi kategori/harga/thumbnail, uji pratinjau, lalu
   aktifkan.

### 7.2 Update tema (folder sama, versi lebih tinggi)

- Syarat: `views/templates/{folder}` sudah ada **dan** punya `template.json`
  (hasil pasang ZIP) **dan** `version_compare(manifest, terpasang) > 0`.
- Urutan commit: versi lama dipindah ke `storage/app/theme-backup/{folder}/`
  (`views/`, `public/`), versi baru dipindah masuk; bila penyalinan gagal di
  tengah jalan, folder baru dihapus dan backup dikembalikan (rollback otomatis).
  Backup hanya menyimpan **satu** versi terakhir (ditimpa tiap update).
- Setelah sukses, semua baris `Template` dengan `folder_path = folder`:
  - `settings_schema` diganti bila manifest menyediakan `settings_schema`;
  - `description` diganti bila `description` manifest tidak kosong;
  - kolom lain (nama, kategori, harga, thumbnail, `is_active`) **tidak**
    disentuh.
- Redirect ke daftar Template: `Tema "X" diperbarui: v1.0.0 → v1.1.0. Versi lama
  tersimpan di storage/app/theme-backup/X.`

### 7.3 Hapus tema

- Ditolak bila masih ada baris `Template` dengan `folder_path = folder`:
  `Folder tema masih dipakai baris Template — hapus/nonaktifkan template dulu sebelum menghapus tema.`
  (Pengecekan memakai `exists()`; baris Template perlu **dihapus**, sekadar
  menonaktifkan belum cukup.)
- Ditolak untuk folder dilindungi, folder tema Jalur A (tanpa `template.json`),
  atau folder yang tidak ada (§10).
- Sukses: `views/templates/{folder}`, `public/templates/{folder}`, dan backup-nya
  dihapus; cache default tema + view cache dibersihkan.

## 8. Kontrak render — yang tersedia di Blade

Renderer memilih view `templates.{folder}.index`, dengan
`folder = template.folder_path ?? template.slug ?? 'khitan-classic'`.

Variabel yang dikirim `InvitationRenderer::render()`:

| Variabel | Tipe | Isi |
| --- | --- | --- |
| `$config` | array | gabungan final `window.INVITATION` (urutan merge di bawah) |
| `$invitation` | `Invitation` | model undangan |
| `$guest` | `?InvitationGuest` | tamu personal; `null` pada link umum/pratinjau |
| `$meta` | array | `title`, `description`, `ogImage`, `ogUrl` (siap untuk `<head>`/OG) |
| `$isPreview` | bool | `true` saat pratinjau admin/customer |
| `$noindex` | bool | `true` saat pratinjau → pasang `<meta name="robots" content="noindex, nofollow">` |

Wajib disuntikkan ke halaman (kontrak `app.js` tema):

```html
<script>window.INVITATION = @json($config);</script>
```

Urutan penyusunan `$config`:

1. **Default tema** — `config("templates.{folder}")` (Jalur A) atau
   `ThemeDefaults::for($folder)` dari `defaults` di `template.json` (Jalur B,
   cache `theme-defaults.{folder}`) — lalu di-merge rekursif dengan `data` JSON
   customer (JSON menang per key).
2. **Kolom terstruktur** tabel `invitations` menimpa default; nilai kolom
   kosong/null di-skip sehingga default/JSON tetap berlaku:
   - `child_name` → `child.name`; `child_nickname` → `child.nickname`
   - `event_date` → `event.dateISO` (format `Y-m-d\TH:i:sP`, zona
     `config('app.timezone')`) + `event.dayLabel` otomatis
     `translatedFormat('l, d F Y')` bila `data.event.dayLabel` kosong
   - `address` → `event.address`; `quote` → `quote`; `agenda` (array) → `event.agenda`
   - `features` (array) → `array_replace` ke `features` default
   - `wa_number` → `rsvp.waNumber`; `host_name` → `sender.host`
3. **`gallery`** selalu disusun renderer:
   - ada baris `gallery_photos` → `photos` = URL storage absolut,
     `folder` = URL absolut `…/templates/{folder}/assets/img/gallery/` (berakhir `/`);
   - tidak ada baris tapi kolom `gallery` berisi nama file → `photos` = nama
     file, `folder` = URL galeri tema (berakhir `/`);
   - kosong → `['folder' => '', 'photos' => [], 'lazy' => bool]` → sembunyikan section.
   - Tema menggabungkan sendiri hanya untuk nama relatif:
     `Str::startsWith($photo, ['http://', 'https://', '/']) ? $photo : folder.$photo`.
4. **`backgrounds`** → `['photos' => [...]]` berisi URL absolut.
   `defaults.backgrounds = []` (array kosong eksplisit) mematikan latar.
5. **`music.src`** → URL storage bila kolom `music_path` terisi, selain itu
   `themeAsset(defaults.music.src ?? 'assets/audio/wadimor.mp3')`.
6. **`messages`** + **`messagesSummary`** → buku tamu undangan (fitur
   `komentar`/`reservasi`): maks 50 ucapan approved terbaru
   (`{id, name, attendance, attendanceLabel, message, time}`, terbaru dulu) dan
   ringkasan `{hadir, tidak_hadir, ragu, total}`. Kosong/0 bila fitur dimatikan
   atau tabel `invitation_messages` belum dimigrasi.
7. **`guest`** → `['name' => …]` hanya bila tamu personal; selain itu key
   di-`unset`. Di Blade selalu tulis `! empty($config['guest']['name'])`.

`themeAsset($path, $folder)`: URL absolut (`http(s)://`) atau path diawali `/`
dipakai apa adanya; selain itu menjadi `asset("templates/{$folder}/{$path}")`.

`$meta` diisi: `title` = `Undangan {tipe} — {child.name}` dengan `{tipe}` dari
`event.type` (`pernikahan`/`wedding` → `Pernikahan`, `aqiqah` → `Aqiqah`,
`sunatan` → `Sunatan`, selain itu `Khitanan`); `description` = kalimat ajakan +
`event.dayLabel`, `ogImage` = `themeAsset('assets/img/cover-link-og.jpg')`,
`ogUrl` = `route('invitation.show', slug)`.

Key `features` yang dikenal: `countdown`, `music`, `amplop`, `rsvp`, `gallery`,
`coverLock`, `autoScroll`, `komentar` (buku tamu ucapan), `reservasi`
(konfirmasi kehadiran). Batas validasi `features` di editor =
`count(FEATURE_KEYS)` (9 key).

`autoScroll` (gulir otomatis per bagian): tema menampilkan tombol ▶ mengambang
setelah cover dibuka; saat ditekan, halaman melompat ke section berikutnya
(`main [data-dot]`) setiap 7 detik dengan `scroll-behavior` halus dan berhenti
sendiri di section terakhir. Interaksi `wheel`/`touchstart`/`pointerdown`/
`keydown` pengguna menghentikan gulir otomatis. Tema `khitan-classic` memakai
pola yang sama (tombol ▶/❚❚ + `setInterval` 7 detik).

Buku tamu (`komentar`/`reservasi`): form tema dikirim ke `POST /{slug}/ucapan`
(route `invitation.message.store`; `@csrf`, honeypot `website`, throttle
6/menit per IP). Field: `guest_name` (wajib, ≤ 80), `attendance`
(`hadir|tidak_hadir|ragu`, opsional), `message` (≤ 1000, wajib bila
`attendance` kosong). Dengan `Accept: application/json` → `201`
`{status, message: {…}, summary}` atau `422 {errors}`; tanpa JSON → redirect
`/{slug}#ucapan` + flash `message_status`. Undangan non-published → 404.

## 9. `settings_schema` — form editor undangan

`settings_schema` di manifest menjadi isi form **Editor Undangan** (customer &
admin) untuk tema baru. Bentuk:

```json
{
  "groups": [
    {
      "id": "anak",
      "label": "Data Anak & Orang Tua",
      "fields": [
        { "key": "child.name", "label": "Nama Anak", "type": "text", "required": true },
        { "key": "features", "label": "Fitur Aktif", "type": "features" }
      ]
    }
  ]
}
```

Aturan `ValidSettingsSchema` (pesan error diteruskan setelah awalan
`settings_schema manifest tidak valid: `):

- Root boleh `{"groups": [...]}` atau list grup langsung.
- Minimal satu grup; tiap grup wajib punya `id` dan `label` (grup dengan key
  `group` juga diterima sebagai `id`), serta `fields` berupa list.
- Tiap field wajib punya `key`, `label`, dan `type`.
- Schema kosong / `null` diperbolehkan (editor memakai schema bawaan tema).

Properti field opsional: `required` (bool), `max` (batas `maxlength` input,
default 200), `help` (teks bantuan), `options` (khusus `select`), `placeholder`.
Bila `placeholder` kosong, dipakai placeholder bawaan per key
(`InvitationSchema::PLACEHOLDERS`), atau `https://…` untuk tipe `url`.

Tipe field yang dirender editor:

| `type` | Kontrol di editor | Menyimpan ke |
| --- | --- | --- |
| `text` | `<input type="text">` (default semua tipe tak dikenal; `maxlength` = `max`/200) | key |
| `textarea` | `<textarea>` (maks 5000) | key |
| `select` | `<select>`; `options` = **list string** (nilai = label) | key |
| `switch` | checkbox `0/1` | key |
| `url` | `<input type="url">` | key |
| `time` | `<input type="time">` | key |
| `date` | `<input type="date">` | key |
| `datetime-local` | `<input type="datetime-local">` | key |
| `agenda` | baris dinamis `time` + `title` | kolom `agenda` |
| `features` | 9 switch fitur (`FEATURE_KEYS`) | kolom `features` |
| `gallery` | hanya penanda — foto dikelola di modul Galeri | — |
| `audio` | hanya penanda — musik dikelola di modul Musik | — |

Arti `key`: path bertitik di `$config`/`window.INVITATION`. Key yang terdaftar di
`InvitationSchema::COLUMN_KEYS` membaca/menulis kolom tabel `invitations`:

| `key` | Kolom |
| --- | --- |
| `child.name` | `child_name` |
| `child.nickname` | `child_nickname` |
| `event.dateISO` | `event_date` (format `Y-m-d\TH:i` bila tipe `datetime-local`, selain itu `Y-m-d`) |
| `event.address` | `address` |
| `quote` | `quote` |
| `rsvp.waNumber` | `wa_number` |
| `sender.host` | `host_name` |

`agenda` / `event.agenda` memakai kolom `agenda` (array baris). Key lain
disimpan ke `invitations.data` (JSON) pada path bertitik yang sama, sehingga
otomatis menimpa default tema di `$config` (§8).

Key `features` (dipakai tipe `features`): `countdown`, `music`, `amplop`,
`rsvp`, `gallery`, `coverLock`, `autoScroll`, `komentar`, `reservasi`.

Jangan memakai key kolom terstruktur (mis. `child.name`) di dua tipe berbeda
dengan makna lain; update ZIP yang mengganti `settings_schema` juga mengganti
form editor untuk semua Template ber-folder sama (§7.2).

## 10. Tabel error → penyebab → perbaikan

Semua error validasi dikirim dengan key `theme_zip` dan tampil di panel unggah.

| Pesan (verbatim) | Penyebab | Perbaikan |
| --- | --- | --- |
| `Pilih file ZIP tema terlebih dahulu.` | form dikirim tanpa berkas | pilih `.zip` |
| `File harus berformat .zip.` | MIME bukan zip (mis. `.rar`/`.7z` di-rename) | zip ulang dengan benar (`.zip`) |
| `Ukuran ZIP maksimal 20 MB.` | ZIP > 20 MB | kecilkan aset / pecah gambar |
| `File bukan arsip ZIP yang valid.` | arsip rusak | buat ulang ZIP |
| `Arsip berisi {n} file — melebihi batas 500 file.` | terlalu banyak entri (entri folder ikut dihitung) | kurangi berkas/gabungkan CSS-JS |
| `Nama entri arsip tidak aman: {nama}` | path absolut, mengandung `:`, atau karakter kontrol | zip ulang dengan path relatif |
| `Arsip memuat path traversal (../): {nama}` | ada segmen `..` | hapus entri tersebut |
| `Arsip memuat file tersembunyi/terlarang: {nama}` | `.DS_Store`/`.htaccess`/`.gitignore`/`web.config` | hapus berkas tersembunyi (`Thumbs.db` juga ditolak di root sebagai entri tak dikenal) |
| `Arsip memuat symlink ({nama}) — tidak diizinkan.` | symlink dari macOS/Linux | ganti dengan berkas asli |
| `Gagal membaca entri arsip: {nama}.` | arsip rusak/terpotong | buat ulang ZIP |
| `Isi arsip melebihi batas 40 MB setelah diekstrak.` | total isi > 40 MB | perkecil aset |
| `template.json tidak ditemukan di root arsip.` | manifest tidak ada / pembungkus ganda | taruh `template.json` di root ZIP atau bungkus dengan **satu** folder induk |
| `template.json terlalu besar (maks 256 KB).` | manifest kegedean | pindahkan data besar ke `public/` |
| `template.json bukan JSON yang valid.` | salah koma/quote | validasi dengan `ConvertFrom-Json` (§11) |
| `Manifest "folder" wajib huruf kecil/angka/tanda-hubung (2–40 karakter), mis. pastel-minimal.` | `folder` huruf besar/spasi/terlalu pendek-panjang | pakai `^[a-z0-9][a-z0-9-]{1,39}$`, mis. `pastel-minimal` |
| `Manifest "name" wajib diisi (maks 120 karakter).` | `name` kosong / > 120 | isi ≤ 120 karakter |
| `Manifest "version" wajib berformat angka, mis. 1.0.0.` | mis. `v1.0` / `1.0-beta` | pakai `1.0.0` (2–4 komponen angka) |
| `Manifest "description" melebihi 2000 karakter.` | deskripsi kepanjangan | ringkas |
| `Manifest "defaults" harus berupa objek JSON.` | `defaults` berupa string/list | jadikan objek `{ … }` |
| `settings_schema manifest tidak valid: {pesan}` | grup tanpa `id`/`label`/`fields`, atau field tanpa `key`/`label`/`type` | perbaiki sesuai §9 |
| `Folder tema "X" dilindungi (bawaan sistem) — tidak bisa dipasang/dihapus lewat ZIP.` | memakai `folder` = `khitan-classic` | ganti `folder` unik |
| `Folder tema "X" dipasang manual (git/deploy) — perbarui lewat kode, bukan ZIP.` | folder sudah ada tanpa `template.json` (tema Jalur A) | ubah kode repo & deploy |
| `Versi ZIP (1.0.0) harus lebih baru dari versi terpasang (1.0.0).` | versi manifest ≤ versi terpasang | naikkan `version` |
| `Folder aset public/templates/{folder} sudah ada tanpa tema di views — bereskan manual dulu.` | sisa folder aset yatim | hapus folder aset itu di server |
| `Entri tidak dikenal di root arsip: {nama} (hanya template.json, views/, public/, README.md).` | berkas/folder lain di root (mis. `assets/`, `preview.jpg`) | pindahkan ke `public/` |
| `views/index.blade.php wajib ada di dalam arsip tema.` | `views/` tanpa `index.blade.php` | tambahkan |
| `views/ hanya boleh berisi *.blade.php — ditemukan: {relatif}` | ada `.css`/`.php`/`.txt` di `views/` | pindahkan aset ke `public/` |
| `views/{relatif} memuat "{token}" — dilarang di tema ZIP (eksekusi kode/injeksi).` | ada `@php`, `{!!`, `<?php`, atau `<?=` (termasuk di komentar) | ganti sesuai tabel §4 |
| `public/{relatif} bertipe .{ext} — hanya aset statis yang diizinkan.` | ekstensi di luar whitelist, atau tanpa ekstensi | konversi/pindahkan berkas |
| `Gagal menyalin tema ke folder aplikasi — perubahan dibatalkan.` | izin tulis/disk penuh di `resources/views` atau `public/` | periksa permission/ruang disk, unggah ulang (perubahan sudah di-rollback) |
| `Nama folder tema hanya boleh huruf kecil, angka, dan tanda hubung (2–40 karakter).` | parameter `folder` pada aksi hapus tidak valid | panggil lewat tombol panel (bukan URL manual) |
| `Folder tema "X" tidak ditemukan.` | menghapus folder yang sudah tidak ada | muat ulang halaman |
| `Folder tema "X" bukan tema hasil pasang ZIP — hapus lewat kode/deploy.` | menghapus tema Jalur A | hapus lewat git/deploy |
| `Folder tema masih dipakai baris Template — hapus/nonaktifkan template dulu sebelum menghapus tema.` | masih ada baris `Template` dengan `folder_path` = folder | hapus baris Template dulu, baru hapus tema |

## 11. Mengemas ZIP di Windows (PowerShell)

1. Salin starter ke folder kerja baru, mis. `%TEMP%\pastel-minimal`:

   ```powershell
   Copy-Item -Recurse 'docs\tema-zip\starter' "$env:TEMP\pastel-minimal"
   ```

2. Ubah `template.json` (minimal `folder`, `name`, `version`) dan ganti semua
   `contoh-khitan` pada view + `asset('templates/contoh-khitan/…')`.
3. Validasi cepat sebelum zip:

   ```powershell
   # Manifest harus JSON valid
   Get-Content "$env:TEMP\pastel-minimal\template.json" -Raw | ConvertFrom-Json | Out-Null

   # Token terlarang di views (keluaran harus kosong)
   Get-ChildItem "$env:TEMP\pastel-minimal\views" -Recurse -Filter *.blade.php |
     Select-String -Pattern '@php|\{!!|<\?php|<\?=' -CaseSensitive:$false

   # Daftar berkas — pastikan tak ada dotfile / web.config / Thumbs.db
   Get-ChildItem "$env:TEMP\pastel-minimal" -Recurse -Force -File |
     Select-Object -ExpandProperty FullName
   ```

   Validasi otomatis starter kit repo: `php artisan test --filter=ThemeZipStarterTest`.

4. Buang kotoran: `.DS_Store`, `__MACOSX/`, `Thumbs.db`, `desktop.ini`
   (ZIP dari desainer macOS biasanya membawa `__MACOSX/` + `.DS_Store`).
5. Zip isi folder agar manifest ada di root ZIP:

   ```powershell
   Compress-Archive -Path "$env:TEMP\pastel-minimal\*" `
     -DestinationPath '.\pastel-minimal-1.0.0.zip' -Force
   ```

   Alternatif `Compress-Archive -Path "$env:TEMP\pastel-minimal" -DestinationPath …`
   membungkus semua isi dengan satu folder induk — tetap diterima (§2).
6. Periksa isi arsip:

   ```powershell
   Add-Type -AssemblyName System.IO.Compression.FileSystem
   [IO.Compression.ZipFile]::OpenRead((Resolve-Path '.\pastel-minimal-1.0.0.zip')).Entries |
     Select-Object -ExpandProperty FullName
   ```

## 12. Checklist sebelum unggah

- [ ] `template.json` JSON valid; `folder` unik lowercase (2–40, `^[a-z0-9][a-z0-9-]{1,39}$`); `version` naik untuk update.
- [ ] Root ZIP hanya `template.json`, `views/`, `public/`, `README.md`/`readme.txt` (atau satu folder induk).
- [ ] Tidak ada `.DS_Store`, `__MACOSX`, `Thumbs.db`, `web.config`, `desktop.ini`, symlink, path `..`.
- [ ] `views/index.blade.php` ada; seluruh isi `views/` = `*.blade.php`; tanpa `@php`, `{!!`, `<?php`, `<?=` (cek komentar).
- [ ] `window.INVITATION = @json($config)` ada; data dicetak dengan `{{ }}`; tamu dicek `! empty($config['guest']['name'])`.
- [ ] Semua aset di `public/` berekstensi whitelist (§5); ZIP ≤ 20 MB, ekstrak ≤ 40 MB, entri ≤ 500.
- [ ] `public/assets/img/cover-link.jpeg` + `cover-link-og.jpg` tersedia (thumbnail katalog & OG).
- [ ] `defaults` mencakup semua key yang dipakai view; `settings_schema` valid dan key-nya cocok dengan `$config` (§8–§9).
- [ ] Uji lokal: unggah via panel admin → pratinjau `/preview/{slug}` (HP + desktop, `noindex` aktif) → isi editor customer → cek countdown, galeri, latar, musik, amplop, RSVP.
- [ ] QA manual tema sesuai `docs/06-TEMPLATE-ENGINE-SPEC.md §8` + `docs/08-KEAMANAN-QA.md`.
- [ ] Update: `folder` sama, `version` lebih tinggi, `settings_schema` baru tetap kompatibel dengan undangan lama.

Contoh lengkap yang lolos semua aturan: [`starter/`](starter/) — diregresi oleh
`tests/Feature/ThemeZipStarterTest.php`.
