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
            ['key' => 'site.brand_name', 'value' => 'KhitanInvitation', 'type' => 'string'],
            ['key' => 'admin.wa_number', 'value' => '6281234567890', 'type' => 'string'],
            ['key' => 'site.meta_title', 'value' => 'KhitanInvitation — Undangan Digital Khitanan yang Berkesan', 'type' => 'string'],
            ['key' => 'site.meta_description', 'value' => 'Buat undangan khitanan digital elegan dalam 30 menit: pilih template, isi editor tanpa kode, bagikan link personal ke setiap tamu lewat WhatsApp.', 'type' => 'textarea'],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
