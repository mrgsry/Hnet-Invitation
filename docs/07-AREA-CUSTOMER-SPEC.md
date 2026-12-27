# 07 · Spec Area Customer (`/app`)

> Layout `layouts/customer`: topbar (logo, nama undangan aktif, avatar), tab navigasi horizontal. Semua form `@csrf` + validasi FormRequest + auto-escape. Bahasa UI ramah awam.

## 1. Dashboard (`/app`)

- Kartu per undangan: thumbnail template, judul, template, **badge status**, progres kelengkapan data (%), aksi: **Editor** · **Tamu** · **Pratinjau** · **Publish/Bagikan**.
- Progres kelengkapan = bobot field wajib terisi (nama anak, orang tua, tanggal, alamat, maps, host, WA RSVP) + ≥1 foto galeri. Tampil bar emerald.
- CTA "Buat Undangan Baru" → katalog internal (template yang sudah dimiliki diberi tanda).
- Chip mode layanan di kartu: "Kerjakan Sendiri" / "Dibantu Tim".
- Status → tindakan: `pending` → banner instruksi bayar; `draft` (self) → CTA editor; `draft` (assisted) → badge pekerjaan: "Dikerjakan tim…" → "Silakan review" (tombol pratinjau) → publish; `published` → tampil URL publik + tombol salin; `expired` → CTA perpanjang (fase lanjut).

## 2. Order (`/app/pesan/{template}`)

**Form:** pilihan **mode layanan** (radio, default "Saya isi sendiri"): "Saya isi sendiri" atau "Dibantu Tim" (+ info biaya dari `service.assisted_fee`), judul undangan (internal, mis. "Undangan Addar" — required, max 60), catatan (opsional).

**Formulir Brief (mode "Dibantu Tim", `/app/order/{id}/brief`)** — dapat diisi sebelum/sesudah bayar:
- Pertanyaan mengikuti `settings_schema` tema (data anak, orang tua, acara, doa, amplop, RSVP, penutup) dalam bahasa wawancara yang ramah awam.
- Preferensi copywriting: gaya (Formal/Santai/Puisi) + contoh kalimat yang disukai + catatan bebas (`order_briefs.style_notes`).
- Instruksi foto per slot (cover, galeri maks 20, 2 latar) — customer bisa langsung mengupload ke galeri undangan (editor terbuka sejak order dibayar), atau admin yang mengunggah dari foto brief.
- Tersimpan bertahap; bisa diubah sampai admin memulai pengerjaan (`work_status=in_progress` mengunci brief).
**Ringkasan:** template + harga (promo diperhitungkan) + **kode unik**: total transfer = harga + 3 digit acak (mis. 99.000 → **99.317**) — dicetak besar + tombol salin.
**Setelah submit:** order `pending`, kadaluarsa 24 jam; undangan `draft` dibuat; redirect ke `/app/order/{id}` berisi:
1. Nominal unik + rekening (dari settings) + instruksi.
2. Upload bukti (jpg/png/pdf ≤ 2 MB) → tombol "Saya Sudah Bayar".
3. Timeline status: Menunggu Bayar → Menunggu Verifikasi (≤1×24 jam) → Aktif.
**Trial:** `is_free_trial` → tanpa pembayaran, undangan langsung bisa diedit (masih tetap harus publish manual).
Customer TIDAK bisa order template sama dua kali aktif bersamaan (pesan: selesaikan/kadaluarsakan yang lama).

## 2b. Live Chat Pesanan (widget di halaman order)

- Widget mengambang di `/app/order/{id}`: FAB kanan-bawah → panel chat; panel **tinggi tetap ±448px** (memanjang ke bawah meski belum ada pesan) dengan **header & form input menempel** (`flex-none`) di atas/bawah — hanya area pesan yang menggulir; berisi strip **"Kamu menanyakan tentang pesanan ini"** + kartu konteks pesanan (thumbnail template, nominal, badge status — bisa disembunyikan via ×); riwayat pesan di-render server (bubble: customer kanan, asisten abu kiri, admin hijau berlabel).
- Fase **bot**: auto-responder template (`ChatBotResponder`, murni PHP tanpa layanan eksternal) menjawab berdasar keyword + konteks pesanan — harga/bayar (nominal unik + batas transfer), status/progres, revisi (menyesuaikan mode layanan), batal; maksimal **3 giliran** (`chat_conversations.bot_exchanges`), setelah itu tampil tombol **"Chat langsung dengan Admin"**.
- Fase **live** (handoff): `chat_conversations.status=live`, bot berhenti membalas; percakapan masuk ke antrean `/admin/chat` (badge sidebar admin = pesan customer fase live yang belum dibaca).
- Polling JSON **5 detik hanya saat panel terbuka** (`customer.chat.fetch?after=ID`) — vanilla JS + CSRF meta, tanpa WebSocket (target XAMPP/shared hosting); upgrade path: SSE/Reverb.
- Kirim pesan `customer.chat.store` (maks 1000 karakter, throttle 20/menit), handoff `customer.chat.handoff`; **Enter mengirim, Alt/Shift+Enter menyisipkan baris baru** (textarea memanjang otomatis maks 96px); akses ketat pemilik order (404 untuk customer lain, 401 untuk tamu).

## 3. Editor Undangan (`/app/undangan/{id}/edit`) — jantung produk

Tab mengikuti `settings_schema.groups` (khitan-classic): **Anak & Orang Tua · Detail Acara · Doa · Fitur · Amplop · RSVP & Penutup** (+ tab khusus: **Galeri & Latar**, **Musik** dari `extras`).

**Perilaku editor:**
- Form per tab; simpan per tab (PUT `customer.invitation.update`) → merge ke `invitations.data` (hanya key grup itu) → toast tersimpan.
- Field `repeatable` (susunan acara): baris {jam, kegiatan} dengan tombol tambah/hapus/naik-turun.
- Tanggal acara memakai **date picker** (`type=date`, label "Tanggal Acara") → backend simpan ke kolom `event_date`, **jam acara lama dipertahankan**, lalu meng-generate `dateISO` (`+07:00` fixed) **dan** auto-generate `dayLabel` (format "Jumat, 16 Januari 2027") — masih bisa dioverride manual.
- `switch` fitur → boolean JSON.
- Nomor WA RSVP: normalisasi `08…/62…` (strip spasi/`+`/`-`), validasi 9–15 digit.
- Validasi server = sumber kebenaran; hint inline merah (aria-describedby).
- Panel kanan (desktop): status, progres, tombol **Pratinjau** (buka tab baru), checklist publish.
- Autodraft ringan: perubahan tab tersimpan di localStorage saja (tidak ke server) untuk cegah hilang saat refresh.

**Pratinjau langsung (canvas live editor):**
- Panel kanan editor menampilkan canvas `<iframe>` pratinjau (`customer.invitation.preview`, same-origin → lolos XFO `SAMEORIGIN`) dengan toggle lebar **HP (390px) ↔ Desktop**; layar < xl pratinjau dibuka sebagai drawer via tombol mengambang.
- Saat mengetik: debounce 800 ms → **autosave** lewat endpoint simpan yang sama (PUT, CSRF, validasi server) → iframe dimuat ulang + shimmer → hasil ketikan langsung terlihat. Sumber kebenaran tetap renderer server; `app.js` tema tidak disentuh (docs/06 §3) sehingga tema baru otomatis mendapat live editor.
- Pill status: "Mengetik… → Menyimpan… → Tersimpan HH.MM"; validasi gagal (422) → pill merah dengan pesan error pertama, preview tidak diperbarui. Tombol **Simpan** manual tetap ada; tombol segarkan memuat ulang pratinjau.
- Respons pratinjau selalu `Cache-Control: no-store` — perubahan galeri/latar/musik yang diupload di halaman lain langsung tampil begitu editor dibuka kembali (iframe src awal tanpa cache-buster; reload autosave memakai `?t=`).
- Autosave admin identik di editor `admin.invitations.edit` + route pratinjau baru `admin.invitations.preview` (role:admin, isPreview).

**Galeri & Latar:**
- Upload multi-seleksi (maks 20 foto total, 2 MB/foto, jpg/png/webp) → grid thumbnail.
- Urutkan: tombol geser kiri/kanan (aman tanpa drag lib).
- Hapus foto → konfirmasi + file terhapus dari storage.
- **Latar section**: pilih 2 foto dari galeri (Salam → Detail Acara) atau kosongkan = matikan.

**Musik:** upload mp3 ≤ 8 MB atau pakai musik bawaan tema; pratinjau putar/berhenti di halaman editor.

## 4. Publish (`/app/undangan/{id}/publish`)

Checklist otomatis (tampil di sidebar editor):
- [ ] Nama anak, tanggal & jam, alamat, maps, nama keluarga terisi
- [ ] Minimal 1 foto galeri (bila fitur galeri aktif)
- [ ] WA RSVP valid (bila fitur rsvp aktif)

POST publish → validasi ulang server → `status=published`, `published_at=now`, `expires_at = tanggal acara +30 hari` (minimal H+7 bila tanggal lewat). Halaman sukses menampilkan:
- URL publik + tombol **Salin**,
- QR code (opsional, fase lanjut),
- lanjut ke "Kelola Tamu".
Unpublish tersedia (kembali `draft`).

## 5. Tamu & Broadcast WA — port fitur `generate.html` ke server-side

**Halaman tamu (`/app/undangan/{id}/tamu`):**
- Tabel: nama, link personal (tombol salin), WA, status (Terkirim/Belum), aksi (hapus, reset token).
- **Tambah manual**: nama (≤60) + WA opsional.
- **Import CSV** (ikon upload): file `.csv` ≤ 500 KB; parser `fgetcsv()` bawaan PHP; kolom fleksibel `Nama` saja atau `Nama, WA` (pemisah koma/titik-koma/tab); normalisasi `08…`→`62…`; hasil import = ringkasan: 40 berhasil, 2 dilewati (baris 3: nama kosong; baris 17: duplikat).
- **Ekspor CSV**: nama, WA, link, status.

**Halaman broadcast (`/app/undangan/{id}/broadcast`):**
- Preset pesan (Formal / Santai — copy dari `generate.js` lama) + editor textarea (tersimpan per undangan di `data.broadcast_template`).
- Chip placeholder: `{nama} {anak} {tanggal} {waktu} {lokasi} {host} {link}`.
- **Preview** per tamu (pilih dari dropdown) — placeholder terisi nyata.
- Tombol **"Kirim Semua via WhatsApp"**: meminta daftar link dari server (`customer.broadcast.links` → JSON array `wa.me?text=…`), lalu membuka WhatsApp satu per satu (popup berurutan, tombol "Buka Berikutnya", jeda aman) — tanpa API pihak ketiga, tanpa biaya.
- Setiap tamu dibuka → checkbox otomatis "tandai terkirim" (bisa dibatalkan manual).
- Filter kirim: Semua | Belum terkirim | Sudah.

**Aturan:** pesan disusun server-side dengan data ter-escape (URL encode) — client hanya meminta link siap pakai; rate limit 30 req/menit.

## 6. Pratinjau Draft

- Tombol di editor membuka `/app/undangan/{id}/pratinjau` (auth + policy owner/admin), full-screen, `noindex`.
- Respons pratinjau memakai `Cache-Control: no-store` (customer & admin) — render lama tidak pernah di-cache browser.
- Opsi **"Salin tautan keluarga"**: signed URL berlaku 7 hari (`URL::temporarySignedRoute`) untuk minta pendapat keluarga sebelum publish.

## 7. Edge Case Area Customer

| Kasus | Penanganan |
|---|---|
| Edit saat status `published` | Boleh — perubahan langsung terlihat tamu (banner peringatan di editor) |
| Template dinonaktifkan admin saat draft milik customer | Editor tetap jalan (grandfathered); tombol order baru tidak muncul |
| Kuota foto penuh | Tombol upload disabled + counter "18/20" |
| CSV campur format kolom aneh | Parser toleran; baris tak valid dilaporkan, bukan gagal total |
| Hapus undangan published | Tidak tersedia untuk customer (hubungi admin); hanya unpublish |
| Dua tab editor terbuka | Simpanan terakhir menang (per-grup merge meminimalkan tabrakan) |
| Assisted: admin menandai selesai, customer tak pernah review | Pengingat otomatis (`works:remind`); undangan tetap bisa diedit & publish sendiri kapan pun |
| Pindah mode assisted ↔ self | Gratis sebelum dibayar (ubah pilihan di halaman order); setelah admin mulai mengerjakan → hubungi admin via WA |
| Order assisted dibayar tapi brief kosong | Halaman brief menampilkan peringatan "tim menunggu jawaban Anda"; admin menghubungi customer via WA (tombol mulai tetap tersedia) |

