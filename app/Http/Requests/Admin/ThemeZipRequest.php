<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi upload ZIP tema undangan (docs/04 §3) — hanya admin,
 * MIME zip + batas ukuran dari config('platform.theme_zip.max_kb').
 */
class ThemeZipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'theme_zip' => [
                'required',
                'file',
                'mimes:zip',
                'max:'.(int) config('platform.theme_zip.max_kb', 20480),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'theme_zip.required' => 'Pilih file ZIP tema terlebih dahulu.',
            'theme_zip.mimes' => 'File harus berformat .zip.',
            'theme_zip.max' => 'Ukuran ZIP maksimal '.(int) (config('platform.theme_zip.max_kb', 20480) / 1024).' MB.',
        ];
    }
}
