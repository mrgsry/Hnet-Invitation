# 01 · Arsitektur Aplikasi

> Terakhir diperbarui: 2026-12-27 · Prasyarat: XAMPP (Apache + MySQL `127.0.0.1:3306`), PHP 8.2+, Composer, Node.js 20+

## 1. Stack Teknologi

| Lapisan | Teknologi | Catatan |
|---|---|---|
| Framework | Laravel 12 (PHP 8.2+) | Routing, Eloquent, validation, storage |
| Database | MySQL / MariaDB (XAMPP) | Nama DB: `khitan_invitation`, charset `utf8mb4_unicode_ci` |
| Frontend | Blade + Tailwind CSS v4 | Build via Vite; hanya untuk halaman platform (landing/katalog/admin/customer) |
| Aset template undangan | CSS + JS vanilla **asli** | Disajikan statis dari `public/templates/{tema}/` — tidak diproses Vite agar perilaku QA-tested tidak berubah |
| Storage | Disk `public` Laravel | `storage:link` → foto galeri, thumbnail, bukti bayar, audio |
| Auth | Laravel Breeze (Blade stack) | Login/register/reset siap pakai, lalu dikustomisasi + kolom `role` |

## 2. Pola Arsitektur

```
HTTP Request
  → Middleware (auth, role:admin|customer)
  → FormRequest (validasi, otorisasi)
  → Controller (tipis: hanya orchestrasi)
  → Service (logika bisnis, bisa dipakai lintas area)
  → Model / Eloquent (Query Builder berparameter — TANPA raw SQL)
  → Blade View (auto-escape {{ }}) → Response
```

**Aturan ketat:**
- Controller **tidak** berisi query/logika bisnis — maksimal 1 panggilan service + return view/redirect.
- Semua validasi lewat **FormRequest** (bukan `$request->validate()` di controller) agar reusable & teruji.
- Service adalah satu-satunya tempat logika bisnis; dipakai ulang oleh admin & customer.
- Dilarang `DB::statement()` dengan string concat — selalu binding parameter.

## 3. Struktur Folder (target final)

```
khitan-invitation/
├── docs/                          ← dokumentasi (folder ini)
├── template-source/               ← file statis legacy (index.html, css/, js/, data/)
│   └── khitan-classic/            ← sumber porting ke Blade (Fase 2)
├── app/
│   ├── Models/                    User, Category, Template, Invitation,
│   │                              InvitationGuest, GalleryPhoto, Order, Setting
│   ├── Services/
│   │   ├── InvitationRenderer.php     susun config → render tema Blade
│   │   ├── GuestService.php           import CSV (fgetcsv), token uuid, statistik
│   │   ├── BroadcastService.php       susun pesan WA personal (placeholder)
│   │   ├── OrderService.php           buat order, kode unik, verifikasi, aktivasi
│   │   └── SettingService.php         baca/simpan settings + cache
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Public/                Landing, Catalog, Template, Invitation, Preview
│   │   │   ├── Auth/                  (Breeze + kustomisasi role)
│   │   │   ├── Customer/              Dashboard, Order, InvitationData, Gallery,
│   │   │   │                          Guest, Broadcast, Publish
│   │   │   └── Admin/                 Dashboard, Category, Template, Invitation,
│   │   │                              Order, Customer, Setting
│   │   ├── Middleware/                EnsureRole.php
│   │   └── Requests/                  Admin/, Customer/, Public/
│   └── Policies/                  InvitationPolicy, OrderPolicy
├── resources/views/
│   ├── layouts/                   public.blade, customer.blade, admin.blade
│   ├── components/                x-input, x-select, x-textarea, x-switch, x-image-upload…
│   ├── public/                    landing, katalog, detail-template, auth pages
│   ├── customer/                  dashboard, order, editor (tab per grup), tamu
│   ├── admin/                     dashboard, CRUD semua resource, settings
│   └── templates/
│       └── khitan-classic/
│           └── index.blade.php    ← hasil port index.html (tetap 1 file)
├── public/templates/khitan-classic/
│   ├── css/style.css              ← asli (sudah QA), plus css/generate.css jika perlu
│   ├── js/app.js                  ← asli
│   └── assets/                    img/, audio/ asli
├── routes/web.php                 semua route publik + auth
├── routes/admin.php, routes/customer.php
└── vite.config.js
```

## 4. Service Inti & Tanggung Jawab

| Service | Metode kunci | Tanggung jawab |
|---|---|---|
| `InvitationRenderer` | `render(Invitation, ?InvitationGuest)` | Bangun array config (data JSON + galeri dari tabel + URL aset + guest) → return view `templates.{folder_path}.index` |
| `GuestService` | `importCsv(file, invitation)`, `regenerateToken(guest)` | Parse `fgetcsv()`, validasi nama ≤60, normalisasi `08…`→`62…`, dedupe, `Str::uuid()` |
| `BroadcastService` | `buildMessage(template, guest, invitation)` | Isi placeholder `{nama} {anak} {tanggal} {waktu} {lokasi} {host} {link}` → URL `wa.me` |
| `OrderService` | `create(user, template)`, `verify(order, admin)`, `reject(...)` | Invoice `INV-YYYYMMDD-XXXX`, nominal unik (+3 digit), aktivasi undangan draft saat paid |
| `SettingService` | `get(key, default)`, `set(key, value)` | Cache 1 jam; dipakai rekening, WA admin, branding |

## 5. Middleware & Otorisasi

- `auth` — bawaan Breeze.
- `role:admin` / `role:customer` — custom middleware `EnsureRole` membaca `users.role`.
- Route group admin: `prefix('admin')->name('admin.')->middleware(['auth','role:admin'])`.
- Route group customer: `prefix('app')->name('customer.')->middleware(['auth','role:customer'])`.
- **Policy**: `InvitationPolicy` (owner atau admin boleh lihat/edit; publish hanya owner), `OrderPolicy` (owner atau admin).

## 6. Blade & Tailwind CSS v4

- `resources/css/app.css`: `@import "tailwindcss";`
- `vite.config.js`: plugin `@tailwindcss/vite`, input `resources/css/app.css`, `resources/js/app.js`.
- Palet platform mengikuti identitas template: **hijau emerald** `#0f5132` (primary) + **emas** `#c9a227` (aksen) + netral krem/putih.
- Komponen form wajib dipakai agar konsisten: `x-input`, `x-select`, `x-textarea`, `x-switch`, `x-image-upload`, `x-badge`, `x-confirm-delete` (modal konfirmasi).

## 7. Storage & Aturan File

| Jenis | Path disk public | Validasi (FormRequest) |
|---|---|---|
| Thumbnail template | `templates/{slug}/thumbnail.jpg` | image, mimes jpg/png/webp, max 1 MB, rasio disarankan 3:4 |
| Foto galeri undangan | `invitations/{id}/gallery/{hash}.jpg` | mimes jpg/png/webp, max 2 MB, maks 20 foto/undangan |
| Latar section (2 foto) | `invitations/{id}/backgrounds/` | sama seperti galeri |
| Audio musik | `invitations/{id}/audio/{hash}.mp3` | mimes mp3, max 8 MB |
| Bukti bayar | `orders/{invoice}/proof.jpg` | mimes jpg/png/pdf, max 2 MB |

Jalankan `php artisan storage:link` setelah setup. Nama file disimpan `Str::random(40)` + ekstensi asli (hash name, bukan nama asli upload).

## 8. Konvensi Kode

- Route name: `public.catalog`, `customer.invitation.edit`, `admin.order.verify` (dot-case).
- DB: snake_case; kelas PHP: studly; variabel: camelCase; teks UI: **Bahasa Indonesia**.
- Commit: `feat(admin): verifikasi order`, `fix(renderer): kode unik duplikat`, `docs: …`.
- Semua tanggal kolom DB disimpan sesuai konvensi Laravel; `event.dateISO` pada data JSON **wajib** memuat offset `+07:00` (WIB) karena dikonsumsi `app.js` asli untuk countdown.

## 9. Lingkungan Pengembangan (XAMPP)

- Akses via virtual host ke folder `public/` (disarankan) **atau** `http://localhost/khitan-invitation/public`.
- `.env` inti:
  ```env
  APP_NAME=KhitanInvitation
  APP_URL=http://localhost/khitan-invitation/public
  APP_LOCALE=id
  APP_TIMEZONE=Asia/Jakarta
  DB_CONNECTION=mysql
  DB_HOST=127.0.0.1
  DB_PORT=3306
  DB_DATABASE=khitan_invitation
  DB_USERNAME=root
  DB_PASSWORD=
  FILESYSTEM_DISK=public
  ```
- Composer & Node hanya untuk development; runtime produksi nanti cukup PHP (lihat 08-KEAMANAN-QA §Deployment).

