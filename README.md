# Hnet Invitation

Platform undangan digital untuk momen spesial keluarga — khitanan, aqiqah, pernikahan, hingga ulang tahun. Dibangun dengan **Laravel 12 · PHP 8.2+ · MySQL · Tailwind CSS v4**.

## Fitur (fase berjalan)

- **Katalog publik** — landing page, `/katalog` dengan filter kategori, pencarian, dan pengurutan, serta halaman detail template dengan pratinjau live (iframe).
- **Tema undangan** — tema statis per template (`public/templates/<slug>`) dirender ulang oleh `InvitationRenderer` dengan data tamu personal (sapaan per tamu via token).
- **Dua jalur layanan** — self-service (editor visual) dan dibantu admin (formulir brief) — menyusul di fase berikutnya.

## Menjalankan lokal (Windows + XAMPP)

```bash
composer install
npm install && npm run build
cp .env.example .env          # sesuaikan DB_*
php artisan key:generate
php artisan migrate --seed    # seeder: user admin, kategori, template, undangan demo
php artisan serve             # atau via virtual host ke folder public/
```

Akun uji: `admin@khitan.test` / `Password123!` (admin), demo undangan tersedia di seeder.

## Pengujian

```bash
php artisan test
```

## Deploy ke cPanel

Deploy memakai arsitektur *stub docroot* (Laravel di luar `public_html`, tanpa SSH/Composer di server):

1. Regenerasi kit bila perlu (toolkit `laravel-cpanel-kit`, preset `hnet-invitation`).
2. Upload stub `index.php` + `.htaccess` ke `public_html`, script `__*.php` di docroot.
3. Upload project (zip dengan vendor) ke folder app di luar `public_html`, buat `.env`, jalankan migrasi via `__setup.php`.
4. Untuk rilis berikutnya: repo ini bisa dipasang di **Git™ Version Control cPanel** — `.cpanel.yml` akan menyalin source + aset otomatis.

Detail lengkap: `docs/README.md` (indeks dokumen produk).