# 04 · Spec Admin Dashboard

> Semua halaman memakai layout `layouts/admin`: sidebar kiri (desktop) / bottom sheet (mobile), topbar dengan nama admin + logout, palet emerald `#0f5132` + aksen emas. Semua aksi mutasi wajib `@csrf` + modal konfirmasi (`x-confirm-delete`).

## 1. Dashboard (`/admin`)

**Kartu statistik (baris atas):**
| Kartu | Query |
|---|---|
| Pendapatan bulan ini | SUM `orders.amount` WHERE `status=paid` AND `paid_at` bulan ini |
| Order menunggu verifikasi | COUNT `orders` WHERE `status=pending` (+ badge merah di sidebar) |
| Undangan aktif | COUNT `invitations` WHERE `status=published` |
| Customer baru bulan ini | COUNT `users` WHERE role=customer AND bulan ini |
| Pengerjaan aktif (assisted) | COUNT `orders` WHERE `setup_mode=assisted` AND `status=paid` AND `work_status != completed` |

**Baris kedua:**
- Tabel "Perlu Verifikasi" (order pending terbaru 5): invoice, customer, template, nominal unik, waktu, tombol → detail.
- Tabel "Undangan Terbaru" (5): judul, pemilik, template, status badge, tautan publik.
- Tabel "Pengerjaan Aktif" (order assisted yang dibayar): customer, template, badge `work_status`, tombol → antrean pengerjaan.
- Grafik batang sederhana pendapatan 6 bulan (CSS/Tailwind saja — tanpa library berat).

## 2. Kategori (`/admin/kategori`)

CRUD standar. Kolom tabel: nama, slug, jumlah template, aktif, urutan, aksi.
Form: `name` (required, max 80) → slug otomatis; `description`; `icon`; `sort_order`; `is_active` (switch).
Validasi: `slug` unique; hapus kategori ditolak bila masih punya template aktif (pesan: pindahkan/arsipkan template dulu).

## 3. Template (`/admin/template`) — halaman paling penting

**Index:** kartu grid (thumbnail, nama, kategori, harga/coret, badge: Aktif/Nonaktif · Featured · Trial) + tombol ubah/nonaktifkan.

**Form create/edit:**
| Field | Tipe | Validasi |
|---|---|---|
| Kategori | select | required, exists |
| Nama | text | required, max 120 |
| Slug | text (auto) | unique, format kecil-tanda-hubung |
| Deskripsi | textarea | max 2000 |
| Harga | number | required, min 0 |
| Harga promo | number | nullable, < harga |
| Thumbnail | file | mimes jpg/png/webp, max 1 MB |
| Folder tema | select dari folder `resources/views/templates/*` | required — mencegah typo folder |
| Flag | switch | aktif, featured, trial gratis |
| Urutan | number | min 0 |

**Editor `settings_schema`** (tab terpisah): textarea JSON dengan:
- validasi `json` + struktur minimal (`groups[].id/label/fields[]`) via custom rule;
- tombol "Uji Render Schema" — menampilkan form editor seperti yang akan dilihat customer (read-only preview);
- fallback aman: bila schema tidak valid, template tetap jalan dengan schema bawaan tema.

**Pasang/Update Tema dari ZIP** (panel di halaman create — `admin.templates.zip-install`, `admin.templates.theme-destroy`):

Kontrak arsip:
| Bagian | Isi | Aturan |
|---|---|---|
| `template.json` | manifest: `folder`, `name`, `version`, `description` (opsional), `defaults` (objek default `window.INVITATION`), `settings_schema` (opsional) | wajib; folder `[a-z0-9-]` 2–40; versi `x.y[.z]`; schema divalidasi `ValidSettingsSchema` |
| `views/` | `index.blade.php` + partial `*.blade.php` | hanya `*.blade.php`; dilarang `@php`, `{!!`, `<?php`, `<?=` (scan case-insensitive) |
| `public/` | aset statis (css/js/img/font/audio/video) | whitelist ekstensi; `.php`, `.phtml`, `.htaccess`, `web.config`, dotfile ditolak |
| `README.md` | opsional | — |

ZIP dengan satu folder induk dinormalisasi otomatis. Batas (`config/platform.php` → `theme_zip.*`): ZIP ≤ 20 MB, hasil ekstrak ≤ 40 MB, ≤ 500 file.

Alur:
- **Pasang** (folder `views/templates/{folder}` belum ada) → ekstrak per-entri ke staging `storage/app/theme-install/{acak}` + validasi penuh (anti zip-slip, anti symlink, anti dotfile) → salin ke folder aplikasi → `view:clear` → otomatis buat baris Template **draft** (`is_active=false`, kategori urut pertama, harga 0, `settings_schema` manifest) → arahkan ke form edit.
- **Update** (folder ada + punya `template.json` + versi manifest **lebih baru**) → backup `views/` + `public/` lama ke `storage/app/theme-backup/{folder}/` → ganti isi → sinkronkan `settings_schema` + `description` ke **semua** baris Template ber-folder sama; `name/slug/price/discount_price/is_active/is_featured/is_free_trial/thumbnail_path` tidak disentuh. Gagal di tengah → backup di-restore (rollback).
- **Ditolak**: folder dilindungi (`theme_zip.protected_folders`, default `khitan-classic`), folder tema dev/git (tanpa `template.json`), versi sama/lebih lama.
- **Hapus tema** `DELETE /admin/template/tema/{folder}` (tombol di panel daftar tema ZIP): ditolak bila masih ada baris Template memakai folder (soft-deleted tidak dihitung); menghapus views + aset + backup; ditolak untuk tema dilindungi/git.
- Default `window.INVITATION` tema ZIP dibaca dari `template.json` (`ThemeDefaults`, cache `theme-defaults-{folder}`) — **tanpa file PHP di ZIP**, aman untuk rilis `config:cache` tanpa SSH (README §5). Bila `config/templates/{folder}.php` ada, config PHP tetap menang.
- Dropdown "Folder Tema" memberi label versi manifest + `(belum terdaftar)` untuk folder yang belum punya baris Template (`ThemeLocator::options()`).

## 4. Undangan (`/admin/undangan`)

**Index:** filter status (tabs), pencarian (slug/judul/pemilik). Kolom: judul, pemilik, template, status badge, views, kadaluarsa, aksi (lihat).
**Show:** panel kiri = data ringkas per grup — **dapat diedit admin** (reuse editor customer, lihat §5b — dibutuhkan jalur "dibantu admin"); panel kanan = keamanan & aksi:
- **Force publish / Unpublish** (konfirmasi + catatan audit opsional),
- **Set kadaluarsa** (date picker),
- **Hapus** (soft delete; hanya bila tak ada order paid aktif),
- tautan pratinjau (signed URL) & tautan publik.

## 5. Order & Verifikasi Pembayaran (`/admin/order`)

**Index tab:** `Pending` (default) · `Dibayar` · `Ditolak` · `Kadaluarsa`. Kolom: invoice, waktu, customer (+WA), template, nominal unik, bukti (✓/–), aksi.

**Show (halaman verifikasi):**
1. Info order + nominal unik `unique_amount` dicetak besar (untuk dicocokkan m-banking).
2. Bukti transfer inline (img/pdf) + waktu upload.
3. Rekening tujuan (dari settings) + catatan customer.
4. **Aksi:**
   - `Verifikasi` → konfirmasi modal "Pastikan nominal & pengirim cocok dengan mutasi" → `status=paid`, `paid_at=now`, aktivasi undangan (draft tetap draft, tapi **aktif/dibuka**; trial/paid langsung bisa diedit penuh), toast sukses.
   - `Tolak` → wajib `admin_note` (mis. "Bukti tidak jelas / nominal tidak cocok") → `status=cancelled`; customer melihat alasan di `/app/order/{id}`.
5. Audit: simpan `verified_by` (id admin) + waktu (kolom tambahan atau activity log sederhana).

## 5b. Antrean Pengerjaan "Dibantu Admin" (`/admin/pengerjaan`)

Untuk order `setup_mode=assisted` yang sudah `paid`. Menu sidebar baru "Pengerjaan" (badge jumlah aktif).

**Index:** tabel/kartu order assisted: invoice, customer (+WA), template, badge `work_status`, brief terisi?, tenggat (`paid_at` + 24 jam kerja), tombol "Kerjakan".

**Show (halaman kerja)** — layout 2 kolom:
- **Kiri — brief customer**: jawaban formulir terstruktur (`order_briefs.answers`), preferensi copywriting (`style_notes`), catatan foto, tombol "Hubungi via WA" (`wa.me` ke customer).
- **Kanan — editor undangan**: komponen editor yang sama milik customer (grup dari `settings_schema`, galeri, musik) — admin menyetel `invitations.data` langsung; penyimpanan per grup & validasi identik dengan editor customer. Halaman `/admin/undangan/{id}/edit` + canvas pratinjau langsung sama dengan editor customer (autosave debounced → pratinjau `admin.invitations.preview` role:admin, isPreview/noindex).

**Alur status (`orders.work_status`):**
1. Verifikasi order (§5) → undangan aktif-diedit; admin klik **"Mulai Kerjakan"** → `in_progress` (brief terkunci dari edit customer).
2. Selesai menyetel → **"Selesai & Minta Review"** → `awaiting_review` → customer menerima banner di `/app` + tombol pratinjau draft.
3. Customer publish sendiri setelah puas (revisi kecil via editor/WA) → `completed` otomatis saat undangan `published`.
Badge: `in_progress`=kuning, `awaiting_review`=biru, `completed`=hijau. Antrean diurutkan `paid_at` ASC.

## 5c. Chat Pelanggan (`/admin/chat`)

Antrean live chat per pesanan (docs/07 §2b). Menu sidebar **"Chat"** + badge merah pesan customer (fase live) yang belum dibaca — fase bot dijawab asisten otomatis, tidak mengganggu admin.

**Index:** tabel percakapan: kode order + template, customer (nama/WA), potongan pesan terakhir, badge fase (Asisten=amber / Langsung=hijau) + counter belum-dibaca, aktivitas terakhir. Urut `last_message_at` DESC, paginate 15.

**Show:** percakapan berupa bubble (customer kiri putih, asisten kiri berlabel, balasan admin kanan hijau), kartu konteks pesanan (template, mode, status, nominal unik bila pending), tombol ke halaman verifikasi order, form balasan (maks 1000 karakter). Membuka halaman menandai pesan customer terbaca; membalas mengunci fase "Langsung" (bot berhenti membalas). Polling JSON 5 detik untuk pesan masuk baru (`admin.chat.fetch`).

## 6. Customer (`/admin/customer`)

Tabel: nama, email, WA, terdaftar, jumlah undangan, jumlah order paid, status, aksi.
Aksi:
- **Blokir/Buka** (`toggle`): `is_active=false` → middleware auth menolak login dengan pesan ramah; undangan published miliknya **tetap berjalan** sampai expired (grandfathered).
- Lihat detail (read-only): daftar undangan + order.
- Tidak ada reset password dari admin di fase ini (flow reset email sudah cukup) — catatan untuk fase lanjut: kirim tautan reset manual via WA.

## 7. Pengaturan (`/admin/pengaturan`)

Grup & key (disimpan tabel `settings`, dibaca `SettingService`):

| Grup | Key | Tipe |
|---|---|---|
| General | `site.name`, `site.logo`, `site.meta_description`, `service.assisted_fee` (biaya "dibantu tim", default 50000; 0 = gratis) | text/image/textarea/number |
| Kontak | `contact.wa_admin` (62…), `contact.email`, `contact.instagram` | text |
| Pembayaran | `payment.bank_name`, `payment.account`, `payment.holder`, `payment.instruction`, `payment.expire_hours` (default 24) | text/textarea/number |

Form per grup disimpan satu tombol "Simpan Grup"; tipe image memakai `x-image-upload` ke disk public (`settings/`).
Cache `SettingService` wajib di-flush saat update.

## 8. UX Standar Seluruh Halaman Admin

- **Empty state** berilustrasi + CTA (mis. "Belum ada template — buat pertama").
- **Toast** sukses/gagal setelah aksi (ARIA `role=status`).
- **Pagination** 15/baris; filter tetap di query string (shareable).
- **Konfirmasi** sebelum semua aksi destruktif; dilarang hard delete massal.
- **Badge status** konsisten: draft=abu, pending=kuning, published=hijau, expired=merah, cancelled=merah muda.
- Semua tabel responsif: berubah jadi kartu bertumpuk di < 640px.
- Sidebar menandai halaman aktif; nomor badge untuk order pending.
- Topbar admin `sticky top-0`; footer aplikasi ramping `sticky bottom-0` (layout customer full, layout admin versi mobile) — header & footer selalu terlihat, hanya konten yang menggulir, konsisten dengan panel chat.
- Keyboard: semua aksi reachable via Tab; modal menutup dengan Esc; focus ter-trap saat modal terbuka.

## 9. Keamanan Khusus Admin

- Middleware `role:admin` di seluruh grup; policy pada objek milik customer.
- FormRequest untuk SEMUA validasi termasuk upload (MIME + ukuran — lihat dokumen 08).
- `settings_schema` diterima sebagai JSON **dari admin** tapi tetap divalidasi struktur; tidak pernah di-echo mentah ke HTML customer.
- Log aksi sensitif (verifikasi, tolak, force publish, mulai/selesai pengerjaan assisted) — minimal kolom `verified_by`, `admin_note`, timestamp.

