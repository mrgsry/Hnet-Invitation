<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Template;
use Illuminate\Database\Seeder;

class TemplateSeeder extends Seeder
{
    public function run(): void
    {
        $khitanan = Category::where('slug', 'khitanan')->firstOrFail();

        Template::updateOrCreate(
            ['slug' => 'khitan-classic'],
            [
                'category_id' => $khitanan->id,
                'name' => 'KhitanClassic',
                'folder_path' => 'khitan-classic',
                'thumbnail_path' => null, // fallback cover aset tema (3:4)
                'description' => 'Undangan khitanan bergaya klasik hijau-emas: cover terkunci dengan sapaan nama tamu, countdown WIB, galeri foto, amplop digital, RSVP WhatsApp, dan musik latar.',
                'price' => '149000',
                'discount_price' => '119000',
                'settings_schema' => [
                    ['group' => 'anak', 'label' => 'Data Anak', 'fields' => [
                        ['key' => 'child.name', 'label' => 'Nama Anak', 'type' => 'text', 'required' => true],
                        ['key' => 'child.nickname', 'label' => 'Nama Panggilan', 'type' => 'text', 'required' => true],
                    ]],
                    ['group' => 'ortu', 'label' => 'Orang Tua', 'fields' => [
                        ['key' => 'parents.father', 'label' => 'Nama Ayah', 'type' => 'text'],
                        ['key' => 'parents.mother', 'label' => 'Nama Ibu', 'type' => 'text'],
                    ]],
                    ['group' => 'acara', 'label' => 'Detail Acara', 'fields' => [
                        ['key' => 'event.type', 'label' => 'Jenis Acara', 'type' => 'select', 'options' => ['khitanan', 'sunatan']],
                        ['key' => 'event.dateISO', 'label' => 'Tanggal Acara', 'type' => 'date', 'required' => true, 'help' => 'Pilih tanggal hari-H (countdown mengikuti tanggal ini). Jam acara ditulis di kolom "Jam Acara".'],
                        ['key' => 'event.dayLabel', 'label' => 'Label Tanggal', 'type' => 'text'],
                        ['key' => 'event.timeLabel', 'label' => 'Jam Acara', 'type' => 'text'],
                        ['key' => 'event.address', 'label' => 'Alamat', 'type' => 'text', 'required' => true],
                        ['key' => 'event.addressDetail', 'label' => 'Detail Alamat', 'type' => 'text'],
                        ['key' => 'event.mapsUrl', 'label' => 'Link Google Maps', 'type' => 'url'],
                        ['key' => 'event.dressCode', 'label' => 'Dress Code', 'type' => 'text'],
                        ['key' => 'event.agenda', 'label' => 'Susunan Acara', 'type' => 'agenda'],
                    ]],
                    ['group' => 'konten', 'label' => 'Konten', 'fields' => [
                        ['key' => 'quote', 'label' => 'Doa / Kutipan', 'type' => 'textarea'],
                        ['key' => 'gallery', 'label' => 'Galeri Foto', 'type' => 'gallery'],
                        ['key' => 'music', 'label' => 'Musik Latar', 'type' => 'audio'],
                    ]],
                    ['group' => 'fitur', 'label' => 'Fitur & RSVP', 'fields' => [
                        ['key' => 'features', 'label' => 'Flag Fitur', 'type' => 'features'],
                        ['key' => 'rsvp.waNumber', 'label' => 'Nomor WA RSVP (format 62...)', 'type' => 'text'],
                        ['key' => 'sender.host', 'label' => 'Nama Keluarga (host)', 'type' => 'text'],
                    ]],
                ],
                'is_active' => true,
                'is_featured' => true,
                'is_free_trial' => false,
                'sort_order' => 1,
            ]
        );

        // Template trial: memakai tema yang sama, bisa dipesan tanpa bayar
        // (docs/00 §5) — dipakai CTA "Coba Gratis" di landing.
        Template::updateOrCreate(
            ['slug' => 'khitan-lite'],
            [
                'category_id' => $khitanan->id,
                'name' => 'KhitanLite',
                'folder_path' => 'khitan-classic',
                'thumbnail_path' => null,
                'description' => 'Versi coba-coba dari KhitanClassic — semua fitur utama aktif, gratis untuk Anda uji sebelum memilih template penuh.',
                'price' => '0',
                'discount_price' => null,
                'settings_schema' => Template::where('slug', 'khitan-classic')->value('settings_schema') ?? [],
                'is_active' => true,
                'is_featured' => false,
                'is_free_trial' => true,
                'sort_order' => 2,
            ]
        );
    }
}
