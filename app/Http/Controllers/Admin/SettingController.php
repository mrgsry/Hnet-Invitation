<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingsGroupRequest;
use App\Models\Setting;
use App\Services\SettingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Halaman pengaturan 3 grup (docs/04 §7). Definisi field juga menjadi
 * whitelist key yang boleh disimpan — key liar diabaikan.
 */
class SettingController extends Controller
{
    public const GROUPS = [
        'general' => [
            'label' => 'General',
            'fields' => [
                ['key' => 'site.brand_name', 'label' => 'Nama Aplikasi', 'type' => 'text', 'rules' => ['required', 'string', 'max:60']],
                ['key' => 'site.meta_title', 'label' => 'Meta Title', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:120']],
                ['key' => 'site.meta_description', 'label' => 'Meta Description', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:500']],
                ['key' => 'service.assisted_fee', 'label' => 'Biaya Layanan Dibantu Tim (Rp)', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0', 'max:10000000']],
            ],
        ],
        'kontak' => [
            'label' => 'Kontak',
            'fields' => [
                ['key' => 'admin.wa_number', 'label' => 'WhatsApp Admin (62…)', 'type' => 'text', 'rules' => ['required', 'string', 'regex:/^62[0-9]{6,15}$/']],
                ['key' => 'contact.email', 'label' => 'Email Kontak', 'type' => 'text', 'rules' => ['nullable', 'email', 'max:150']],
                ['key' => 'contact.instagram', 'label' => 'Instagram', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:60']],
            ],
        ],
        'pembayaran' => [
            'label' => 'Pembayaran',
            'fields' => [
                ['key' => 'payment.bank_name', 'label' => 'Nama Bank', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:60']],
                ['key' => 'payment.account', 'label' => 'Nomor Rekening', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:30']],
                ['key' => 'payment.holder', 'label' => 'Nama Pemilik Rekening', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:80']],
                ['key' => 'payment.instruction', 'label' => 'Instruksi Pembayaran', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:1000']],
                ['key' => 'payment.expire_hours', 'label' => 'Batas Bayar (jam)', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:1', 'max:72']],
            ],
        ],
    ];

    public function index(): View
    {
        $values = Setting::query()
            ->whereIn('key', collect(self::GROUPS)->flatMap(fn (array $group): array => array_column($group['fields'], 'key'))->all())
            ->pluck('value', 'key');

        return view('admin.settings.index', [
            'groups' => self::GROUPS,
            'values' => $values,
        ]);
    }

    /**
     * Simpan satu grup sekali klik + flush cache SettingService (docs/04 §7).
     */
    public function update(SettingsGroupRequest $request): RedirectResponse
    {
        $group = self::GROUPS[$request->input('group')] ?? null;

        if ($group === null) {
            return back()->withErrors('Grup pengaturan tidak dikenal.');
        }

        $values = (array) $request->input('values', []);

        foreach ($group['fields'] as $field) {
            $key = $field['key'];
            $value = $values[$key] ?? null;

            SettingService::set($key, $value === null ? null : (string) $value, $field['type']);
        }

        return back()->with('status', "Grup \"{$group['label']}\" berhasil disimpan.");
    }
}
