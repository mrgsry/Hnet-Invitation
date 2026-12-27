# 03 · Route Matrix

> File route: `routes/web.php` (publik + auth), `routes/customer.php`, `routes/admin.php` (di-load dari `bootstrap/app.php` Laravel 12).
> Konvensi: semua view memakai `x-` component; semua form mutasi wajib `@csrf`.

## 1. Route Publik (tanpa login)

| Method | URI | Nama Route | Controller@method | Keterangan |
|---|---|---|---|---|
| GET | `/` | `public.landing` | `Public\LandingController` | Landing page: hero, template unggulan, cara kerja, FAQ |
| GET | `/katalog` | `public.catalog` | `Public\CatalogController@index` | Grid template; filter `?kategori=`, `?q=`, `?urut=terbaru\|populer\|harga` |
| GET | `/template/{template:slug}` | `public.template.show` | `Public\TemplateController@show` | Detail template + preview live |
| GET | `/preview/{template:slug}` | `public.template.preview` | `Public\TemplateController@preview` | Render undangan contoh (demo seeder), header minimal, `noindex` |
| GET | `/{slug}` | `public.invitation.show` | `Public\InvitationController@show` | **Undangan ter-publish** (jalan di slot paling akhir agar tidak menabrak route lain) |
| GET | `/{slug}/t/{token}` | `public.invitation.guest` | `Public\InvitationController@guest` | Link personal tamu — tamu disapa namanya |
| GET | `/undangan-tidak-tersedia` | `public.invitation.unavailable` | halaman 404 ramah | Fallback undangan expired/draft |

Aturan penting: route catch-all `/{slug}` didaftarkan **paling bawah**; controller wajib memastikan slug tidak menabrak reserved words (`katalog`, `template`, `preview`, `login`, `register`, `admin`, `app`, dst. — simpan daftar di config `reserved_slugs`).

## 2. Route Auth (Breeze + kustomisasi)

| Method | URI | Nama Route | Keterangan |
|---|---|---|---|
| GET/POST | `/register` | `register` | Registrasi customer (role otomatis `customer`); + field nama & WA |
| GET/POST | `/login` | `login` | Setelah login: admin → `/admin`, customer → `/app` |
| POST | `/logout` | `logout` | — |
| GET/POST | `/forgot-password`, `/reset-password/{token}` | `password.*` | Bawaan Breeze |

Middleware `EnsureRole` melempar 403 bila role salah; customer yang mencoba `/admin` diarahkan ke `/app` dengan pesan.

## 3. Route Customer (`/app`, middleware `auth` + `role:customer`, prefix name `customer.`)

| Method | URI | Nama Route | Controller@method | Keterangan |
|---|---|---|---|---|
| GET | `/app` | `customer.dashboard` | `Customer\DashboardController` | Daftar undangan milik customer + status + progres |
| GET | `/app/pesan/{template:slug}` | `customer.order.create` | `Customer\OrderController@create` | Form order (pilihan mode layanan, judul undangan, catatan) + ringkasan harga |
| POST | `/app/pesan/{template:slug}` | `customer.order.store` | `Customer\OrderController@store` | Buat order (`setup_mode`: self/assisted) + undangan `draft` (trial: langsung aktif) |
| GET | `/app/order/{order}/brief` | `customer.order.brief.show` | `Customer\OrderBriefController@show` | **Formulir brief** (khusus `setup_mode=assisted`) — pertanyaan dari `settings_schema` + preferensi copywriting |
| POST | `/app/order/{order}/brief` | `customer.order.brief.store` | `Customer\OrderBriefController@store` | Simpan/ubah jawaban brief (bisa bertahap, terkunci saat admin mulai mengerjakan) |
| GET | `/app/order` | `customer.order.index` | `Customer\OrderController@index` | Riwayat order + status + instruksi bayar |
| GET | `/app/order/{order}` | `customer.order.show` | `Customer\OrderController@show` | Detail order: nominal unik, rekening, upload bukti |
| POST | `/app/order/{order}/bukti` | `customer.order.proof` | `Customer\OrderController@uploadProof` | Upload bukti transfer (FormRequest MIME) |
| GET | `/app/order/{order}/chat/fetch` | `customer.chat.fetch` | `Customer\ChatController@fetch` | Polling JSON pesan chat (`?after=id`), tandai terbaca |
| POST | `/app/order/{order}/chat` | `customer.chat.store` | `Customer\ChatController@store` | Kirim pesan (maks 1000, throttle 20/menit) |
| POST | `/app/order/{order}/chat/admin` | `customer.chat.handoff` | `Customer\ChatController@handoff` | Minta sambungan admin → fase `live` |
| GET | `/app/undangan/{invitation}` | `customer.invitation.show` | `Customer\InvitationController@show` | Ringkasan undangan + aksi cepat |

### Editor Undangan (bagian inti area customer)

| Method | URI | Nama Route | Controller@method | Keterangan |
|---|---|---|---|---|
| GET | `/app/undangan/{invitation}/edit` | `customer.invitation.edit` | `Customer\InvitationDataController@edit` | Editor multi-tab (grup dari `settings_schema`) |
| PUT | `/app/undangan/{invitation}/data` | `customer.invitation.update` | `Customer\InvitationDataController@update` | Simpan satu grup data (merge JSON) |
| GET | `/app/undangan/{invitation}/galeri` | `customer.gallery.index` | `Customer\GalleryController@index` | Grid foto + upload + urutkan + pilih 2 latar |
| POST | `/app/undangan/{invitation}/galeri` | `customer.gallery.store` | `Customer\GalleryController@store` | Upload multi (maks 20 total) |
| DELETE | `/app/undangan/{invitation}/galeri/{photo}` | `customer.gallery.destroy` | `Customer\GalleryController@destroy` | Hapus foto (file ikut terhapus) |
| POST | `/app/undangan/{invitation}/galeri/urutkan` | `customer.gallery.reorder` | `Customer\GalleryController@reorder` | Simpan urutan (array id) |
| POST | `/app/undangan/{invitation}/musik` | `customer.audio.store` | `Customer\GalleryController@storeAudio` | Upload mp3 (maks 8 MB) |

### Tamu & Broadcast

| Method | URI | Nama Route | Controller@method | Keterangan |
|---|---|---|---|---|
| GET | `/app/undangan/{invitation}/tamu` | `customer.guest.index` | `Customer\GuestController@index` | Tabel tamu: nama, link, WA, status kirim |
| POST | `/app/undangan/{invitation}/tamu` | `customer.guest.store` | `Customer\GuestController@store` | Tambah tamu manual (nama + WA) |
| POST | `/app/undangan/{invitation}/tamu/impor` | `customer.guest.import` | `Customer\GuestController@import` | Import CSV via `fgetcsv()` → laporan per baris |
| DELETE | `/app/undangan/{invitation}/tamu/{guest}` | `customer.guest.destroy` | `Customer\GuestController@destroy` | Hapus tamu |
| POST | `/app/undangan/{invitation}/tamu/{guest}/token` | `customer.guest.retoken` | `Customer\GuestController@regenerateToken` | Reset token (link lama mati) |
| GET | `/app/undangan/{invitation}/broadcast` | `customer.broadcast.index` | `Customer\BroadcastController@index` | Editor pesan WA + preset + preview per tamu |
| POST | `/app/undangan/{invitation}/broadcast/links` | `customer.broadcast.links` | `Customer\BroadcastController@links` | JSON daftar `wa.me` siap kirim (rate limit 30/menit) |
| POST | `/app/undangan/{invitation}/tamu/tandai-terkirim` | `customer.guest.markSent` | `Customer\GuestController@markSent` | Tandai `is_sent` massal (array id) |
| GET | `/app/undangan/{invitation}/tamu/ekspor` | `customer.guest.export` | `Customer\GuestController@export` | Ekspor CSV (nama, WA, link, status) |

### Pratinjau & Publish

| Method | URI | Nama Route | Controller@method | Keterangan |
|---|---|---|---|---|
| GET | `/app/undangan/{invitation}/pratinjau` | `customer.invitation.preview` | `Customer\InvitationController@preview` | Render draft (signed URL opsional), `noindex` |
| POST | `/app/undangan/{invitation}/publish` | `customer.invitation.publish` | `Customer\PublishController` | Validasi kelengkapan → `published`, set `expires_at` |
| POST | `/app/undangan/{invitation}/unpublish` | `customer.invitation.unpublish` | `Customer\PublishController` | Kembali ke `draft` |

## 4. Route Admin (`/admin`, middleware `auth` + `role:admin`, prefix name `admin.`)

| Method | URI | Nama Route | Controller@method | Keterangan |
|---|---|---|---|---|
| GET | `/admin` | `admin.dashboard` | `Admin\DashboardController` | Statistik + antrean verifikasi + aktivitas terbaru |
| GET/POST | `/admin/kategori` … | `admin.categories.*` | `Admin\CategoryController` | CRUD standar (index, create, store, edit, update, destroy) |
| GET/POST | `/admin/template` … | `admin.templates.*` | `Admin\TemplateController` | CRUD + upload thumbnail + editor `settings_schema` (textarea JSON + validasi) |
| POST | `/admin/template/zip-install` | `admin.templates.zip-install` | `Admin\TemplateController@zipInstall` | Pasang/update tema dari ZIP (manifest + views + public; validasi keamanan penuh — docs/04 §3) |
| DELETE | `/admin/template/tema/{folder}` | `admin.templates.theme-destroy` | `Admin\TemplateController@themeDestroy` | Hapus tema hasil pasang ZIP (ditolak bila dipakai Template / folder dilindungi) |
| GET | `/admin/undangan` | `admin.invitations.index` | `Admin\InvitationController@index` | Filter status/pencarian slug/pemilik |
| GET | `/admin/undangan/{invitation}` | `admin.invitations.show` | `Admin\InvitationController@show` | Detail data + aksi: force publish/unpublish/expire |
| GET | `/admin/order` | `admin.orders.index` | `Admin\OrderController@index` | Tab: Pending / Dibayar / Dibatalkan / Kadaluarsa |
| GET | `/admin/order/{order}` | `admin.orders.show` | `Admin\OrderController@show` | Bukti transfer + nominal unik |
| POST | `/admin/order/{order}/verifikasi` | `admin.orders.verify` | `Admin\OrderController@verify` | `pending→paid` → aktivasi undangan |
| POST | `/admin/order/{order}/tolak` | `admin.orders.reject` | `Admin\OrderController@reject` | Wajib isi `admin_note` |
| GET | `/admin/pengerjaan` | `admin.works.index` | `Admin\WorkController@index` | **Antrean pengerjaan** order assisted yang dibayar (§5b dokumen 04) |
| GET | `/admin/pengerjaan/{order}` | `admin.works.show` | `Admin\WorkController@show` | Brief customer + editor undangan |
| POST | `/admin/pengerjaan/{order}/mulai` | `admin.works.start` | `Admin\WorkController@start` | `work_status=in_progress` (brief terkunci) |
| POST | `/admin/pengerjaan/{order}/selesai` | `admin.works.complete` | `Admin\WorkController@complete` | `work_status=awaiting_review` → customer diminta review |
| GET | `/admin/undangan/{invitation}/edit` | `admin.invitations.edit` | `Admin\InvitationDataController@edit` | Admin menyetel data undangan (reuse editor customer) |
| PUT | `/admin/undangan/{invitation}/data` | `admin.invitations.update` | `Admin\InvitationDataController@update` | Simpan grup data (merge JSON, validasi sama dengan customer) |
| GET | `/admin/customer` | `admin.customers.index` | `Admin\CustomerController@index` | Daftar customer + jumlah undangan |
| POST | `/admin/customer/{user}/toggle` | `admin.customers.toggle` | `Admin\CustomerController@toggle` | Blokir/buka blokir |
| GET/POST | `/admin/pengaturan` | `admin.settings.*` | `Admin\SettingController` | Grup: General, Kontak, Pembayaran |
| GET | `/admin/chat` | `admin.chat.index` | `Admin\ChatController@index` | Antrean chat per pesanan + badge belum dibaca |
| GET | `/admin/chat/{conversation}` | `admin.chat.show` | `Admin\ChatController@show` | Percakapan + konteks pesanan; tandai terbaca |
| GET | `/admin/chat/{conversation}/fetch` | `admin.chat.fetch` | `Admin\ChatController@fetch` | Polling JSON pesan baru (`?after=id`) |
| POST | `/admin/chat/{conversation}` | `admin.chat.store` | `Admin\ChatController@store` | Balas customer → fase `live` |

## 5. Scheduler (routes/console.php → `Schedule`)

| Perintah | Jadwal | Aksi |
|---|---|---|
| `orders:expire` | Harian 00:05 | Order `pending` > 24 jam → `expired` |
| `invitations:expire` | Harian 00:10 | Undangan `published` dengan `expires_at` lewat → `expired` |
| `works:remind` | Harian 09:00 | Order assisted `awaiting_review` > 7 hari → pengingat review ke customer |

## 6. Rate Limiting (Laravel `RateLimiter`)

| Endpoint | Batas |
|---|---|
| `login`, `register`, `forgot-password` | 5/menit per IP |
| `customer.broadcast.links` | 30/menit per user |
| `customer.gallery.store`, `customer.audio.store` | 20/menit per user |
| `customer.guest.import` | 10/menit per user |
| `customer.chat.store`, `customer.chat.handoff`, `admin.chat.store` | 20/menit per user |

