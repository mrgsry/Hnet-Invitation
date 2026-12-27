<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['key' => 'service.self_service_fee', 'value' => '0', 'type' => 'integer'],
            ['key' => 'service.assisted_fee', 'value' => '50000', 'type' => 'integer'],
            ['key' => 'site.brand_name', 'value' => 'HnetInvitation', 'type' => 'string'],
            ['key' => 'admin.wa_number', 'value' => '6281234567890', 'type' => 'string'],
            ['key' => 'site.meta_title', 'value' => 'HnetInvitation — Undangan Digital untuk Momen Berkesan', 'type' => 'string'],
            ['key' => 'site.meta_description', 'value' => 'Buat undangan digital elegan dalam 30 menit: pilih template, isi editor tanpa kode, bagikan link personal ke setiap tamu lewat WhatsApp.', 'type' => 'textarea'],
            ['key' => 'contact.email', 'value' => 'support@hnetinvitation.com', 'type' => 'string'],
            ['key' => 'contact.instagram', 'value' => '@hnetinvitation', 'type' => 'string'],
            ['key' => 'payment.bank_name', 'value' => 'Bank Central Asia (BCA)', 'type' => 'string'],
            ['key' => 'payment.account', 'value' => '0000000000', 'type' => 'string'],
            ['key' => 'payment.holder', 'value' => 'HNET Solution', 'type' => 'string'],
            ['key' => 'payment.instruction', 'value' => 'Transfer sesuai nominal persis (termasuk 3 digit kode unik), lalu unggah bukti transfer di halaman order.', 'type' => 'textarea'],
            ['key' => 'payment.expire_hours', 'value' => '24', 'type' => 'integer'],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
