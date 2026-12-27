# 02 · Skema Database

> DB: `khitan_invitation` (utf8mb4_unicode_ci) · Mesin: InnoDB · Semua tabel punya `id` BIGINT PK auto-increment & `timestamps()`.
> Aturan: hanya Eloquent/Query Builder berparameter; dilarang raw SQL tanpa binding.

## 1. Peta Relasi (ERD Ringkas)

```
users 1──∞ orders ∞──1 templates ∞──1 categories
  │              │
  │              ├──1 invitations ∞──1 templates (juga)
  │              └──0..1 order_briefs (brief jalur dibantu admin)
  │                    │
  │                    ├──∞ invitation_guests
  │                    ├──∞ gallery_photos
  │                    └──∞ rsvp_messages (fase lanjut)
  └──∞ invitations (owner)
settings (berdiri sendiri, key-value)
```

## 2. Tabel `users`

| Kolom | Tipe | Ketentuan |
|---|---|---|
| name | VARCHAR(100) | not null |
| email | VARCHAR(150) | not null, **unique** |
| email_verified_at | TIMESTAMP | nullable |
| password | VARCHAR(255) | not null (bcrypt) |
| phone | VARCHAR(20) | nullable, format 62… |
| role | ENUM('admin','customer') | default 'customer' |
| is_active | BOOLEAN | default true; false = blokir login |

Index: `email` (unique), `role`.
Seeder wajib: 1 admin. **Tidak ada registrasi admin publik** — admin dibuat lewat seeder/CLI saja.

## 3. Tabel `categories`

| Kolom | Tipe | Ketentuan |
|---|---|---|
| name | VARCHAR(80) | mis. "Khitanan", "Aqiqah" |
| slug | VARCHAR(80) | **unique** |
| icon | VARCHAR(50) | nullable (nama ikon) |
| description | TEXT | nullable |
| sort_order | SMALLINT | default 0 |
| is_active | BOOLEAN | default true |

## 4. Tabel `templates` (katalog)

| Kolom | Tipe | Ketentuan |
|---|---|---|
| category_id | FK categories | ON DELETE RESTRICT |
| name | VARCHAR(120) | mis. "Khitan Classic — Hijau Emas" |
| slug | VARCHAR(140) | **unique** |
| folder_path | VARCHAR(120) | default 'khitan-classic' — nama folder tema di `views/templates/` & `public/templates/` |
| thumbnail | VARCHAR(255) | path disk public |
| description | TEXT | deskripsi penjualan |
| price | DECIMAL(12,2) | default 0 |
| discount_price | DECIMAL(12,2) | nullable; tampil harga coret |
| settings_schema | JSON | nullable — definisi form editor (lihat §9) |
| is_active | BOOLEAN | default true |
| is_featured | BOOLEAN | default false — tampil di landing |
| is_free_trial | BOOLEAN | default false — bisa diorder tanpa bayar |
| sort_order | SMALLINT | default 0 |

Index: `slug` unique, `category_id`, composite (`is_active`,`sort_order`).
**Soft delete** disarankan agar order lama tetap punya riwayat template.

## 5. Tabel `invitations` (inti)

| Kolom | Tipe | Ketentuan |
|---|---|---|
| template_id | FK templates | RESTRICT |
| user_id | FK users | CASCADE |
| order_id | FK orders | nullable, SET NULL |
| title | VARCHAR(160) | judul internal, mis. "Undangan Addar" |
| slug | VARCHAR(160) | **unique** — URL publik `/{slug}`; bentuk `{nama}-{random6}` |
| status | ENUM('draft','pending_review','published','expired') | default 'draft' |
| data | JSON | mirror `config.js` — lihat §8 |
| expires_at | DATETIME | nullable — diisi saat publish (H+30) |
| published_at | DATETIME | nullable |
| view_count | BIGINT | default 0 |
| is_portfolio | BOOLEAN | default false — admin menandai undangan `published` untuk dipajang di section **Portofolio** landing |

Index: `slug` unique, `user_id`, `template_id`, `status`, composite (`user_id`,`status`).

## 6. Tabel `invitation_guests`

| Kolom | Tipe | Ketentuan |
|---|---|---|
| invitation_id | FK invitations | ON DELETE CASCADE |
| name | VARCHAR(80) | not null, maks 60 karakter efektif |
| token | VARCHAR(64) | **unique** — `Str::uuid()` |
| wa_number | VARCHAR(20) | nullable, dinormalisasi 62… |
| is_sent | BOOLEAN | default false |
| sent_at | DATETIME | nullable |

Index: `token` unique, `invitation_id`, (`invitation_id`,`is_sent`).
Link personal: `/{slug}/t/{token}` → tamu disapa namanya (lihat dokumen 06).

## 7. Tabel `gallery_photos`, `orders`, `settings`, `rsvp_messages`

**gallery_photos** — `invitation_id` FK CASCADE, `path` VARCHAR(255), `mime` VARCHAR(50), `size_kb` SMALLINT, `sort_order` SMALLINT default 0. Index: (`invitation_id`,`sort_order`). Latar section memakai 2 baris dengan `sort_order` 901/902 ATAU kolom khusus — keputusan: simpan di `data.backgrounds` (bukan tabel) agar sederhana; tabel ini hanya galeri utama.

**orders** — `invoice_no` VARCHAR(30) **unique** (`INV-YYYYMMDD-XXXX`), `user_id` FK, `template_id` FK, `invitation_id` nullable FK, `amount` DECIMAL(12,2), `assisted_fee` DECIMAL(12,2) default 0 (biaya layanan dibantu tim; 0 bila self/Premium), `unique_amount` DECIMAL(12,2) nullable (nominal + kode 3 digit untuk pencocokan transfer), `setup_mode` ENUM('self','assisted') default 'self', `work_status` ENUM('in_progress','awaiting_review','completed') nullable (khusus assisted), `status` ENUM('pending','paid','cancelled','expired') default 'pending', `payment_method` VARCHAR(30) default 'transfer_manual', `payment_proof` VARCHAR(255) nullable, `customer_note` TEXT nullable, `admin_note` TEXT nullable, `verified_by` FK users nullable (admin verifikator), `paid_at` DATETIME nullable, `expires_at` DATETIME nullable (batas bayar 24 jam). Index: `user_id`, `status`, `invoice_no` unique, (`setup_mode`,`work_status`). Soft delete.

**order_briefs** — `order_id` FK orders UNIQUE ON DELETE CASCADE, `answers` JSON (jawaban formulir brief; grup pertanyaan mengikuti `settings_schema` tema), `style_notes` TEXT nullable (preferensi copywriting: gaya formal/santai/puisi + contoh kalimat), `photo_note` TEXT nullable, timestamps. Satu order maksimal satu brief; dapat diubah customer sampai `work_status=in_progress`.

**settings** — `key` VARCHAR(80) **unique**, `value` TEXT nullable, `type` ENUM('text','textarea','image','boolean') default 'text', `group` VARCHAR(40) default 'general' (grup: general, kontak, pembayaran). Dibaca lewat `SettingService` dengan cache 1 jam.

**rsvp_messages** (opsional, fase lanjut) — `invitation_id` FK CASCADE, `guest_name` VARCHAR(80), `attendance` ENUM('hadir','tidak_hadir','ragu'), `message` TEXT nullable.

## 8. Struktur `invitations.data` (JSON — mirror `data/config.js`)

Struktur ini **wajib 1:1** dengan struktur `window.INVITATION` agar `app.js` asli bekerja tanpa perubahan:

```json
{
  "child":     { "name": "Addar Quthni Poldi", "nickname": "Addar" },
  "parents":   { "father": "Nurhadi", "mother": "Nina Gustiana" },
  "event": {
    "type": "khitanan",
    "dateISO": "2027-01-02T08:00:00+07:00",
    "dayLabel": "Sabtu, 02 Januari 2027",
    "timeLabel": "08.00 – Selesai",
    "address": "di kediaman …",
    "addressDetail": "",
    "mapsUrl": "https://maps.app.goo.gl/…",
    "agenda": [ { "time": "07.00", "title": "Prosesi Khitan" } ],
    "dressCode": ""
  },
  "quote": "اَللَّهُمَّ …\n\nArtinya, …",
  "features": {
    "countdown": true, "music": true, "amplop": true, "rsvp": true,
    "gallery": true, "coverLock": true, "autoScroll": false
  },
  "amplop":  { "bank": "Bank Central Asia (BCA)", "account": "8420708964", "holder": "Nina Gustiana" },
  "gallery": { "folder": "/storage/invitations/12/gallery/", "photos": ["abc123.jpg", "def456.jpg"], "lazy": true },
  "backgrounds": { "photos": ["ghi789.jpg", "jkl012.jpg"] },
  "music":   { "src": "/storage/invitations/12/audio/musik.mp3" },
  "rsvp":    { "waNumber": "6282213943355", "message": "Assalamualaikum, saya hadir insya Allah…" },
  "sender":  { "host": "Keluarga Nurhadi & Nina Gustiana", "whatsappShare": true }
}
```

Catatan renderer (lihat dokumen 06):
- `gallery.photos` & `backgrounds.photos` **tidak diisi dari JSON** saat render — renderer menyusunnya dari tabel `gallery_photos` (galeri utama) dan `data.backgrounds` (2 path latar). `folder` juga disusun renderer.
- Field teks Arabic (`quote`) tetap **string biasa**; `app.js` asli yang memformat RTL/kaligrafi. Tidak pernah di-render pakai `{!! !!}`.

## 9. Struktur `templates.settings_schema` (JSON — mendefinisikan form editor customer)

```json
{
  "groups": [
    { "id": "anak", "label": "Anak & Orang Tua", "icon": "user", "fields": [
      { "key": "child.name",     "label": "Nama Lengkap Anak",  "type": "text", "required": true, "max": 80 },
      { "key": "child.nickname", "label": "Nama Panggilan",     "type": "text", "required": true, "max": 30 },
      { "key": "parents.father", "label": "Nama Ayah",          "type": "text", "max": 80 },
      { "key": "parents.mother", "label": "Nama Ibu",           "type": "text", "max": 80 }
    ]},
    { "id": "acara", "label": "Detail Acara", "icon": "calendar", "fields": [
      { "key": "event.type",       "label": "Jenis Acara", "type": "select", "options": ["khitanan","sunatan"] },
      { "key": "event.dateISO",    "label": "Tanggal Acara", "type": "date", "required": true },
      { "key": "event.timeLabel",  "label": "Label Jam", "type": "text", "max": 40 },
      { "key": "event.address",    "label": "Alamat", "type": "textarea", "required": true, "max": 300 },
      { "key": "event.addressDetail", "label": "Detail Alamat (opsional)", "type": "text", "max": 200 },
      { "key": "event.mapsUrl",    "label": "Link Google Maps", "type": "url", "required": true },
      { "key": "event.agenda",     "label": "Susunan Acara", "type": "repeatable",
        "item": { "time": { "type": "time", "label": "Jam" }, "title": { "type": "text", "label": "Kegiatan" } } },
      { "key": "event.dressCode",  "label": "Dress Code (opsional)", "type": "text", "max": 100 }
    ]},
    { "id": "doa",   "label": "Doa", "fields": [
      { "key": "quote", "label": "Teks Doa", "type": "textarea",
        "help": "Pisahkan teks Arab dan artinya dengan satu baris kosong. Blok berawalan \"Artinya\" otomatis bergaya arti." }
    ]},
    { "id": "fitur", "label": "Fitur", "fields": [
      { "key": "features.countdown", "label": "Countdown",       "type": "switch" },
      { "key": "features.music",     "label": "Musik Latar",     "type": "switch" },
      { "key": "features.amplop",    "label": "Amplop Digital",  "type": "switch" },
      { "key": "features.rsvp",      "label": "Tombol RSVP",     "type": "switch" },
      { "key": "features.gallery",   "label": "Galeri Foto",     "type": "switch" },
      { "key": "features.coverLock", "label": "Cover Terkunci",  "type": "switch" },
      { "key": "features.autoScroll","label": "Gulir Otomatis",  "type": "switch" }
    ]},
    { "id": "amplop", "label": "Amplop Digital", "fields": [
      { "key": "amplop.bank",    "label": "Bank",      "type": "text", "max": 60 },
      { "key": "amplop.account", "label": "No. Rekening", "type": "text", "max": 30 },
      { "key": "amplop.holder",  "label": "Nama Pemilik", "type": "text", "max": 80 }
    ]},
    { "id": "rsvp", "label": "RSVP & Penutup", "fields": [
      { "key": "rsvp.waNumber",      "label": "No. WA RSVP (62…)", "type": "text", "required": true, "max": 20 },
      { "key": "rsvp.message",       "label": "Pesan RSVP", "type": "textarea", "max": 200 },
      { "key": "sender.host",        "label": "Nama Keluarga Pengirim", "type": "text", "required": true, "max": 120 },
      { "key": "sender.whatsappShare", "label": "Tombol Bagikan WA", "type": "switch" }
    ]}
  ],
  "extras": ["galeri", "musik", "backgrounds"]
}
```

- Tipe field didukung: `text`, `textarea`, `select`, `switch`, `date`, `datetime-local`, `time`, `url`, `repeatable`.
- `extras` menandai bagian non-form (upload galeri, upload musik, pilih 2 latar) yang dirender khusus oleh editor customer.
- Tema baru cukup menyertakan `settings_schema` sendiri — platform tidak perlu diubah.

## 10. Urutan Migration & Seeder

Migration (urutan wajib mengikuti FK):

```
0001_create_users_table            (modifikasi bawaan: + role, phone, is_active)
0002_create_categories_table
0003_create_templates_table
0004_create_invitations_table      (+ is_portfolio)
0005_create_invitation_guests_table
0006_create_gallery_photos_table
0007_create_orders_table           (+ setup_mode, work_status, assisted_fee, verified_by)
0008_create_order_briefs_table
0009_create_settings_table
0010_create_rsvp_messages_table    (opsional, fase lanjut)
```

Seeder:

| Seeder | Isi |
|---|---|
| `AdminSeeder` | 1 akun admin (kredensial dari `.env`, wajib diganti saat login pertama) |
| `CategorySeeder` | Khitanan, Aqiqah, Pernikahan, Ulang Tahun |
| `KhitanClassicTemplateSeeder` | Template `khitan-classic` (aktif, featured) + template trial + thumbnail + `settings_schema` §9 |
| `DemoInvitationSeeder` | 1 undangan demo berstatus `published` berisi data contoh + foto galeri placeholder — dipakai preview katalog (`is_demo`, noindex) |
| `SettingSeeder` | nama situs, logo, WA admin, rekening bank, harga default, `service.assisted_fee` (biaya layanan dibantu tim) |

## 11. Edge Case yang Harus Ditangani

| Kasus | Penanganan |
|---|---|
| Slug bentrok | Regenerasi suffix acak hingga unik (maks 5 percobaan, lalu tambah timestamp) |
| Template dinonaktifkan padahal ada undangan aktif | Undangan lama tetap berjalan (grandfathered); template hanya hilang dari katalog & tak bisa dipesan baru |
| Order tidak dibayar > 24 jam | Scheduler ubah ke `expired` (berjalan harian); customer bisa membuat order ulang |
| `expires_at` undangan lewat | Scheduler ubah `published` → `expired`; data tidak dihapus, bisa perpanjang (fase lanjut) |
| Upload foto melebihi kuota 20 | Tolak dengan pesan jelas + tampilkan sisa kuota |
| CSV tamu berisi duplikat/baris rusak | Lewati + laporan per baris ("baris 3: nama kosong", "baris 7: duplikat") |
| Hapus template yang masih dipakai order/undangan | FK RESTRICT + soft delete template |
| JSON `data` rusak / field hilang | Renderer merge dengan nilai default per tema — field kosong tidak melempar error |
| Tamu mengakses undangan `draft`/`expired` | Tampilkan 404 (bukan 403, agar tidak membocorkan keberadaan undangan) |
| Kode unik nominal transfer duplikat | Loop generate sampai `unique_amount` belum dipakai order berstatus `pending` |
| Customer menghapus akun | Blokir (`is_active=false`) — jangan hard delete agar undangan aktif tetap berjalan sampai expired |

## 12. Live Chat (`chat_conversations`, `chat_messages`) — docs/07 §2b

| Tabel | Kolom penting |
|---|---|
| `chat_conversations` | `order_id` FK **unique** (1 percakapan per order, cascade delete), `user_id` FK, `status` enum(`bot`,`live`) default `bot`, `bot_exchanges` tinyint 0–3 (batas auto-responder), `admin_id` FK nullable (admin penanggap terakhir), `last_message_at` + index `status`, index `last_message_at` |
| `chat_messages` | `conversation_id` FK cascade, `sender_role` enum(`customer`,`bot`,`admin`) — dipaksa server, tidak dari input, `user_id` FK nullable (null = pesan bot), `body` varchar(1000), `read_at` nullable + index `(conversation_id, created_at)` dan `(conversation_id, sender_role, read_at)` |

Badge belum-dibaca admin hanya menghitung pesan `sender_role=customer` pada percakapan berstatus `live`.


